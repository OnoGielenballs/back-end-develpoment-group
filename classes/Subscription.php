<?php

/**
 * Jaarabonnement van een klant: €200 excl. btw, 3 oproepen inbegrepen.
 */
class Subscription
{
    public const PRICE_EXCL = 200.00;
    public const INCLUDED_CALLS = 3;

    /** Heeft deze klant vandaag een actief abonnement? */
    public static function hasActive(int $userId): bool
    {
        $statement = Db::getConnection()->prepare(
            "SELECT COUNT(*) FROM subscriptions
             WHERE user_id = :user_id
               AND status = 'actief'
               AND CURDATE() BETWEEN start_date AND end_date"
        );
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->execute();
        return (int) $statement->fetchColumn() > 0;
    }
}
