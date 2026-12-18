<?php
/**
 * Konfigurasi Koneksi Database PDO
 * Sistem PPDB Online SMK Cendekia Teknologi Surabaya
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
 * Mengembalikan instance PDO tunggal (singleton) untuk koneksi ke MySQL/MariaDB.
 *
 * @throws PDOException Jika koneksi ke server basis data gagal.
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

/**
 * Pengujian mandiri ketika berkas ini dijalankan langsung melalui CLI atau browser.
 */
if (realpath(__FILE__) === realpath($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    $isCli = PHP_SAPI === 'cli';

    try {
        $db = getDB();
        $version = (string) $db->query('SELECT VERSION()')->fetchColumn();
        $counts = [
            'users'       => (int) $db->query('SELECT COUNT(*) FROM users')->fetchColumn(),
            'jurusan'     => (int) $db->query('SELECT COUNT(*) FROM jurusan')->fetchColumn(),
            'calon_siswa' => (int) $db->query('SELECT COUNT(*) FROM calon_siswa')->fetchColumn(),
        ];

        if ($isCli) {
            echo "[OK] Terhubung ke database '" . DB_NAME . "' di " . DB_HOST . ':' . DB_PORT . PHP_EOL;
            echo "     Versi Server : {$version}" . PHP_EOL;
            echo "     Jumlah users : {$counts['users']}" . PHP_EOL;
            echo "     Jumlah jurusan : {$counts['jurusan']}" . PHP_EOL;
            echo "     Jumlah calon_siswa : {$counts['calon_siswa']}" . PHP_EOL;
        } else {
            header('Content-Type: text/html; charset=utf-8');
            $safeDb = htmlspecialchars(DB_NAME, ENT_QUOTES, 'UTF-8');
            $safeVer = htmlspecialchars($version, ENT_QUOTES, 'UTF-8');
            echo "<!DOCTYPE html><html lang=\"id\"><head><meta charset=\"UTF-8\"><title>Uji Koneksi Database PPDB</title>";
            echo "<style>body{font-family:system-ui,sans-serif;background:#F7F6F1;color:#1C2B27;padding:2rem;}";
            echo ".card{max-width:560px;margin:0 auto;background:#fff;border:1px solid #d9d6cc;border-top:4px solid #14453D;border-radius:10px;padding:1.5rem 2rem;}";
            echo "h1{margin-top:0;color:#14453D;font-size:1.25rem;}code{background:#f1efe8;padding:2px 6px;border-radius:4px;}";
            echo "table{width:100%;border-collapse:collapse;margin-top:1rem;}td,th{text-align:left;padding:.5rem;border-bottom:1px solid #ece9e0;}</style></head><body>";
            echo "<div class=\"card\"><h1>Koneksi Database Berhasil</h1>";
            echo "<p>Terhubung ke <code>{$safeDb}</code> (Server: <code>{$safeVer}</code>).</p>";
            echo "<table><thead><tr><th>Tabel</th><th>Jumlah Baris</th></tr></thead><tbody>";
            foreach ($counts as $table => $total) {
                echo "<tr><td><code>{$table}</code></td><td>{$total}</td></tr>";
            }
            echo "</tbody></table></div></body></html>";
        }
    } catch (PDOException $e) {
        $msg = $e->getMessage();
        if ($isCli) {
            fwrite(STDERR, "[GAGAL] Koneksi ke database '" . DB_NAME . "' gagal: {$msg}" . PHP_EOL);
            exit(1);
        }

        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
        $safeMsg = htmlspecialchars($msg, ENT_QUOTES, 'UTF-8');
        echo "<!DOCTYPE html><html lang=\"id\"><head><meta charset=\"UTF-8\"><title>Uji Koneksi Gagal</title></head><body>";
        echo "<h2>Koneksi Database Gagal</h2><p>{$safeMsg}</p></body></html>";
    }
}
