<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

// Hitung total pendaftar dari database
$total_pendaftar = 0;
$count_result = mysqli_query($db, 'SELECT COUNT(*) AS total FROM calon_siswa');
if ($count_result) {
    $row = mysqli_fetch_assoc($count_result);
    $total_pendaftar = (int) ($row['total'] ?? 0);
    mysqli_free_result($count_result);
}

// Pemetaan status notifikasi dari query string ?status=...
$status = isset($_GET['status']) ? (string) $_GET['status'] : '';
$alert = null;

switch ($status) {
    case 'sukses':
        $alert = [
            'type' => 'success',
            'icon' => '&#10003;',
            'title' => 'Pendaftaran berhasil disimpan.',
            'message' => 'Data calon siswa baru telah tercatat di sistem PPDB SMK Cendekia Teknologi Surabaya.'
        ];
        break;
    case 'updated':
        $alert = [
            'type' => 'info',
            'icon' => '&#9998;',
            'title' => 'Perubahan data berhasil disimpan.',
            'message' => 'Informasi pendaftar yang Anda sunting telah diperbarui pada database.'
        ];
        break;
    case 'deleted':
        $alert = [
            'type' => 'info',
            'icon' => '&#10003;',
            'title' => 'Data pendaftar telah dihapus.',
            'message' => 'Catatan calon siswa tersebut sudah dihapus secara permanen dari daftar.'
        ];
        break;
    case 'gagal':
        $alert = [
            'type' => 'danger',
            'icon' => '!',
            'title' => 'Proses tidak dapat diselesaikan.',
            'message' => 'Pastikan seluruh kolom terisi dengan benar atau coba ulangi beberapa saat lagi.'
        ];
        break;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PPDB — SMK Cendekia Teknologi Surabaya</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <header class="site-header">
        <div class="header-inner">
            <a href="index.php" class="brand">
                <span class="brand-mark" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#C48B28" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
                        <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
                    </svg>
                </span>
                <span>
                    <span class="brand-title">SMK Cendekia Teknologi Surabaya</span>
                    <span class="brand-subtitle">Portal Pendaftaran Siswa Baru (PPDB v1)</span>
                </span>
            </a>

            <nav class="top-nav" aria-label="Navigasi utama">
                <a href="index.php" class="nav-link active">Beranda</a>
                <a href="form-daftar.php" class="nav-link">Daftar Baru</a>
                <a href="list-siswa.php" class="nav-link">Daftar Pendaftar</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <?php if ($alert !== null): ?>
            <div class="alert alert-<?= e($alert['type']) ?>" role="status">
                <span class="alert-icon" aria-hidden="true"><?= $alert['icon'] ?></span>
                <div>
                    <strong><?= e($alert['title']) ?></strong>
                    <?= e($alert['message']) ?>
                </div>
            </div>
        <?php endif; ?>

        <section class="hero-panel">
            <div class="hero-copy">
                <span class="eyebrow">Tahun Ajaran 2026 / 2027</span>
                <h1>Penerimaan Peserta Didik Baru</h1>
                <p>
                    Selamat datang di sistem pendaftaran siswa baru <strong>SMK Cendekia Teknologi Surabaya</strong>.
                    Kelola pendaftaran calon peserta didik, perbarui biodata, dan pantau daftar pendaftar secara terpusat.
                </p>
            </div>
            <div class="stat-box" aria-label="Total pendaftar saat ini">
                <span class="stat-label">Total Pendaftar</span>
                <div class="stat-value"><?= e((string) $total_pendaftar) ?></div>
                <span class="stat-meta">Calon Siswa Terdaftar</span>
            </div>
        </section>

        <section class="menu-grid" aria-label="Menu utama aplikasi">
            <article class="action-card">
                <div>
                    <div class="card-badge" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="8.5" cy="7" r="4"></circle>
                            <line x1="20" y1="8" x2="20" y2="14"></line>
                            <line x1="23" y1="11" x2="17" y2="11"></line>
                        </svg>
                    </div>
                    <h2>Daftar Baru</h2>
                    <p>
                        Isi formulir pendaftaran calon siswa baru meliputi nama lengkap, alamat domisili,
                        jenis kelamin, agama, dan sekolah asal.
                    </p>
                </div>
                <div>
                    <a href="form-daftar.php" class="btn btn-primary">Buka Formulir Pendaftaran &rarr;</a>
                </div>
            </article>

            <article class="action-card">
                <div>
                    <div class="card-badge card-badge--gold" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                        </svg>
                    </div>
                    <h2>Daftar Pendaftar</h2>
                    <p>
                        Tinjau seluruh data calon siswa yang telah masuk, lakukan pembaruan informasi biodata,
                        atau hapus data yang tidak valid.
                    </p>
                </div>
                <div>
                    <a href="list-siswa.php" class="btn btn-gold">Lihat <?= e((string) $total_pendaftar) ?> Pendaftar &rarr;</a>
                </div>
            </article>
        </section>

        <section class="info-strip" aria-label="Informasi ringkas sekolah">
            <div class="info-item">
                <strong>Alamat Kampus</strong>
                <span>Jl. Raya Rungkut Madya No. 88, Surabaya</span>
            </div>
            <div class="info-item">
                <strong>Layanan Sekretariat</strong>
                <span>Senin &ndash; Jumat, 08.00 &ndash; 15.00 WIB</span>
            </div>
            <div class="info-item">
                <strong>Keamanan Data</strong>
                <span>Prepared Statements &amp; Output Escaping</span>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <strong>SMK Cendekia Teknologi Surabaya</strong> &middot; Aplikasi Pendaftaran Siswa Baru (CRUD v1)
    </footer>
</body>
</html>
