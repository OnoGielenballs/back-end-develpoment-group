<?php

/**
 * Een pechoproep van een klant.
 * Alle SQL voor oproepen zit in deze klasse.
 */
class Call
{
    /** Statussen waarbij de oproep nog loopt (nog niet afgesloten of geannuleerd). */
    public const OPEN_STATUSES = ['nieuw', 'toegewezen', 'onderweg', 'ter_plaatse'];

    /** Leesbare naam van een status, bv. 'ter_plaatse' → 'Ter plaatse'. */
    public static function statusLabel(string $status): string
    {
        return ucfirst(str_replace('_', ' ', $status));
    }

    /**
     * Aantal oproepen van een klant binnen een periode (bv. het lopende abonnementsjaar).
     * Geannuleerde oproepen tellen niet mee.
     */
    public static function countForCustomerBetween(int $customerId, string $from, string $to): int
    {
        $statement = Db::getConnection()->prepare(
            "SELECT COUNT(*) FROM calls
             WHERE customer_id = :customer_id
               AND status <> 'geannuleerd'
               AND DATE(created_at) BETWEEN :from AND :to"
        );
        $statement->bindValue(':customer_id', $customerId, PDO::PARAM_INT);
        $statement->bindValue(':from', $from);
        $statement->bindValue(':to', $to);
        $statement->execute();
        return (int) $statement->fetchColumn();
    }

    /** De lopende oproep van een klant (met voertuig), of null als er geen is. */
    public static function findOpenForCustomer(int $customerId): ?array
    {
        $placeholders = implode(', ', array_fill(0, count(self::OPEN_STATUSES), '?'));
        $statement = Db::getConnection()->prepare(
            "SELECT c.*, v.plate, v.brand, v.model
             FROM calls c
             JOIN vehicles v ON v.id = c.vehicle_id
             WHERE c.customer_id = ? AND c.status IN ($placeholders)
             ORDER BY c.created_at DESC
             LIMIT 1"
        );
        $statement->execute(array_merge([$customerId], self::OPEN_STATUSES));
        return $statement->fetch() ?: null;
    }
}
