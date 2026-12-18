<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$siswa_list = [];
$query = mysqli_query(
    $db,
    'SELECT id, nama, alamat, jenis_kelamin, agama, sekolah_asal, created_at FROM calon_siswa ORDER BY id DESC'
);

if ($query) {
    while ($row = mysqli_fetch_assoc($query)) {
        $siswa_list[] = $row;
    }
    mysqli_free_result($query);
}

$total_siswa = count($siswa_list);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Pendaftar — SMK Cendekia Teknologi Surabaya</title>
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
                <a href="index.php" class="nav-link">Beranda</a>
                <a href="form-daftar.php" class="nav-link">Daftar Baru</a>
                <a href="list-siswa.php" class="nav-link active">Daftar Pendaftar</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <div class="page-header">
            <div>
                <h1>Daftar Calon Siswa Terdaftar</h1>
                <p>Data seluruh pendaftar yang masuk ke sistem PPDB SMK Cendekia Teknologi Surabaya.</p>
            </div>
            <a href="form-daftar.php" class="btn btn-primary">+ Tambah Pendaftar</a>
        </div>

        <section class="table-card" aria-label="Tabel data pendaftar">
            <?php if ($total_siswa === 0): ?>
                <div class="empty-state">
                    <h3>Belum Ada Pendaftar</h3>
                    <p>Data calon siswa masih kosong. Silakan tambahkan pendaftar baru terlebih dahulu.</p>
                    <a href="form-daftar.php" class="btn btn-primary">Daftar Siswa Baru</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th class="col-no">No</th>
                                <th>Nama Lengkap</th>
                                <th>Alamat</th>
                                <th>Jenis Kelamin</th>
                                <th>Agama</th>
                                <th>Sekolah Asal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($siswa_list as $index => $siswa): ?>
                                <?php
                                $id = (int) $siswa['id'];
                                $is_female = ($siswa['jenis_kelamin'] === 'Perempuan');
                                ?>
                                <tr>
                                    <td class="col-no"><?= e((string) ($index + 1)) ?></td>
                                    <td class="student-name"><?= e($siswa['nama']) ?></td>
                                    <td><?= e($siswa['alamat']) ?></td>
                                    <td>
                                        <span class="pill <?= $is_female ? 'pill-female' : 'pill-male' ?>">
                                            <?= e($siswa['jenis_kelamin']) ?>
                                        </span>
                                    </td>
                                    <td><?= e($siswa['agama']) ?></td>
                                    <td><?= e($siswa['sekolah_asal']) ?></td>
                                    <td>
                                        <div class="action-cell">
                                            <a href="form-edit.php?id=<?= e((string) $id) ?>" class="btn btn-sm btn-edit">
                                                Edit
                                            </a>
                                            <a
                                                href="hapus.php?id=<?= e((string) $id) ?>"
                                                class="btn btn-sm btn-delete js-delete-link"
                                                data-nama="<?= e($siswa['nama']) ?>"
                                            >
                                                Hapus
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="table-footer">
                    <span>Total pendaftar tercatat: <strong><?= e((string) $total_siswa) ?> siswa</strong></span>
                    <a href="index.php" class="btn btn-outline btn-sm">&larr; Kembali ke Beranda</a>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <footer class="site-footer">
        <strong>SMK Cendekia Teknologi Surabaya</strong> &middot; Aplikasi Pendaftaran Siswa Baru (CRUD v1)
    </footer>

    <script>
        document.querySelectorAll('.js-delete-link').forEach(function (link) {
            link.addEventListener('click', function (event) {
                var nama = link.getAttribute('data-nama') || 'calon siswa ini';
                var confirmed = window.confirm('Yakin ingin menghapus data pendaftar "' + nama + '"? Tindakan ini tidak dapat dibatalkan.');
                if (!confirmed) {
                    event.preventDefault();
                }
            });
        });
    </script>
</body>
</html>
