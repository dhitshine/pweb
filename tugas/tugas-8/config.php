<?php
declare(strict_types=1);

/**
 * Konfigurasi koneksi database & helper global
 * SMK Cendekia Teknologi Surabaya — PPDB CRUD v1
 */

$db_host = getenv('DB_HOST') ?: 'localhost';
$db_user = getenv('DB_USER') ?: 'root';
$db_pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
$db_name = getenv('DB_NAME') ?: 'pendaftaran_siswa_cendekia';

mysqli_report(MYSQLI_REPORT_OFF);

$db = mysqli_connect($db_host, $db_user, $db_pass, $db_name);

if (!$db) {
    http_response_code(500);
    exit(
        'Gagal terhubung ke database MySQL. Pastikan layanan MySQL aktif dan file database.sql sudah diimpor. '
        . 'Detail: ' . htmlspecialchars(mysqli_connect_error(), ENT_QUOTES, 'UTF-8')
    );
}

mysqli_set_charset($db, 'utf8mb4');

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
