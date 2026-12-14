<?php
date_default_timezone_set('Asia/Manila');

class Database {
    private const HOST = 'localhost';
    private const NAME = 'pc_you_connect';
    private const USER = 'root';
    private const PASS = '';
    private static ?PDO $pdo = null;

    public static function conn(): PDO {
        if (self::$pdo === null) {
            self::$pdo = new PDO(
                'mysql:host=' . self::HOST . ';dbname=' . self::NAME . ';charset=utf8mb4',
                self::USER, self::PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
            self::ensureFacilityUnavailabilityColumns();
        }
        return self::$pdo;
    }

    private static function ensureFacilityUnavailabilityColumns(): void {
        $columns = [
            'unavailable_reason' => 'TEXT DEFAULT NULL',
            'unavailable_start_date' => 'DATE DEFAULT NULL',
            'unavailable_end_date' => 'DATE DEFAULT NULL',
        ];
        foreach ($columns as $name => $definition) {
            $st = self::$pdo->query("SHOW COLUMNS FROM facilities LIKE " . self::$pdo->quote($name));
            if (!$st->fetch()) {
                self::$pdo->exec("ALTER TABLE facilities ADD COLUMN `$name` $definition");
            }
        }
    }
}
function db(): PDO { return Database::conn(); }