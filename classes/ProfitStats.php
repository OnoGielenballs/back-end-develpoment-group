<?php

namespace Pechpunt;

use PDO;

/**
 * Winstgevendheid voor het dashboard (Figma D2.1, persoon C). Alleen lezen, geen wijzigingen.
 * Alle bedragen zijn excl. btw: de btw wordt doorgestort en is geen omzet.
 * - omzet:  facturen van dat jaar, ook als ze nog niet betaald zijn
 * - kosten: vaste uitbetaling aan de pechverhelper per afgehandelde oproep
 */
class ProfitStats
{
    /** Uitbetaling aan de pechverhelper per afgehandelde oproep. */
    public const COST_PER_CALL = 100.00;

    /** Vanaf dit deel van de omzet krijgt een maand een waarschuwing. */
    public const WARNING_RATIO = 0.9;

    /** Dag waarop een oproep afgehandeld is; zonder afsluittijd telt de dag van de melding. */
    private const CLOSED_ON = 'COALESCE(closed_at, created_at)';

    /** Tijd van de database, zodat alle cijfers op dezelfde klok lopen. */
    public static function now(): string
    {
        $statement = Db::getConnection()->prepare('SELECT NOW()');
        $statement->execute();
        return $statement->fetchColumn();
    }

    /** Jaren waarvoor er cijfers zijn, nieuwste eerst. Het huidige jaar zit er altijd bij. */
    public static function years(): array
    {
        $statement = Db::getConnection()->prepare(
            "SELECT YEAR(CURDATE()) AS year
             UNION SELECT YEAR(invoice_date) FROM invoices
             UNION SELECT YEAR(" . self::CLOSED_ON . ") FROM calls WHERE status = 'afgesloten'
             ORDER BY year DESC"
        );
        $statement->execute();
        return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * Cijfers van één jaar:
     * - subscriptions / extra: ['count' => aantal facturen, 'amount' => bedrag]
     * - calls, revenue, costs, profit
     * - margin: winst als deel van de omzet, of null zonder omzet
     * - months: per maand (1–12) ['revenue' => bedrag, 'costs' => bedrag, 'calls' => aantal]
     */
    public static function year(int $year): array
    {
        $conn = Db::getConnection();
        $months = array_fill(1, 12, ['revenue' => 0.0, 'costs' => 0.0, 'calls' => 0]);
        $types = array_fill_keys(array_keys(Invoice::TYPES), ['count' => 0, 'amount' => 0.0]);

        $statement = $conn->prepare(
            'SELECT MONTH(invoice_date) AS month, type, COUNT(*) AS count, SUM(amount_excl) AS amount
             FROM invoices
             WHERE YEAR(invoice_date) = :year
             GROUP BY MONTH(invoice_date), type'
        );
        $statement->bindValue(':year', $year, PDO::PARAM_INT);
        $statement->execute();
        foreach ($statement->fetchAll() as $row) {
            $months[(int) $row['month']]['revenue'] += (float) $row['amount'];
            $types[$row['type']]['count'] += (int) $row['count'];
            $types[$row['type']]['amount'] += (float) $row['amount'];
        }

        $statement = $conn->prepare(
            'SELECT MONTH(' . self::CLOSED_ON . ") AS month, COUNT(*) AS count
             FROM calls
             WHERE status = 'afgesloten' AND YEAR(" . self::CLOSED_ON . ') = :year
             GROUP BY month'
        );
        $statement->bindValue(':year', $year, PDO::PARAM_INT);
        $statement->execute();
        foreach ($statement->fetchAll() as $row) {
            $months[(int) $row['month']]['calls'] = (int) $row['count'];
            $months[(int) $row['month']]['costs'] = (int) $row['count'] * self::COST_PER_CALL;
        }

        $revenue = round(array_sum(array_column($months, 'revenue')), 2);
        $calls = array_sum(array_column($months, 'calls'));
        $costs = $calls * self::COST_PER_CALL;

        return [
            'subscriptions' => $types['abonnement'],
            'extra'         => $types['extra_oproep'],
            'calls'         => $calls,
            'revenue'       => $revenue,
            'costs'         => $costs,
            'profit'        => round($revenue - $costs, 2),
            'margin'        => $revenue > 0 ? ($revenue - $costs) / $revenue : null,
            'months'        => $months,
        ];
    }

    /**
     * Abonnementen die in dit jaar gestart zijn, maar waarvoor die klant dat jaar geen abonnementsfactuur heeft.
     * Ze zitten dus niet in de omzet. Dat zijn enkel klanten die geactiveerd zijn vóór issue 55.
     */
    public static function subscriptionsWithoutInvoice(int $year): int
    {
        $statement = Db::getConnection()->prepare(
            "SELECT COUNT(*) FROM subscriptions s
             WHERE s.status <> 'niet_actief' AND YEAR(s.start_date) = :year
               AND NOT EXISTS (SELECT 1 FROM invoices i
                               WHERE i.user_id = s.user_id AND i.type = 'abonnement'
                                 AND YEAR(i.invoice_date) = YEAR(s.start_date))"
        );
        $statement->bindValue(':year', $year, PDO::PARAM_INT);
        $statement->execute();
        return (int) $statement->fetchColumn();
    }

    /** Krijgt deze maand een waarschuwing? Er zijn kosten, en die zijn bijna even hoog als de omzet of hoger. */
    public static function isWarning(array $month): bool
    {
        return $month['costs'] > 0 && $month['costs'] >= self::WARNING_RATIO * $month['revenue'];
    }
}
