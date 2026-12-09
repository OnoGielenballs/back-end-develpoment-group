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

    /**
     * Nieuwe klant: abonnement staat eerst op 'niet_actief'.
     * Een medewerker activeert het zodra de betaling binnen is (issue 1.6).
     */
    public static function createForUser(int $userId): void
    {
        $statement = Db::getConnection()->prepare(
            "INSERT INTO subscriptions (user_id, status, price_excl)
             VALUES (:user_id, 'niet_actief', :price)"
        );
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->bindValue(':price', self::PRICE_EXCL);
        $statement->execute();
    }
}
