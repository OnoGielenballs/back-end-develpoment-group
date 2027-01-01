<?php

namespace Pechpunt;

use InvalidArgumentException;
use PDO;
use Throwable;

/**
 * Jaarabonnement van een klant: €200 excl. btw, 3 oproepen inbegrepen.
 */
class Subscription
{
    public const PRICE_EXCL = 200.00;
    public const INCLUDED_CALLS = 3;

    /** Heeft deze klant vandaag een geldig abonnement? Een opgezegd abonnement blijft geldig tot de einddatum. */
    public static function hasActive(int $userId): bool
    {
        $statement = Db::getConnection()->prepare(
            "SELECT COUNT(*) FROM subscriptions
             WHERE user_id = :user_id
               AND status IN ('actief', 'opgezegd')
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

    /** Het abonnement dat vandaag geldig is (ook als het opgezegd is), of null. */
    public static function findActiveByUser(int $userId): ?array
    {
        $statement = Db::getConnection()->prepare(
            "SELECT * FROM subscriptions
             WHERE user_id = :user_id
               AND status IN ('actief', 'opgezegd')
               AND CURDATE() BETWEEN start_date AND end_date
             ORDER BY end_date DESC
             LIMIT 1"
        );
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetch() ?: null;
    }

    /** Het meest recente abonnement van een klant, of null. */
    public static function findLatestByUser(int $userId): ?array
    {
        $statement = Db::getConnection()->prepare(
            'SELECT * FROM subscriptions WHERE user_id = :user_id ORDER BY id DESC LIMIT 1'
        );
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetch() ?: null;
    }

    /**
     * Activeert het abonnement van een klant: vanaf vandaag, één jaar geldig, met de factuur erbij.
     * Geeft het geactiveerde abonnement terug.
     */
    public static function activate(int $userId): array
    {
        $subscription = self::findLatestByUser($userId);
        if ($subscription === null) {
            throw new InvalidArgumentException('Deze klant heeft geen abonnement.');
        }
        if (self::hasActive($userId)) {
            throw new InvalidArgumentException('Dit abonnement is al actief.');
        }

        $conn = Db::getConnection();
        // Abonnement en factuur samen opslaan: mislukt het ene, dan ook het andere niet bewaren.
        $conn->beginTransaction();
        try {
            // De einddatum in de voorwaarde: twee keer tegelijk klikken geeft zo maar één factuur.
            $statement = $conn->prepare(
                "UPDATE subscriptions
                 SET status = 'actief',
                     start_date = CURDATE(),
                     end_date = DATE_SUB(DATE_ADD(CURDATE(), INTERVAL 1 YEAR), INTERVAL 1 DAY)
                 WHERE id = :id AND (end_date IS NULL OR end_date < CURDATE())"
            );
            $statement->bindValue(':id', (int) $subscription['id'], PDO::PARAM_INT);
            $statement->execute();
            if ($statement->rowCount() === 0) {
                throw new InvalidArgumentException('Dit abonnement is al actief.');
            }
            Invoice::createForSubscription($userId);
            $conn->commit();
        } catch (Throwable $ex) {
            $conn->rollBack();
            throw $ex;
        }

        return self::findLatestByUser($userId);
    }

    /** Prijs van een jaar incl. btw, bv. 242.00. */
    public static function priceIncl(): float
    {
        return round(self::PRICE_EXCL * (1 + Invoice::VAT_RATE), 2);
    }

    /**
     * Zegt het lopende abonnement van een klant op (Figma M5.1) en geeft het terug.
     * De klant houdt pechhulp tot en met de einddatum.
     */
    public static function cancel(int $userId): array
    {
        $subscription = self::findActiveByUser($userId);
        if ($subscription === null) {
            throw new InvalidArgumentException('Je hebt geen actief abonnement.');
        }

        // De voorwaarde staat in de UPDATE zelf, zodat twee keer klikken maar één keer opzegt.
        $statement = Db::getConnection()->prepare(
            "UPDATE subscriptions SET status = 'opgezegd' WHERE id = :id AND user_id = :user_id AND status = 'actief'"
        );
        $statement->bindValue(':id', (int) $subscription['id'], PDO::PARAM_INT);
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->execute();
        if ($statement->rowCount() === 0) {
            throw new InvalidArgumentException('Je abonnement is al opgezegd.');
        }
        return $subscription;
    }
}
