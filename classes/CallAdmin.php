<?php

namespace Pechpunt;

use DomainException;
use PDO;

/**
 * Oproepen voor de admin (persoon C): live scherm (Figma D2.2), pechverhelper uitsturen (D2.3) en overzicht (D2.4).
 */
class CallAdmin
{
    /** Foutmelding als een oproep niet (meer) op een pechverhelper wacht. */
    public const NOT_WAITING = 'Deze oproep wacht niet meer op een pechverhelper.';

    /** Filterpillen van het overzicht: code => [label, statussen]. 'actief' telt de wachtende oproepen mee. */
    public const FILTERS = [
        'alle'        => ['Alle', [...Call::OPEN_STATUSES, 'afgesloten', 'geannuleerd']],
        'actief'      => ['Actief', Call::OPEN_STATUSES],
        'wacht'       => ['Wacht', ['nieuw']],
        'afgerond'    => ['Afgerond', ['afgesloten']],
        'geannuleerd' => ['Geannuleerd', ['geannuleerd']],
    ];

    public const PER_PAGE = 20;

    /**
     * Een oproep met klant, voertuig en pechverhelper.
     * call_number is de hoeveelste oproep het is in het abonnementsjaar waarin hij gemeld werd;
     * geannuleerde tellen niet mee (zelfde regel als Call::countForCustomerBetween).
     */
    private const BASE_SQL = "
        SELECT c.*, NOW() AS now, TIMESTAMPDIFF(MINUTE, c.created_at, NOW()) AS wait_minutes,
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
        )";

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

    /** Kost voor de klant als [css-klasse, tekst], bv. ['cost-free', '2/3 · € 0'] of ['cost-extra', 'Oproep 4 · € 80']. */
    public static function customerCost(array $call): array
    {
        if ($call['status'] === 'geannuleerd') {
            return ['cost-none', 'Telt niet'];
        }
        $nr = (int) $call['call_number'];
        if ($call['is_extra']) {
            return ['cost-extra', ($nr > 0 ? "Oproep $nr" : 'Extra') . ' · € ' . number_format(Call::EXTRA_PRICE, 0, ',', '.')];
        }
        return ['cost-free', ($nr > 0 ? $nr . '/' . Subscription::INCLUDED_CALLS . ' · ' : '') . '€ 0'];
    }

    /** Badge zoals in Figma als [css-klasse, tekst]: 'Wacht' en 'Afgerond' in plaats van de statusnaam uit de database. */
    public static function statusBadge(string $status): array
    {
        return match ($status) {
            'nieuw'      => ['wacht', 'Wacht'],
            'afgesloten' => ['afgerond', 'Afgerond'],
            default      => [$status, Call::statusLabel($status)],
        };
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
     * Eén pagina van alle oproepen, nieuwste eerst, met de tellers voor de filterpillen.
     * De tellers volgen de zoekterm en de maand ('2026-12').
     * Een onbekend filter wordt 'alle', een maand zonder oproepen wordt genegeerd, een te hoge pagina wordt de laatste.
     */
    public static function search(string $query, string $filter, string $month, int $page): array
    {
        $conn = Db::getConnection();
        $query = mb_substr(trim($query), 0, 100);
        $filter = array_key_exists($filter, self::FILTERS) ? $filter : 'alle';
        $months = self::months();
        $month = in_array($month, $months, true) ? $month : '';

        [$where, $params] = self::searchConditions($query);
        if ($month !== '') {
            $where .= ' AND c.created_at >= :month_start AND c.created_at < :month_end + INTERVAL 1 MONTH';
            $params += [':month_start' => "$month-01", ':month_end' => "$month-01"];
        }

        $from = 'FROM calls c
                 JOIN users k ON k.id = c.customer_id
                 JOIN vehicles v ON v.id = c.vehicle_id
                 LEFT JOIN users d ON d.id = c.driver_id';

        $statement = $conn->prepare("SELECT c.status, COUNT(*) $from WHERE 1 = 1 $where GROUP BY c.status");
        $statement->execute($params);
        $perStatus = $statement->fetchAll(PDO::FETCH_KEY_PAIR);
        $counts = [];
        foreach (self::FILTERS as $code => [, $statuses]) {
            $counts[$code] = array_sum(array_intersect_key($perStatus, array_flip($statuses)));
        }

        $total = $counts[$filter];
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * self::PER_PAGE;

        $names = [];
        foreach (self::FILTERS[$filter][1] as $i => $status) {
            $names[] = ":status$i";
            $params[":status$i"] = $status;
        }
        // Eerst enkel de id's van deze pagina: call_number voor alle oproepen berekenen is veel te traag.
        $statement = $conn->prepare(
            "SELECT c.id $from WHERE c.status IN (" . implode(', ', $names) . ") $where
             ORDER BY c.created_at DESC, c.id DESC LIMIT " . self::PER_PAGE . " OFFSET $offset"
        );
        $statement->execute($params);
        $ids = $statement->fetchAll(PDO::FETCH_COLUMN);

        $calls = [];
        if ($ids !== []) {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $statement = $conn->prepare(
                self::BASE_SQL . " WHERE c.id IN ($placeholders) ORDER BY c.created_at DESC, c.id DESC"
            );
            $statement->execute($ids);
            $calls = $statement->fetchAll();
        }

        return [
            'query'  => $query,
            'filter' => $filter,
            'month'  => $month,
            'months' => $months,
            'counts' => $counts,
            'total'  => $total,
            'page'   => $page,
            'pages'  => $pages,
            'offset' => $offset,
            'calls'  => $calls,
        ];
    }

    /** Huidig jaar en het aantal oproepen van dat jaar dat afgerond is, voor onder de titel. */
    public static function closedThisYear(): array
    {
        $statement = Db::getConnection()->prepare(
            "SELECT YEAR(CURDATE()) AS year,
                    (SELECT COUNT(*) FROM calls
                     WHERE status = 'afgesloten' AND YEAR(created_at) = YEAR(CURDATE())) AS closed"
        );
        $statement->execute();
        return $statement->fetch();
    }

    /** Maanden waarin er oproepen waren, nieuwste eerst, bv. ['2026-12', '2026-11']. */
    private static function months(): array
    {
        $statement = Db::getConnection()->prepare(
            "SELECT DISTINCT DATE_FORMAT(created_at, '%Y-%m') AS month FROM calls ORDER BY month DESC"
        );
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_COLUMN);
    }

    /** Elk woord moet ergens voorkomen: klant, pechverhelper, locatie, nummerplaat, oproep- of klantnummer. */
    private static function searchConditions(string $query): array
    {
        $where = '';
        $params = [];
        foreach (preg_split('/\s+/u', $query, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $i => $word) {
            // % en _ zijn jokers in LIKE: letterlijk zoeken.
            $like = '%' . addcslashes($word, '\\%_') . '%';
            $or = [];
            foreach (['k.firstname', 'k.lastname', 'd.firstname', 'd.lastname', 'c.location'] as $j => $column) {
                $or[] = "$column LIKE :text{$i}_$j";
                $params[":text{$i}_$j"] = $like;
            }

            // Nummerplaat met of zonder streepjes: 1-ABC-123 of 1abc123.
            $plate = str_replace('-', '', $word);
            if ($plate !== '') {
                $or[] = "REPLACE(v.plate, '-', '') LIKE :plate$i";
                $params[":plate$i"] = '%' . addcslashes($plate, '\\%_') . '%';
            }
            // Oproepnummer: #2026-0386, 2026-0386, #386 of 386.
            if (preg_match('/^#?(?:(\d{4})-)?(\d{1,9})$/', $word, $match)) {
                $or[] = "(c.id = :call$i" . ($match[1] !== '' ? " AND YEAR(c.created_at) = :year$i" : '') . ')';
                $params[":call$i"] = (int) $match[2];
                if ($match[1] !== '') {
                    $params[":year$i"] = (int) $match[1];
                }
            }
            if (preg_match('/^pp-?(\d{1,9})$/i', $word, $match)) {
                $or[] = "k.id = :customer$i";
                $params[":customer$i"] = (int) $match[1];
            }
            $where .= ' AND (' . implode(' OR ', $or) . ')';
        }
        return [$where, $params];
    }

    /** Alle open oproepen, oudste eerst. */
    private static function openCalls(): array
    {
        $placeholders = implode(',', array_fill(0, count(Call::OPEN_STATUSES), '?'));
        $statement = Db::getConnection()->prepare(
            self::BASE_SQL . " WHERE c.status IN ($placeholders) ORDER BY c.created_at, c.id"
        );
        $statement->execute(Call::OPEN_STATUSES);
        return $statement->fetchAll();
    }
}
