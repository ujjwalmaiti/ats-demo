<?php
/**
 * Database Configuration - PDO Singleton
 * ATS - Applicant Tracking System
 */

class Database {
    private static ?PDO $instance = null;

    private static string $host     = 'localhost';
    private static string $dbname   = 'ats_db';
    private static string $username = 'root';
    private static string $password = '';
    private static string $charset  = 'utf8mb4';

    private function __construct() {}
    private function __clone() {}

    public static function getInstance(): PDO {
        if (self::$instance === null) {
            $dsn = "mysql:host=" . self::$host . ";dbname=" . self::$dbname . ";charset=" . self::$charset;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            try {
                self::$instance = new PDO($dsn, self::$username, self::$password, $options);
            } catch (PDOException $e) {
                error_log("DB Connection failed: " . $e->getMessage());
                die(json_encode(['success' => false, 'message' => 'Database connection failed. Please check config.']));
            }
        }
        return self::$instance;
    }

    /** Shorthand to get PDO instance */
    public static function get(): PDO {
        return self::getInstance();
    }
}
