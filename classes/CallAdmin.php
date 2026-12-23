<?php

/**
 * Live oproepen en pechverhelpers uitsturen voor de admin (Figma D2.2 en D2.3, persoon C).
 */
class CallAdmin
{
    /** Foutmelding als een oproep niet (meer) op een pechverhelper wacht. */
    public const NOT_WAITING = 'Deze oproep wacht niet meer op een pechverhelper.';

    /**
     * Alles voor het live scherm:
     * - now:         tijd van de database, zodat uur en wachttijden op dezelfde klok lopen
     * - waiting:     oproepen met status nieuw, langst wachtende eerst
     * - running:     toegewezen, onderweg of ter plaatse, nieuwste eerst
     * - available:   aantal beschikbare pechverhelpers
     * - averageWait: gemiddelde minuten tussen melden en uitsturen vandaag, of null als er nog niemand uitgestuurd is
     */
    public static function live(): array
    {
        $conn = Db::getConnection();
        $calls = self::openCalls();
        $waiting = array_filter($calls, fn (array $call) => $call['status'] === 'nieuw');
        $running = array_filter($calls, fn (array $call) => $call['status'] !== 'nieuw');

        $statement = $conn->prepare(
            'SELECT NOW() AS now,
                    (SELECT AVG(TIMESTAMPDIFF(SECOND, created_at, assigned_at)) / 60
                     FROM calls
                     WHERE created_at >= CURDATE() AND assigned_at IS NOT NULL) AS average_wait'
        );
        $statement->execute();
        $row = $statement->fetch();

        return [
            'now'         => $row['now'],
            'waiting'     => array_values($waiting),
            'running'     => array_reverse($running),
            'available'   => AdminStats::sidebar()['available'],
            'averageWait' => $row['average_wait'] === null ? null : (int) round((float) $row['average_wait']),
        ];
    }

    /** Een open oproep met klant en voertuig, of null als hij niet bestaat of niet meer open is. */
    public static function findOpen(int $callId): ?array
    {
        foreach (self::openCalls() as $call) {
            if ((int) $call['id'] === $callId) {
                return $call;
            }
        }
        return null;
    }

    /**
     * Pechverhelpers die beschikbaar staan, minst bezette eerst.
     * - today:   aantal keer uitgestuurd vandaag (geannuleerde oproepen tellen niet mee)
     * - running: oproepen die nog niet afgesloten zijn
     */
    public static function availableHelpers(): array
    {
        $statement = Db::getConnection()->prepare(
            "SELECT u.id, u.firstname, u.lastname, u.city,
                    COALESCE(SUM(c.assigned_at >= CURDATE() AND c.status <> 'geannuleerd'), 0) AS today,
                    COALESCE(SUM(c.status IN ('toegewezen', 'onderweg', 'ter_plaatse')), 0) AS running
             FROM users u
             LEFT JOIN calls c ON c.driver_id = u.id
             WHERE u.role = 'pechverhelper' AND u.is_available = 1
             GROUP BY u.id, u.firstname, u.lastname, u.city
             ORDER BY running, today, u.firstname, u.lastname"
        );
        $statement->execute();
        return $statement->fetchAll();
    }

    /**
     * Stuurt een pechverhelper uit naar een wachtende oproep.
     * De voorwaarden staan in de UPDATE zelf: klikken twee beheerders tegelijk, dan lukt het maar één keer.
     * Gooit een DomainException als de oproep niet meer wacht of de pechverhelper niet beschikbaar is.
     */
    public static function assign(int $callId, int $driverId): void
    {
        $statement = Db::getConnection()->prepare(
            "UPDATE calls c
             JOIN users d ON d.id = :driver_id AND d.role = 'pechverhelper' AND d.is_available = 1
             SET c.driver_id = d.id, c.status = 'toegewezen', c.assigned_at = NOW()
             WHERE c.id = :call_id AND c.status = 'nieuw'"
        );
        $statement->bindValue(':driver_id', $driverId, PDO::PARAM_INT);
        $statement->bindValue(':call_id', $callId, PDO::PARAM_INT);
        $statement->execute();

        if ($statement->rowCount() === 0) {
            $call = self::findOpen($callId);
            throw new DomainException($call !== null && $call['status'] === 'nieuw'
                ? 'Deze pechverhelper is niet meer beschikbaar. Kies iemand anders.'
                : self::NOT_WAITING);
        }
    }

    /** Oproepnummer zoals in Figma, opgebouwd uit jaar en id, bv. "#2026-0386". */
    public static function number(array $call): string
    {
        return sprintf('#%s-%04d', substr($call['created_at'], 0, 4), $call['id']);
    }

    /** Minuten als tekst, bv. "4 min" of "1 u 05". */
    public static function duration(int $minutes): string
    {
        $minutes = max(0, $minutes);
        return $minutes < 60 ? "$minutes min" : sprintf('%d u %02d', intdiv($minutes, 60), $minutes % 60);
    }

    /** Uur van een tijdstip, met de datum erbij als het niet vandaag is, bv. "14:06" of "22/12 14:06". */
    public static function time(string $datetime, string $now): string
    {
        $sameDay = substr($datetime, 0, 10) === substr($now, 0, 10);
        return date($sameDay ? 'H:i' : 'd/m H:i', strtotime($datetime));
    }

    /**
     * Alle open oproepen, oudste eerst.
     * call_number is de hoeveelste oproep het is in het abonnementsjaar waarin hij gemeld werd;
     * geannuleerde tellen niet mee (zelfde regel als Call::countForCustomerBetween).
     */
    private static function openCalls(): array
    {
        $placeholders = implode(',', array_fill(0, count(Call::OPEN_STATUSES), '?'));
        $statement = Db::getConnection()->prepare(
            "SELECT c.*, NOW() AS now, TIMESTAMPDIFF(MINUTE, c.created_at, NOW()) AS wait_minutes,
                    k.firstname, k.lastname, k.phone,
                    v.brand, v.model, v.plate, v.year, v.fuel,
                    d.firstname AS driver_firstname, d.lastname AS driver_lastname,
                    (SELECT COUNT(*) FROM calls c2
                     WHERE c2.customer_id = c.customer_id AND c2.status <> 'geannuleerd' AND c2.id <= c.id
                       AND DATE(c2.created_at) BETWEEN s.start_date AND s.end_date) AS call_number
             FROM calls c
             JOIN users k ON k.id = c.customer_id
             JOIN vehicles v ON v.id = c.vehicle_id
             LEFT JOIN users d ON d.id = c.driver_id
             LEFT JOIN subscriptions s ON s.id = (
                 SELECT s2.id FROM subscriptions s2
                 WHERE s2.user_id = c.customer_id AND DATE(c.created_at) BETWEEN s2.start_date AND s2.end_date
                 ORDER BY (s2.status = 'actief') DESC, s2.id DESC
                 LIMIT 1
             )
             WHERE c.status IN ($placeholders)
             ORDER BY c.created_at, c.id"
        );
        $statement->execute(Call::OPEN_STATUSES);
        return $statement->fetchAll();
    }
}
