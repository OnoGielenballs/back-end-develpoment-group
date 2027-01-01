<?php

namespace Pechpunt;

use PDO;

/**
 * Een factuur van een klant: het jaarabonnement of een extra oproep.
 * Alle SQL voor facturen zit in deze klasse.
 */
class Invoice
{
    public const VAT_RATE = 0.21;

    /** Aantal dagen dat de klant heeft om te betalen. */
    public const PAYMENT_DAYS = 14;

    /** Leesbare naam per type factuur. */
    public const TYPES = [
        'abonnement'   => 'Jaarabonnement',
        'extra_oproep' => 'Extra oproep',
    ];

    /**
     * Maakt de factuur voor een extra oproep en geeft het id terug.
     * De prijs is incl. btw (€ 80,00), dus het bedrag excl. wordt teruggerekend: € 66,12 + € 13,88 btw.
     * Bestaat er al een factuur voor deze oproep, dan komt er geen tweede.
     */
    public static function createForExtraCall(int $userId, int $callId): int
    {
        $conn = Db::getConnection();

        $statement = $conn->prepare("SELECT id FROM invoices WHERE call_id = :call_id AND type = 'extra_oproep'");
        $statement->bindValue(':call_id', $callId, PDO::PARAM_INT);
        $statement->execute();
        $existingId = $statement->fetchColumn();
        if ($existingId !== false) {
            return (int) $existingId;
        }

        // Btw als verschil, zodat excl. + btw altijd precies de prijs incl. is.
        $amountExcl = round(Call::EXTRA_PRICE / (1 + self::VAT_RATE), 2);
        $vat = round(Call::EXTRA_PRICE - $amountExcl, 2);

        $statement = $conn->prepare(
            "INSERT INTO invoices (user_id, call_id, type, amount_excl, vat, status, invoice_date, due_date)
             VALUES (:user_id, :call_id, 'extra_oproep', :amount_excl, :vat, 'open',
                     CURDATE(), DATE_ADD(CURDATE(), INTERVAL :days DAY))"
        );
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->bindValue(':call_id', $callId, PDO::PARAM_INT);
        $statement->bindValue(':amount_excl', $amountExcl);
        $statement->bindValue(':vat', $vat);
        $statement->bindValue(':days', self::PAYMENT_DAYS, PDO::PARAM_INT);
        $statement->execute();

        return (int) $conn->lastInsertId();
    }

    /**
     * Maakt de factuur voor een jaarabonnement (€ 200 + 21% btw = € 242) en geeft het id terug.
     * Een medewerker activeert pas als de betaling binnen is, dus de factuur staat meteen op betaald.
     */
    public static function createForSubscription(int $userId): int
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare(
            "INSERT INTO invoices (user_id, type, amount_excl, vat, status, invoice_date, due_date)
             VALUES (:user_id, 'abonnement', :amount_excl, :vat, 'betaald',
                     CURDATE(), DATE_ADD(CURDATE(), INTERVAL :days DAY))"
        );
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->bindValue(':amount_excl', Subscription::PRICE_EXCL);
        $statement->bindValue(':vat', round(Subscription::PRICE_EXCL * self::VAT_RATE, 2));
        $statement->bindValue(':days', self::PAYMENT_DAYS, PDO::PARAM_INT);
        $statement->execute();

        return (int) $conn->lastInsertId();
    }

    /** Alle facturen van één klant, nieuwste eerst. */
    public static function findByUser(int $userId): array
    {
        $statement = Db::getConnection()->prepare(
            'SELECT * FROM invoices WHERE user_id = :user_id ORDER BY invoice_date DESC, id DESC'
        );
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    /** Leesbare naam van een type, bv. 'extra_oproep' → 'Extra oproep'. */
    public static function typeLabel(string $type): string
    {
        return self::TYPES[$type] ?? ucfirst(str_replace('_', ' ', $type));
    }

    /** Factuurnummer zoals in Figma M1.9, opgebouwd uit het jaar en het id, bv. "F-2026-0012". */
    public static function number(array $invoice): string
    {
        return sprintf('F-%s-%04d', substr($invoice['invoice_date'], 0, 4), $invoice['id']);
    }

    /** Bedrag incl. btw van één factuur. */
    public static function amountIncl(array $invoice): float
    {
        return round((float) $invoice['amount_excl'] + (float) $invoice['vat'], 2);
    }

    /** Totaal incl. btw van de facturen die nog niet betaald zijn. */
    public static function openTotal(array $invoices): float
    {
        $open = array_filter($invoices, fn (array $invoice) => $invoice['status'] === 'open');
        return round(array_sum(array_map([self::class, 'amountIncl'], $open)), 2);
    }
}
