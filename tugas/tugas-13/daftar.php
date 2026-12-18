<?php
/**
 * Formulir Pendaftaran Calon Siswa Baru + Upload Pas Foto 3x4 (CREATE)
 * SMK Cendekia Teknologi Surabaya
 *
 * Penulis : Radhit Akriandra (5025251084)
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth_guard.php';

$authUser = currentUser();
if ($authUser !== null && $authUser['role'] === 'pengurus') {
    renderForbiddenPage('', 'Role Pengurus bersifat read-only dan tidak diizinkan menambahkan data pendaftar.');
}

$pageTitle = 'Formulir Pendaftaran Siswa Baru';
$activeNav = 'daftar';
$extraScripts = ['assets/js/photo-preview.js'];

$errors = [];
$formError = null;
$jurusanList = [];
$previewNoReg = 'PPDB-' . date('Y') . '-0001';
$existingStudentReg = null;

$old = [
    'nama_lengkap'    => ($authUser !== null && $authUser['role'] === 'siswa') ? $authUser['nama_lengkap'] : '',
    'nisn'            => '',
    'jenis_kelamin'   => '',
    'tempat_lahir'    => '',
    'tanggal_lahir'   => '',
    'agama'           => '',
    'alamat'          => '',
    'no_hp'           => '',
    'email'           => ($authUser !== null && $authUser['role'] === 'siswa') ? $authUser['email'] : '',
    'sekolah_asal'    => '',
    'nilai_rata_rata' => '',
    'jurusan_id'      => 0,
];

$uploadedFoto = null;

try {
    $db = getDB();
    $jurusanList = getAllJurusan($db);
    $previewNoReg = generateNoRegistrasi($db);

    if ($authUser !== null && $authUser['role'] === 'siswa') {
        $chk = $db->prepare('SELECT id, no_registrasi FROM calon_siswa WHERE user_id = :uid LIMIT 1');
        $chk->execute([':uid' => $authUser['id']]);
        $existingStudentReg = $chk->fetch() ?: null;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            $formError = 'Token keamanan tidak valid atau sesi telah kedaluwarsa. Silakan muat ulang halaman dan coba lagi.';
        } elseif ($existingStudentReg !== null) {
            $formError = 'Akun siswa Anda sudah terdaftar dengan nomor registrasi ' . $existingStudentReg['no_registrasi'] . '.';
        } else {
            $result = validateCalonSiswaInput($_POST, $db, null, false);
            $old = array_merge($old, $result['data']);
            $errors = $result['errors'];

            if (empty($errors) && isset($_FILES['pas_foto']) && is_array($_FILES['pas_foto'])) {
                $uploadResult = uploadPasFoto($_FILES['pas_foto'], null);
                if ($uploadResult['error'] !== null) {
                    $errors['pas_foto'] = $uploadResult['error'];
                } else {
                    $uploadedFoto = $uploadResult['filename'];
                }
            }

            if (empty($errors)) {
                $noRegistrasi = generateNoRegistrasi($db);
                $boundUserId = ($authUser !== null && $authUser['role'] === 'siswa') ? $authUser['id'] : null;

                $stmt = $db->prepare('
                    INSERT INTO calon_siswa (
                        no_registrasi, user_id, nama_lengkap, nisn, jenis_kelamin,
                        tempat_lahir, tanggal_lahir, agama, alamat, no_hp, email,
                        sekolah_asal, nilai_rata_rata, pas_foto, jurusan_id, status_verifikasi
                    ) VALUES (
                        :no_registrasi, :user_id, :nama_lengkap, :nisn, :jenis_kelamin,
                        :tempat_lahir, :tanggal_lahir, :agama, :alamat, :no_hp, :email,
                        :sekolah_asal, :nilai_rata_rata, :pas_foto, :jurusan_id, :status_verifikasi
                    )
                ');

                $stmt->execute([
                    ':no_registrasi'     => $noRegistrasi,
                    ':user_id'           => $boundUserId,
                    ':nama_lengkap'      => $old['nama_lengkap'],
                    ':nisn'              => $old['nisn'],
                    ':jenis_kelamin'     => $old['jenis_kelamin'],
                    ':tempat_lahir'      => $old['tempat_lahir'],
                    ':tanggal_lahir'     => $old['tanggal_lahir'],
                    ':agama'             => $old['agama'],
                    ':alamat'            => $old['alamat'],
                    ':no_hp'             => $old['no_hp'],
                    ':email'             => $old['email'],
                    ':sekolah_asal'      => $old['sekolah_asal'],
                    ':nilai_rata_rata'   => $old['nilai_rata_rata'],
                    ':pas_foto'          => $uploadedFoto,
                    ':jurusan_id'        => $old['jurusan_id'],
                    ':status_verifikasi' => 'Menunggu',
                ]);

                setFlash(
                    'success',
                    'Pendaftaran berhasil disimpan! Nomor registrasi calon siswa: ' . $noRegistrasi . '.'
                );

                if ($authUser !== null && $authUser['role'] === 'siswa') {
                    redirect('dashboard_siswa.php');
                }
                if ($authUser !== null && in_array($authUser['role'], ['admin', 'pegawai'], true)) {
                    redirect('pendaftar.php');
                }
                redirect('index.php');
            }
        }
    }
} catch (PDOException $e) {
    if ($uploadedFoto !== null) {
        deletePasFoto($uploadedFoto);
    }
    $formError = 'Terjadi kesalahan basis data: ' . $e->getMessage();
}

$cancelUrl = 'index.php';
if ($authUser !== null) {
    $cancelUrl = $authUser['role'] === 'siswa' ? 'dashboard_siswa.php' : 'pendaftar.php';
}

require __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <div>
    <h1 class="h3 mb-1">Formulir Pendaftaran Calon Siswa Baru</h1>
    <p class="text-muted mb-0">Isi biodata, data akademik, dan unggah pas foto 3&times;4 calon peserta didik secara akurat.</p>
  </div>
  <div class="card-cendekia px-3 py-2 text-end">
    <div class="small text-muted">Estimasi No. Registrasi</div>
    <div class="font-mono-code fw-bold text-dark"><?= e($previewNoReg) ?></div>
  </div>
</div>

<?php if ($existingStudentReg !== null): ?>
  <div class="alert alert-info border-0 shadow-sm mb-4" role="alert">
    Akun Anda sudah memiliki pendaftaran dengan nomor
    <strong class="font-mono-code"><?= e((string) $existingStudentReg['no_registrasi']) ?></strong>.
    <a href="dashboard_siswa.php" class="alert-link ms-1">Lihat status di Dashboard Siswa &rarr;</a>
  </div>
<?php endif; ?>

<?php if ($formError !== null): ?>
  <div class="alert alert-danger border-0 shadow-sm mb-4" role="alert">
    <?= e($formError) ?>
  </div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
  <div class="alert alert-warning border-0 shadow-sm mb-4" role="alert">
    <strong>Periksa kembali isian formulir:</strong> terdapat <?= count($errors) ?> kolom yang belum valid.
  </div>
<?php endif; ?>

<form method="post" action="daftar.php" enctype="multipart/form-data" class="card-cendekia p-4 needs-validation" novalidate>
  <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

  <div class="section-divider">1. Biodata Calon Siswa</div>
  <div class="row g-3 mb-4">
    <div class="col-md-7">
      <label for="nama_lengkap" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
      <input
        type="text"
        id="nama_lengkap"
        name="nama_lengkap"
        class="form-control <?= isset($errors['nama_lengkap']) ? 'is-invalid' : '' ?>"
        value="<?= e((string) $old['nama_lengkap']) ?>"
        placeholder="Sesuai ijazah SMP/MTs"
        minlength="3"
        maxlength="120"
        required
      >
      <div class="invalid-feedback"><?= e($errors['nama_lengkap'] ?? 'Nama lengkap wajib diisi minimal 3 karakter.') ?></div>
    </div>

    <div class="col-md-5">
      <label for="nisn" class="form-label">NISN (10 Digit) <span class="text-danger">*</span></label>
      <input
        type="text"
        id="nisn"
        name="nisn"
        class="form-control font-mono-code <?= isset($errors['nisn']) ? 'is-invalid' : '' ?>"
        value="<?= e((string) $old['nisn']) ?>"
        placeholder="Contoh: 0091234567"
        pattern="\d{10}"
        maxlength="10"
        required
      >
      <div class="invalid-feedback"><?= e($errors['nisn'] ?? 'NISN harus tepat 10 digit angka.') ?></div>
    </div>

    <div class="col-md-4">
      <label for="jenis_kelamin" class="form-label">Jenis Kelamin <span class="text-danger">*</span></label>
      <select
        id="jenis_kelamin"
        name="jenis_kelamin"
        class="form-select <?= isset($errors['jenis_kelamin']) ? 'is-invalid' : '' ?>"
        required
      >
        <option value="">-- Pilih Jenis Kelamin --</option>
        <option value="Laki-laki" <?= $old['jenis_kelamin'] === 'Laki-laki' ? 'selected' : '' ?>>Laki-laki</option>
        <option value="Perempuan" <?= $old['jenis_kelamin'] === 'Perempuan' ? 'selected' : '' ?>>Perempuan</option>
      </select>
      <div class="invalid-feedback"><?= e($errors['jenis_kelamin'] ?? 'Pilih jenis kelamin.') ?></div>
    </div>

    <div class="col-md-4">
      <label for="tempat_lahir" class="form-label">Tempat Lahir <span class="text-danger">*</span></label>
      <input
        type="text"
        id="tempat_lahir"
        name="tempat_lahir"
        class="form-control <?= isset($errors['tempat_lahir']) ? 'is-invalid' : '' ?>"
        value="<?= e((string) $old['tempat_lahir']) ?>"
        placeholder="Kota/Kabupaten"
        maxlength="60"
        required
      >
      <div class="invalid-feedback"><?= e($errors['tempat_lahir'] ?? 'Tempat lahir wajib diisi.') ?></div>
    </div>

    <div class="col-md-4">
      <label for="tanggal_lahir" class="form-label">Tanggal Lahir <span class="text-danger">*</span></label>
      <input
        type="date"
        id="tanggal_lahir"
        name="tanggal_lahir"
        class="form-control <?= isset($errors['tanggal_lahir']) ? 'is-invalid' : '' ?>"
        value="<?= e((string) $old['tanggal_lahir']) ?>"
        max="<?= date('Y-m-d') ?>"
        required
      >
      <div class="invalid-feedback"><?= e($errors['tanggal_lahir'] ?? 'Tanggal lahir wajib diisi.') ?></div>
    </div>

    <div class="col-md-4">
      <label for="agama" class="form-label">Agama <span class="text-danger">*</span></label>
      <select
        id="agama"
        name="agama"
        class="form-select <?= isset($errors['agama']) ? 'is-invalid' : '' ?>"
        required
      >
        <option value="">-- Pilih Agama --</option>
        <?php foreach (getAgamaOptions() as $agamaOpt): ?>
          <option value="<?= e($agamaOpt) ?>" <?= $old['agama'] === $agamaOpt ? 'selected' : '' ?>>
            <?= e($agamaOpt) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <div class="invalid-feedback"><?= e($errors['agama'] ?? 'Pilih agama.') ?></div>
    </div>

    <div class="col-md-4">
      <label for="no_hp" class="form-label">No. HP / WhatsApp <span class="text-danger">*</span></label>
      <input
        type="tel"
        id="no_hp"
        name="no_hp"
        class="form-control font-mono-code <?= isset($errors['no_hp']) ? 'is-invalid' : '' ?>"
        value="<?= e((string) $old['no_hp']) ?>"
        placeholder="081234567890"
        pattern="(\+62|62|0)8[0-9]{7,13}"
        required
      >
      <div class="invalid-feedback"><?= e($errors['no_hp'] ?? 'Masukkan nomor HP Indonesia yang valid.') ?></div>
    </div>

    <div class="col-md-4">
      <label for="email" class="form-label">Alamat Email <span class="text-danger">*</span></label>
      <input
        type="email"
        id="email"
        name="email"
        class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
        value="<?= e((string) $old['email']) ?>"
        placeholder="nama@email.com"
        maxlength="120"
        required
      >
      <div class="invalid-feedback"><?= e($errors['email'] ?? 'Masukkan alamat email yang valid.') ?></div>
    </div>

    <div class="col-12">
      <label for="alamat" class="form-label">Alamat Lengkap <span class="text-danger">*</span></label>
      <textarea
        id="alamat"
        name="alamat"
        rows="2"
        class="form-control <?= isset($errors['alamat']) ? 'is-invalid' : '' ?>"
        placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, kecamatan, kota"
        minlength="10"
        required
      ><?= e((string) $old['alamat']) ?></textarea>
      <div class="invalid-feedback"><?= e($errors['alamat'] ?? 'Alamat lengkap wajib diisi minimal 10 karakter.') ?></div>
    </div>
  </div>

  <div class="section-divider">2. Data Akademik &amp; Pilihan Jurusan</div>
  <div class="row g-3 mb-4">
    <div class="col-md-5">
      <label for="sekolah_asal" class="form-label">Sekolah Asal (SMP / MTs) <span class="text-danger">*</span></label>
      <input
        type="text"
        id="sekolah_asal"
        name="sekolah_asal"
        class="form-control <?= isset($errors['sekolah_asal']) ? 'is-invalid' : '' ?>"
        value="<?= e((string) $old['sekolah_asal']) ?>"
        placeholder="Contoh: SMP Negeri 19 Surabaya"
        minlength="3"
        maxlength="120"
        required
      >
      <div class="invalid-feedback"><?= e($errors['sekolah_asal'] ?? 'Sekolah asal wajib diisi.') ?></div>
    </div>

    <div class="col-md-3">
      <label for="nilai_rata_rata" class="form-label">Nilai Rata-rata Rapor <span class="text-danger">*</span></label>
      <input
        type="number"
        id="nilai_rata_rata"
        name="nilai_rata_rata"
        class="form-control font-mono-code <?= isset($errors['nilai_rata_rata']) ? 'is-invalid' : '' ?>"
        value="<?= e((string) $old['nilai_rata_rata']) ?>"
        placeholder="0.00 - 100.00"
        min="0"
        max="100"
        step="0.01"
        required
      >
      <div class="invalid-feedback"><?= e($errors['nilai_rata_rata'] ?? 'Masukkan nilai antara 0.00 hingga 100.00.') ?></div>
    </div>

    <div class="col-md-4">
      <label for="jurusan_id" class="form-label">Kompetensi Keahlian Pilihan <span class="text-danger">*</span></label>
      <select
        id="jurusan_id"
        name="jurusan_id"
        class="form-select <?= isset($errors['jurusan_id']) ? 'is-invalid' : '' ?>"
        required
      >
        <option value="">-- Pilih Jurusan --</option>
        <?php foreach ($jurusanList as $j): ?>
          <option value="<?= (int) $j['id'] ?>" <?= (int) $old['jurusan_id'] === (int) $j['id'] ? 'selected' : '' ?>>
            [<?= e((string) $j['kode_jurusan']) ?>] <?= e((string) $j['nama_jurusan']) ?> (Kuota <?= (int) $j['kuota'] ?>)
          </option>
        <?php endforeach; ?>
      </select>
      <div class="invalid-feedback"><?= e($errors['jurusan_id'] ?? 'Silakan pilih jurusan tujuan.') ?></div>
    </div>
  </div>

  <div class="section-divider">3. Unggah Pas Foto Resmi 3&times;4</div>
  <div class="pas-foto-upload-panel mb-4">
    <div class="d-flex flex-column flex-sm-row align-items-sm-start gap-4">
      <div id="pasFotoPreviewBox" class="pas-foto-preview-box" data-initial-src="">
        <img id="pasFotoPreviewImg" src="" alt="Preview pas foto 3x4" class="d-none">
        <div id="pasFotoPlaceholder" class="pas-foto-placeholder">
          <span class="pas-foto-placeholder-ratio">3 &times; 4</span>
          <div class="small fw-semibold text-dark">Preview Foto</div>
          <div class="small">JPG / PNG</div>
        </div>
      </div>

      <div class="flex-grow-1">
        <label for="pas_foto" class="form-label">Berkas Pas Foto (Opsional saat daftar, disarankan 3&times;4)</label>
        <input
          type="file"
          id="pas_foto"
          name="pas_foto"
          class="form-control <?= isset($errors['pas_foto']) ? 'is-invalid' : '' ?>"
          accept="image/jpeg,image/png"
        >
        <?php if (isset($errors['pas_foto'])): ?>
          <div class="invalid-feedback d-block"><?= e($errors['pas_foto']) ?></div>
        <?php endif; ?>
        <div id="pasFotoClientError" class="invalid-feedback d-none"></div>

        <div id="pasFotoMeta" class="small font-mono-code text-muted mt-2">
          Belum ada berkas dipilih.
        </div>
        <ul class="small text-muted mt-2 mb-0 ps-3">
          <li>Format yang diterima: <strong>JPG/JPEG</strong> atau <strong>PNG</strong> (diverifikasi ulang di server).</li>
          <li>Ukuran berkas maksimal <strong>2 MB</strong> dengan rasio potret 3&times;4.</li>
          <li>Gunakan latar belakang polos (merah atau biru) dan pakaian seragam rapi.</li>
        </ul>
      </div>
    </div>
  </div>

  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top">
    <a href="<?= e($cancelUrl) ?>" class="btn btn-outline-secondary">Batal &amp; Kembali</a>
    <button type="submit" class="btn btn-forest px-4 fw-semibold" <?= $existingStudentReg !== null ? 'disabled' : '' ?>>
      Simpan Pendaftaran
    </button>
  </div>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
