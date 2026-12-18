<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Formulir Pendaftaran — SMK Cendekia Teknologi Surabaya</title>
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
                <a href="form-daftar.php" class="nav-link active">Daftar Baru</a>
                <a href="list-siswa.php" class="nav-link">Daftar Pendaftar</a>
            </nav>
        </div>
    </header>

    <main class="container container--narrow">
        <div class="page-header">
            <div>
                <h1>Formulir Pendaftaran Siswa Baru</h1>
                <p>Lengkapi seluruh data calon peserta didik dengan benar sesuai dokumen resmi.</p>
            </div>
            <a href="index.php" class="btn btn-outline btn-sm">&larr; Kembali</a>
        </div>

        <section class="card-surface">
            <form action="proses-pendaftaran.php" method="POST" autocomplete="off">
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
                        placeholder="Contoh: Bagas Pratama Putra"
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
                        placeholder="Tuliskan nama jalan, nomor rumah, kecamatan, dan kota/kabupaten"
                        required
                    ></textarea>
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
                        <option value="" disabled selected>-- Pilih Agama --</option>
                        <?php foreach (ALLOWED_RELIGION as $religion): ?>
                            <option value="<?= e($religion) ?>"><?= e($religion) ?></option>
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
                        placeholder="Contoh: SMPN 19 Surabaya"
                        required
                    >
                </div>

                <div class="form-actions">
                    <a href="index.php" class="btn btn-outline">Batal</a>
                    <button type="submit" name="daftar" value="1" class="btn btn-primary">
                        Simpan Pendaftaran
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
