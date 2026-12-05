<?php
/**
 * Project: Rakeeza Physio & Rehab Web System
 * Course: IAU CCSIT - CIS 209 (Term 1, 2026-2027)
 * Authors: Mishal Al-jumaih, Alwaleed Alzahrani, Abdullah Saad
 * Tier: Data Layer / Database Connection
 * Description: PDO connection provider using prepared statements.
 *              Credentials come from secrets outside the web root (see config/env.php).
 *              Enforces UTF-8, exception error mode, and associative fetch mode.
 */

require_once __DIR__ . '/env.php';

// ==========================================
// Database Configuration (secrets live outside the web root)
// ==========================================
// In production use a least-privilege account (SELECT, INSERT, UPDATE, DELETE only).
if (!defined('DB_HOST')) {
    define('DB_HOST', secret('db_host', 'localhost'));
    define('DB_PORT', secret('db_port', '3306'));
    define('DB_NAME', secret('db_name', 'rehab_clinic_db'));
    define('DB_USER', secret('db_user', 'root'));
    define('DB_PASS', secret('db_pass', ''));
    define('DB_CHARSET', 'utf8mb4');
}

/**
 * Database — Singleton PDO connection provider.
 */
class Database
{
    /** @var PDO|null Cached connection instance */
    private static ?PDO $instance = null;

    /**
     * Return a configured PDO instance (creates one on first call).
     * On failure the real reason is logged and a generic 500 page is shown.
     *
     * @return PDO
     */
    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $dsn = 'mysql:host=' . DB_HOST
                 . ';port=' . DB_PORT
                 . ';dbname=' . DB_NAME
                 . ';charset=' . DB_CHARSET;

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                error_log('Database connection failed: ' . $e->getMessage());
                throw new RuntimeException('Database connection failed');
            }
        }

        return self::$instance;
    }

    /** Prevent cloning */
    private function __clone() {}

    /** Prevent unserialization */
    public function __wakeup()
    {
        throw new \Exception('Cannot unserialize singleton');
    }
}

/**
 * Shortcut for Database::getConnection().
 */
function db(): PDO
{
    return Database::getConnection();
}
