<?php

/**
 * Live oproepen voor de admin (Figma D2.2, persoon C).
 * Alleen lezen, geen wijzigingen.
 */
class CallAdmin
{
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
            "SELECT c.*, TIMESTAMPDIFF(MINUTE, c.created_at, NOW()) AS wait_minutes,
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
