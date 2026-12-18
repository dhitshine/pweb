<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id <= 0) {
    header('Location: index.php?status=gagal');
    exit;
}

$sql = 'SELECT id, nama, alamat, jenis_kelamin, agama, sekolah_asal FROM calon_siswa WHERE id = ? LIMIT 1';
$stmt = mysqli_prepare($db, $sql);

if (!$stmt) {
    header('Location: index.php?status=gagal');
    exit;
}

mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$siswa = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);

if (!$siswa) {
    header('Location: index.php?status=gagal');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Data Pendaftar — SMK Cendekia Teknologi Surabaya</title>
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

    <main class="container container--narrow">
        <div class="page-header">
            <div>
                <h1>Edit Data Calon Siswa</h1>
                <p>Perbarui informasi pendaftar <strong><?= e($siswa['nama']) ?></strong> kemudian simpan perubahan.</p>
            </div>
            <a href="list-siswa.php" class="btn btn-outline btn-sm">&larr; Kembali ke Daftar</a>
        </div>

        <section class="card-surface">
            <form action="proses-edit.php" method="POST" autocomplete="off">
                <input type="hidden" name="id" value="<?= e((string) $siswa['id']) ?>">

                <div class="form-group">
                    <label for="nama" class="form-label">
                        Nama Lengkap <span class="required-mark">*</span>
                    </label>
                    <input
                        type="text"
                        id="nama"
                        name="nama"
                        class="form-control"
                        maxlength="100"
                        value="<?= e($siswa['nama']) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="alamat" class="form-label">
                        Alamat Domisili <span class="required-mark">*</span>
                    </label>
                    <textarea
                        id="alamat"
                        name="alamat"
                        class="form-control"
                        required
                    ><?= e($siswa['alamat']) ?></textarea>
                </div>

                <div class="form-group">
                    <span class="form-label">
                        Jenis Kelamin <span class="required-mark">*</span>
                    </span>
                    <div class="radio-group">
                        <?php foreach (ALLOWED_GENDER as $gender): ?>
                            <label class="radio-option">
                                <input
                                    type="radio"
                                    name="jenis_kelamin"
                                    value="<?= e($gender) ?>"
                                    <?= ($siswa['jenis_kelamin'] === $gender) ? 'checked' : '' ?>
                                    required
                                >
                                <span><?= e($gender) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label for="agama" class="form-label">
                        Agama <span class="required-mark">*</span>
                    </label>
                    <select id="agama" name="agama" class="form-control" required>
                        <option value="" disabled>-- Pilih Agama --</option>
                        <?php foreach (ALLOWED_RELIGION as $religion): ?>
                            <option
                                value="<?= e($religion) ?>"
                                <?= ($siswa['agama'] === $religion) ? 'selected' : '' ?>
                            >
                                <?= e($religion) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="sekolah_asal" class="form-label">
                        Sekolah Asal <span class="required-mark">*</span>
                    </label>
                    <input
                        type="text"
                        id="sekolah_asal"
                        name="sekolah_asal"
                        class="form-control"
                        maxlength="100"
                        value="<?= e($siswa['sekolah_asal']) ?>"
                        required
                    >
                </div>

                <div class="form-actions">
                    <a href="list-siswa.php" class="btn btn-outline">Batal</a>
                    <button type="submit" name="simpan" value="1" class="btn btn-gold">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </section>
    </main>

    <footer class="site-footer">
        <strong>SMK Cendekia Teknologi Surabaya</strong> &middot; Aplikasi Pendaftaran Siswa Baru (CRUD v1)
    </footer>
</body>
</html>
