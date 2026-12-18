<?php
/**
 * Konfigurasi Koneksi Database PDO
 * Portal PPDB Online SMK Cendekia Teknologi Surabaya
 *
 * Penulis : Radhit Akriandra (5025251084)
 */

declare(strict_types=1);

define('DB_HOST', getenv('PPDB_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('PPDB_DB_PORT') ?: '3306');
define('DB_NAME', getenv('PPDB_DB_NAME') ?: 'ppdb_smk_cendekia');
define('DB_USER', getenv('PPDB_DB_USER') ?: 'root');
define('DB_PASS', getenv('PPDB_DB_PASS') !== false ? (string) getenv('PPDB_DB_PASS') : '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Mengembalikan instance PDO tunggal untuk seluruh permintaan.
 *
 * @throws PDOException
 */
function getDB(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);

    return $pdo;
}
