<?php

namespace Pechpunt;

use PDO;

/**
 * Oproepen zoals de klant ze volgt: live status (Figma M1.6) en afgesloten dossier (M1.7).
 * Alleen lezen. Elke methode vraagt het id van de klant, zodat je nooit een oproep van iemand anders ziet.
 */
class CallTracking
{
    /** Stappen van de tijdlijn in volgorde: status => [tekst, kolom met het tijdstip of null]. */
    private const STEPS = [
        'nieuw'       => ['Oproep ontvangen', 'created_at'],
        'toegewezen'  => ['Pechverhelper toegewezen', 'assigned_at'],
        'onderweg'    => ['Onderweg naar jou', null], // het vertrekuur wordt niet bijgehouden
        'ter_plaatse' => ['Ter plaatse', 'arrived_at'],
        'afgesloten'  => ['Pech verholpen', 'closed_at'],
    ];

    /** Oplossing van het dossier: code => [titel, tekst in het overzicht]. */
    private const RESOLUTIONS = [
        'hersteld'      => ['Je kan weer verder!', 'Ter plaatse hersteld'],
        'getakeld'      => ['Je voertuig is getakeld', 'Getakeld'],
        'niet_opgelost' => ['Je oproep is afgesloten', 'Niet opgelost'],
    ];

    /**
     * Een oproep met voertuig, pechverhelper en zijn takelwagen.
     * call_number = de hoeveelste oproep in het abonnementsjaar; geannuleerde tellen niet mee
     * (zelfde regel als Call::countForCustomerBetween).
     */
    private const BASE_SQL = "
        SELECT c.*, v.plate, v.brand, v.model,
               d.firstname AS driver_firstname, d.lastname AS driver_lastname, d.phone AS driver_phone,
               (SELECT t.plate FROM tow_trucks t WHERE t.user_id = d.id ORDER BY t.id LIMIT 1) AS truck_plate,
               (SELECT COUNT(*) FROM calls c2
                WHERE c2.customer_id = c.customer_id AND c2.status <> 'geannuleerd' AND c2.id <= c.id
                  AND DATE(c2.created_at) BETWEEN s.start_date AND s.end_date) AS call_number
        FROM calls c
        JOIN vehicles v ON v.id = c.vehicle_id
        LEFT JOIN users d ON d.id = c.driver_id
        LEFT JOIN subscriptions s ON s.id = (
            SELECT MAX(s2.id) FROM subscriptions s2
            WHERE s2.user_id = c.customer_id AND DATE(c.created_at) BETWEEN s2.start_date AND s2.end_date
        )";

    /** Eén oproep van deze klant, of null als hij niet bestaat of van iemand anders is. */
    public static function findForCustomer(int $callId, int $customerId): ?array
    {
        $statement = Db::getConnection()->prepare(
            self::BASE_SQL . ' WHERE c.id = :id AND c.customer_id = :customer_id'
        );
        $statement->bindValue(':id', $callId, PDO::PARAM_INT);
        $statement->bindValue(':customer_id', $customerId, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetch() ?: null;
    }

    /** Filters van "Mijn oproepen" (Figma M1.8): code => [tekst, statussen]. */
    public const FILTERS = [
        'alle'     => ['Alle', [...Call::OPEN_STATUSES, 'afgesloten', 'geannuleerd']],
        'lopend'   => ['Lopend', Call::OPEN_STATUSES],
        'afgerond' => ['Afgerond', ['afgesloten', 'geannuleerd']],
    ];

    /** Alle oproepen van deze klant, nieuwste eerst, met de status van de factuur bij een extra oproep. */
    public static function historyForCustomer(int $customerId, string $filter = 'alle'): array
    {
        $statuses = (self::FILTERS[$filter] ?? self::FILTERS['alle'])[1];
        $placeholders = implode(', ', array_fill(0, count($statuses), '?'));
        $sql = str_replace(
            'SELECT c.*,',
            "SELECT c.*, (SELECT i.status FROM invoices i
                          WHERE i.call_id = c.id AND i.type = 'extra_oproep' ORDER BY i.id LIMIT 1) AS invoice_status,",
            self::BASE_SQL
        );
        $statement = Db::getConnection()->prepare(
            "$sql WHERE c.customer_id = ? AND c.status IN ($placeholders) ORDER BY c.created_at DESC, c.id DESC"
        );
        $statement->execute([$customerId, ...$statuses]);
        return $statement->fetchAll();
    }

    /**
     * Wat een oproep kost, kort voor in de lijst: [tekst, css-klasse],
     * bv. ["Oproep 2/3", "is-free"] of ["€ 80 te betalen", "is-extra"].
     */
    public static function costLabel(array $call): array
    {
        if ($call['status'] === 'geannuleerd') {
            return ['Telt niet', 'is-none'];
        }
        if ($call['is_extra']) {
            $paid = ($call['invoice_status'] ?? null) === 'betaald';
            return ['€ ' . number_format(Call::EXTRA_PRICE, 0, ',', '.') . ($paid ? ' betaald' : ' te betalen'), 'is-extra'];
        }
        $number = (int) $call['call_number'];
        return [$number > 0 ? 'Oproep ' . $number . '/' . Subscription::INCLUDED_CALLS : 'Inbegrepen', 'is-free'];
    }

    /** Loopt de oproep nog? Dan blijft de pagina verversen. */
    public static function isOpen(array $call): bool
    {
        return in_array($call['status'], Call::OPEN_STATUSES, true);
    }

    /**
     * De tijdlijn: per stap de tekst, het uur (of null) en de toestand 'done', 'current' of 'todo'.
     */
    public static function steps(array $call): array
    {
        $current = array_search($call['status'], array_keys(self::STEPS), true);
        $steps = [];
        foreach (array_values(self::STEPS) as $index => [$label, $column]) {
            $time = $column !== null ? $call[$column] : null;
            $steps[] = [
                'label' => $label,
                'time'  => $time !== null ? date('H:i', strtotime($time)) : null,
                'state' => $index < $current ? 'done' : ($index === $current ? 'current' : 'todo'),
            ];
        }
        return $steps;
    }

    /** De titel boven de tijdlijn, bv. "Jonas is onderweg". */
    public static function headline(array $call): string
    {
        $name = $call['driver_firstname'] ?? 'Je pechverhelper';
        return match ($call['status']) {
            'nieuw'       => 'We zoeken een pechverhelper',
            'toegewezen'  => $name . ' komt je helpen',
            'onderweg'    => $name . ' is onderweg',
            'ter_plaatse' => $name . ' is ter plaatse',
            'geannuleerd' => 'Deze oproep is geannuleerd',
            default       => (self::RESOLUTIONS[$call['resolution']] ?? self::RESOLUTIONS['niet_opgelost'])[0],
        };
    }

    /** Hoe de pech opgelost is, bv. "Ter plaatse hersteld". */
    public static function resolutionLabel(array $call): string
    {
        return self::RESOLUTIONS[$call['resolution']][1] ?? 'Afgesloten';
    }

    /** Wat de klant voor deze oproep betaalt (incl. btw). */
    public static function price(array $call): float
    {
        return $call['is_extra'] ? Call::EXTRA_PRICE : 0.0;
    }
}
