<?php

namespace Pechpunt;

use PDO;

/**
 * Klantenlijst voor de admin (Figma D3.1, persoon C): tegels, tellers per abonnementsstatus en zoeken.
 * Alleen lezen, geen wijzigingen.
 */
class CustomerAdmin
{
    /** Filterpillen: code => label. 'alle' is geen echte status. */
    public const STATUSES = [
        'alle'        => 'Alle',
        'actief'      => 'Actief',
        'niet_actief' => 'Niet actief',
        'opgezegd'    => 'Opgezegd',
        'verlopen'    => 'Verlopen',
    ];

    public const PER_PAGE = 20;

    /**
     * Eén rij per klant met zijn huidige abonnement: het abonnement dat vandaag loopt, anders het nieuwste.
     * - sub_status: 'actief' waarvan de einddatum voorbij is, telt als 'verlopen' (niets zet die status zelf om)
     * - used / extra: oproepen binnen dat abonnementsjaar, geannuleerde tellen niet mee (zoals bij de klant)
     * - open_amount: openstaande facturen incl. btw, want dat is wat de klant nog moet betalen
     */
    private const BASE_SQL = "
        SELECT u.id, u.firstname, u.lastname, u.email, s.end_date, s.price_excl,
               CASE
                   WHEN s.status = 'actief' AND s.end_date < CURDATE() THEN 'verlopen'
                   WHEN s.status = 'actief' AND CURDATE() BETWEEN s.start_date AND s.end_date THEN 'actief'
                   WHEN s.status IN ('opgezegd', 'verlopen') THEN s.status
                   ELSE 'niet_actief'
               END AS sub_status,
               (SELECT COUNT(*) FROM calls c
                WHERE c.customer_id = u.id AND c.status <> 'geannuleerd'
                  AND DATE(c.created_at) BETWEEN s.start_date AND s.end_date) AS used,
               (SELECT COUNT(*) FROM calls c
                WHERE c.customer_id = u.id AND c.status <> 'geannuleerd' AND c.is_extra = 1
                  AND DATE(c.created_at) BETWEEN s.start_date AND s.end_date) AS extra,
               (SELECT COALESCE(SUM(i.amount_excl + i.vat), 0) FROM invoices i
                WHERE i.user_id = u.id AND i.status = 'open') AS open_amount,
               (SELECT COUNT(*) FROM invoices i
                WHERE i.user_id = u.id AND i.status = 'open') AS open_count
        FROM users u
        LEFT JOIN subscriptions s ON s.id = (
            SELECT s2.id FROM subscriptions s2
            WHERE s2.user_id = u.id
            ORDER BY (s2.status = 'actief' AND CURDATE() BETWEEN s2.start_date AND s2.end_date) DESC, s2.id DESC
            LIMIT 1
        )
        WHERE u.role = 'klant'";

    /** Cijfers voor de 4 tegels, over alle klanten (los van zoeken en filteren). */
    public static function tiles(): array
    {
        $statement = Db::getConnection()->prepare(
            "SELECT COALESCE(SUM(sub_status = 'actief'), 0) AS active,
                    COALESCE(SUM(IF(sub_status = 'actief', price_excl, 0)), 0) AS yearly,
                    COALESCE(SUM(used > :included), 0) AS over_limit,
                    COALESCE(SUM(extra), 0) AS extra_calls,
                    COALESCE(SUM(sub_status = 'niet_actief'), 0) AS inactive,
                    COALESCE(SUM(open_amount), 0) AS open_amount,
                    COALESCE(SUM(open_count), 0) AS open_count
             FROM (" . self::BASE_SQL . ") AS klanten"
        );
        $statement->bindValue(':included', Subscription::INCLUDED_CALLS, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetch();
    }

    /**
     * Zoekt klanten op naam, e-mail, klantnummer of nummerplaat en geeft één pagina terug.
     * Een onbekende status wordt 'alle', een te hoge pagina wordt de laatste.
     */
    public static function search(string $query, string $status, int $page): array
    {
        $query = mb_substr(trim($query), 0, 100);
        $status = array_key_exists($status, self::STATUSES) ? $status : 'alle';
        [$where, $params] = self::searchConditions($query);
        $from = 'FROM (' . self::BASE_SQL . $where . ') AS klanten';

        $statement = Db::getConnection()->prepare("SELECT sub_status, COUNT(*) $from GROUP BY sub_status");
        $statement->execute($params);
        $counts = array_merge(array_fill_keys(array_keys(self::STATUSES), 0), $statement->fetchAll(PDO::FETCH_KEY_PAIR));
        $counts['alle'] = array_sum($counts);

        $total = (int) $counts[$status];
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, $page), $pages);

        $filter = '';
        if ($status !== 'alle') {
            $filter = 'WHERE sub_status = :status';
            $params[':status'] = $status;
        }
        $offset = ($page - 1) * self::PER_PAGE;
        $statement = Db::getConnection()->prepare(
            "SELECT * $from $filter ORDER BY firstname, lastname, id LIMIT " . self::PER_PAGE . " OFFSET $offset"
        );
        $statement->execute($params);

        return [
            'query'     => $query,
            'status'    => $status,
            'counts'    => $counts,
            'total'     => $total,
            'page'      => $page,
            'pages'     => $pages,
            'offset'    => $offset,
            'customers' => self::withVehicles($statement->fetchAll()),
        ];
    }

    /** Klantnummer zoals in Figma, opgebouwd uit het id, bv. "PP-0142". */
    public static function number(int $id): string
    {
        return sprintf('PP-%04d', $id);
    }

    /** Elk woord moet ergens voorkomen, zodat "dequevy lana" en "lana 1-abc-123" ook werken. */
    private static function searchConditions(string $query): array
    {
        $where = '';
        $params = [];
        foreach (preg_split('/\s+/u', $query, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $i => $word) {
            // % en _ zijn jokers in LIKE: letterlijk zoeken.
            $like = '%' . addcslashes($word, '\\%_') . '%';
            $or = ["u.firstname LIKE :first$i", "u.lastname LIKE :last$i", "u.email LIKE :email$i"];
            $params += [":first$i" => $like, ":last$i" => $like, ":email$i" => $like];

            // Nummerplaat met of zonder streepjes: 1-ABC-123 of 1abc123.
            $plate = str_replace('-', '', $word);
            if ($plate !== '') {
                $or[] = "EXISTS (SELECT 1 FROM vehicles v WHERE v.user_id = u.id AND REPLACE(v.plate, '-', '') LIKE :plate$i)";
                $params[":plate$i"] = '%' . addcslashes($plate, '\\%_') . '%';
            }
            if (preg_match('/^pp-?(\d{1,9})$/i', $word, $match)) {
                $or[] = "u.id = :id$i";
                $params[":id$i"] = (int) $match[1];
            }
            $where .= ' AND (' . implode(' OR ', $or) . ')';
        }
        return [$where, $params];
    }

    /** Voegt aan elke klant zijn voertuigen toe, met één query voor de hele pagina. */
    private static function withVehicles(array $customers): array
    {
        if ($customers === []) {
            return [];
        }
        $ids = array_column($customers, 'id');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $statement = Db::getConnection()->prepare(
            "SELECT user_id, brand, model, plate FROM vehicles WHERE user_id IN ($placeholders) ORDER BY id"
        );
        $statement->execute($ids);
        $vehicles = $statement->fetchAll(PDO::FETCH_GROUP);

        foreach ($customers as &$customer) {
            $customer['vehicles'] = $vehicles[$customer['id']] ?? [];
        }
        return $customers;
    }
}
