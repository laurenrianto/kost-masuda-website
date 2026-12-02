<?php
declare(strict_types=1);

/**
 * Konfigurasi koneksi basis data.
 * Kredensial pribadi di app/config/local.php (diabaikan oleh Git).
 * Alternatif: variabel lingkungan DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS.
 */
$local = is_file(__DIR__ . '/local.php') ? require __DIR__ . '/local.php' : [];

define('DB_HOST', (string) ($local['host'] ?? (getenv('DB_HOST') ?: '127.0.0.1')));
define('DB_PORT', (string) ($local['port'] ?? (getenv('DB_PORT') ?: '5432')));
define('DB_NAME', (string) ($local['name'] ?? (getenv('DB_NAME') ?: 'kost_masuda')));
define('DB_USER', (string) ($local['user'] ?? (getenv('DB_USER') ?: 'postgres')));
define('DB_PASS', (string) ($local['pass'] ?? (getenv('DB_PASS') ?: '')));

/**
 * Koneksi PDO tunggal (singleton) ke PostgreSQL.
 * Semua kueri di aplikasi ini memakai prepared statement.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', DB_HOST, DB_PORT, DB_NAME);

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            exit(
                '<h1>Koneksi basis data gagal</h1><p>Periksa config/db.php. '
                . 'Pesan: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>'
            );
        }
    }

    return $pdo;
}
