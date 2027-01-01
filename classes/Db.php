<?php

/**
 * Eén databaseverbinding (PDO) voor de hele app.
 * Gebruik: $conn = Db::getConnection();
 */
class Db
{
    private static ?PDO $conn = null;

    public static function getConnection(): PDO
    {
        if (self::$conn === null) {
            $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            self::$conn = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            // NOW() en CURDATE() volgen zo dezelfde tijdzone als PHP.
            self::$conn->exec("SET time_zone = '" . date('P') . "'");
        }
        return self::$conn;
    }
}
