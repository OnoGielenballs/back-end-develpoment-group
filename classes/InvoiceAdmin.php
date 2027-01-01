<?php

namespace Pechpunt;

use PDO;

/**
 * Facturen van alle klanten voor de admin (Figma D5.1, persoon C): openstaand bedrag, tellers en zoeken.
 * Alleen lezen, geen wijzigingen. Omzet en kosten komen uit ProfitStats.
 */
class InvoiceAdmin
{
    /** Filterpillen: code => label. Elke factuur zit in precies één van de laatste drie. */
    public const FILTERS = [
        'alle'       => 'Alle',
        'betaald'    => 'Betaald',
        'openstaand' => 'Openstaand',
        'vervallen'  => 'Vervallen',
    ];

    public const PER_PAGE = 20;

    /** 'vervallen' staat niet in de database: een open factuur waarvan de vervaldatum voorbij is. */
    private const STATE = "CASE
        WHEN i.status = 'betaald' THEN 'betaald'
        WHEN i.due_date < CURDATE() THEN 'vervallen'
        ELSE 'openstaand'
    END";

    /** Factuurnummer zoals Invoice::number(), om op te zoeken. */
    private const NUMBER = "CONCAT('F-', YEAR(i.invoice_date), '-', LPAD(i.id, GREATEST(4, LENGTH(i.id)), '0'))";

    /**
     * Onbetaalde facturen van dat jaar, vervallen inbegrepen. Bedragen incl. btw: dat moet de klant nog betalen.
     * 'other_amount' is wat er nog openstaat uit andere jaren, zodat dat na nieuwjaar niet uit beeld verdwijnt.
     */
    public static function open(int $year): array
    {
        $statement = Db::getConnection()->prepare(
            "SELECT COALESCE(SUM(in_year), 0) AS count,
                    COALESCE(SUM(in_year AND overdue), 0) AS overdue,
                    COALESCE(SUM(IF(in_year, amount, 0)), 0) AS amount,
                    COALESCE(SUM(IF(in_year, 0, amount)), 0) AS other_amount
             FROM (SELECT YEAR(invoice_date) = :year AS in_year,
                          due_date < CURDATE() AS overdue,
                          amount_excl + vat AS amount
                   FROM invoices WHERE status = 'open') AS open_invoices"
        );
        $statement->bindValue(':year', $year, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetch();
    }

    /**
     * Zoekt facturen van één jaar op naam, e-mail of factuurnummer en geeft één pagina terug, nieuwste eerst.
     * Een onbekend filter wordt 'alle', een te hoge pagina wordt de laatste.
     */
    public static function search(int $year, string $query, string $filter, int $page): array
    {
        $query = mb_substr(trim($query), 0, 100);
        $filter = array_key_exists($filter, self::FILTERS) ? $filter : 'alle';

        $where = 'WHERE YEAR(i.invoice_date) = :year';
        $params = [':year' => $year];
        // Elk woord moet ergens voorkomen, zodat "dequevy lana" ook werkt.
        foreach (preg_split('/\s+/u', $query, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $i => $word) {
            // % en _ zijn jokers in LIKE: letterlijk zoeken.
            $like = '%' . addcslashes($word, '\\%_') . '%';
            $where .= " AND (u.firstname LIKE :first$i OR u.lastname LIKE :last$i OR u.email LIKE :email$i
                             OR " . self::NUMBER . " LIKE :number$i)";
            $params += [":first$i" => $like, ":last$i" => $like, ":email$i" => $like, ":number$i" => $like];
        }
        $from = "FROM invoices i JOIN users u ON u.id = i.user_id $where";

        $statement = Db::getConnection()->prepare('SELECT ' . self::STATE . " AS state, COUNT(*) $from GROUP BY state");
        $statement->execute($params);
        $counts = array_merge(array_fill_keys(array_keys(self::FILTERS), 0), $statement->fetchAll(PDO::FETCH_KEY_PAIR));
        $counts['alle'] = array_sum($counts);

        $total = (int) $counts[$filter];
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * self::PER_PAGE;

        if ($filter !== 'alle') {
            $from .= ' AND ' . self::STATE . ' = :state';
            $params[':state'] = $filter;
        }
        $statement = Db::getConnection()->prepare(
            'SELECT i.*, u.firstname, u.lastname, u.email, ' . self::STATE . " AS state
             $from ORDER BY i.invoice_date DESC, i.id DESC LIMIT " . self::PER_PAGE . " OFFSET $offset"
        );
        $statement->execute($params);

        return [
            'query'    => $query,
            'filter'   => $filter,
            'counts'   => $counts,
            'total'    => $total,
            'page'     => $page,
            'pages'    => $pages,
            'offset'   => $offset,
            'invoices' => $statement->fetchAll(),
        ];
    }
}
