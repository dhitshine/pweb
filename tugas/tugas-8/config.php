<?php
declare(strict_types=1);

/**
 * Konfigurasi koneksi database (PDO) & helper global
 * SMK Cendekia Teknologi Surabaya — PPDB CRUD v1
 */

$db_host = getenv('DB_HOST') ?: '127.0.0.1';
$db_port = getenv('DB_PORT') ?: '3306';
$db_user = getenv('DB_USER') ?: 'root';
$db_pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
$db_name = getenv('DB_NAME') ?: 'pendaftaran_siswa_cendekia';

$dsn = "mysql:host={$db_host};port={$db_port};dbname={$db_name};charset=utf8mb4";

try {
    $db = new PDO($dsn, $db_user, $db_pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    exit(
        'Gagal terhubung ke database MySQL via PDO. Pastikan layanan MySQL/MariaDB aktif dan file database.sql sudah diimpor. '
        . 'Detail: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8')
    );
}

/**
 * Daftar pilihan valid untuk validasi form & tampilan.
 */
const ALLOWED_GENDER = ['Laki-laki', 'Perempuan'];
const ALLOWED_RELIGION = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'];

/**
 * Helper escaping output HTML untuk mencegah XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
