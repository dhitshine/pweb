<?php
/**
 * Edit Data Calon Siswa, Kelola Pas Foto 3x4, & Pembaruan Status Verifikasi (RBAC: Admin, Pegawai)
 * SMK Cendekia Teknologi Surabaya
 *
 * Penulis : Radhit Akriandra (5025251084)
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth_guard.php';

requireRole(['admin', 'pegawai']);

$pageTitle = 'Edit & Verifikasi Pendaftar';
$activeNav = 'pendaftar';
$extraScripts = ['assets/js/photo-preview.js'];

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id <= 0) {
    setFlash('danger', 'Parameter ID pendaftar tidak valid.');
    redirect('pendaftar.php');
}

$errors = [];
$formError = null;
$jurusanList = [];
$record = null;
$newlyUploadedFoto = null;

try {
    $db = getDB();
    $jurusanList = getAllJurusan($db);

    $stmt = $db->prepare('SELECT * FROM calon_siswa WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $record = $stmt->fetch();

    if (!$record) {
        setFlash('danger', 'Data calon siswa tidak ditemukan.');
        redirect('pendaftar.php');
    }

    $currentFoto = !empty($record['pas_foto']) ? (string) $record['pas_foto'] : null;

    $old = [
        'nama_lengkap'       => (string) $record['nama_lengkap'],
        'nisn'               => (string) $record['nisn'],
        'jenis_kelamin'      => (string) $record['jenis_kelamin'],
        'tempat_lahir'       => (string) $record['tempat_lahir'],
        'tanggal_lahir'      => (string) $record['tanggal_lahir'],
        'agama'              => (string) $record['agama'],
        'alamat'             => (string) $record['alamat'],
        'no_hp'              => (string) $record['no_hp'],
        'email'              => (string) $record['email'],
        'sekolah_asal'       => (string) $record['sekolah_asal'],
        'nilai_rata_rata'    => (string) $record['nilai_rata_rata'],
        'jurusan_id'         => (int) $record['jurusan_id'],
        'status_verifikasi'  => (string) $record['status_verifikasi'],
        'catatan_verifikasi' => (string) ($record['catatan_verifikasi'] ?? ''),
        'hapus_foto'         => false,
    ];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            $formError = 'Token keamanan tidak valid. Silakan muat ulang halaman dan coba lagi.';
        } else {
            $result = validateCalonSiswaInput($_POST, $db, $id, true);
            $old = array_merge($old, $result['data']);
            $old['hapus_foto'] = isset($_POST['hapus_foto']) && $_POST['hapus_foto'] === '1';
            $errors = $result['errors'];

            $finalFoto = $currentFoto;
            $hasNewUpload = isset($_FILES['pas_foto'])
                && is_array($_FILES['pas_foto'])
                && (int) ($_FILES['pas_foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

            if (empty($errors) && $hasNewUpload) {
                $uploadResult = uploadPasFoto($_FILES['pas_foto'], $currentFoto);
                if ($uploadResult['error'] !== null) {
                    $errors['pas_foto'] = $uploadResult['error'];
                } else {
                    $finalFoto = $uploadResult['filename'];
                    $newlyUploadedFoto = $uploadResult['filename'];
                }
            }

            if (empty($errors)) {
                if (!$hasNewUpload && $old['hapus_foto'] && $currentFoto !== null) {
                    deletePasFoto($currentFoto);
                    $finalFoto = null;
                }

                $updateStmt = $db->prepare('
                    UPDATE calon_siswa
                    SET
                        nama_lengkap       = :nama_lengkap,
                        nisn               = :nisn,
                        jenis_kelamin      = :jenis_kelamin,
                        tempat_lahir       = :tempat_lahir,
                        tanggal_lahir      = :tanggal_lahir,
                        agama              = :agama,
                        alamat             = :alamat,
                        no_hp              = :no_hp,
                        email              = :email,
                        sekolah_asal       = :sekolah_asal,
                        nilai_rata_rata    = :nilai_rata_rata,
                        pas_foto           = :pas_foto,
                        jurusan_id         = :jurusan_id,
                        status_verifikasi  = :status_verifikasi,
                        catatan_verifikasi = :catatan_verifikasi
                    WHERE id = :id
                ');

                $updateStmt->execute([
                    ':nama_lengkap'       => $old['nama_lengkap'],
                    ':nisn'               => $old['nisn'],
                    ':jenis_kelamin'      => $old['jenis_kelamin'],
                    ':tempat_lahir'       => $old['tempat_lahir'],
                    ':tanggal_lahir'      => $old['tanggal_lahir'],
                    ':agama'              => $old['agama'],
                    ':alamat'             => $old['alamat'],
                    ':no_hp'              => $old['no_hp'],
                    ':email'              => $old['email'],
                    ':sekolah_asal'       => $old['sekolah_asal'],
                    ':nilai_rata_rata'    => $old['nilai_rata_rata'],
                    ':pas_foto'           => $finalFoto,
                    ':jurusan_id'         => $old['jurusan_id'],
                    ':status_verifikasi'  => $old['status_verifikasi'],
                    ':catatan_verifikasi' => $old['catatan_verifikasi'] !== '' ? $old['catatan_verifikasi'] : null,
                    ':id'                 => $id,
                ]);

                setFlash(
                    'success',
                    'Data pendaftar ' . $record['no_registrasi'] . ' (' . $old['nama_lengkap'] . ') berhasil diperbarui.'
                );
                redirect('detail.php?id=' . $id);
            }
        }
    }
} catch (PDOException $e) {
    if ($newlyUploadedFoto !== null) {
        deletePasFoto($newlyUploadedFoto);
    }
    $formError = 'Kesalahan basis data: ' . $e->getMessage();
}

$currentFotoUrl = $record ? getPasFotoUrl($record['pas_foto'] ?? null) : null;

require __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <div>
    <h1 class="h3 mb-1">Edit Data &amp; Verifikasi Pendaftar</h1>
    <p class="text-muted mb-0">
      Nomor Registrasi:
      <span class="font-mono-code fw-semibold text-dark"><?= e((string) ($record['no_registrasi'] ?? '-')) ?></span>
      &middot; Status saat ini: <?= renderStatusBadge((string) ($record['status_verifikasi'] ?? 'Menunggu')) ?>
    </p>
  </div>
  <div class="d-flex gap-2">
    <a href="detail.php?id=<?= $id ?>" class="btn btn-outline-forest btn-sm">Lihat Detail</a>
    <a href="pendaftar.php" class="btn btn-outline-secondary btn-sm">&larr; Kembali ke Daftar</a>
  </div>
</div>

<?php if ($formError !== null): ?>
  <div class="alert alert-danger border-0 shadow-sm mb-4" role="alert">
    <?= e($formError) ?>
  </div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
  <div class="alert alert-warning border-0 shadow-sm mb-4" role="alert">
    <strong>Validasi gagal:</strong> harap perbaiki <?= count($errors) ?> kolom bertanda merah di bawah ini.
  </div>
<?php endif; ?>

<form method="post" action="edit.php?id=<?= $id ?>" enctype="multipart/form-data" class="card-cendekia p-4 needs-validation" novalidate>
  <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
  <input type="hidden" name="id" value="<?= $id ?>">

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
        minlength="3"
        maxlength="120"
        required
      >
      <div class="invalid-feedback"><?= e($errors['nama_lengkap'] ?? 'Nama lengkap wajib diisi.') ?></div>
    </div>

    <div class="col-md-5">
      <label for="nisn" class="form-label">NISN (10 Digit) <span class="text-danger">*</span></label>
      <input
        type="text"
        id="nisn"
        name="nisn"
        class="form-control font-mono-code <?= isset($errors['nisn']) ? 'is-invalid' : '' ?>"
        value="<?= e((string) $old['nisn']) ?>"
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
        pattern="(\+62|62|0)8[0-9]{7,13}"
        required
      >
      <div class="invalid-feedback"><?= e($errors['no_hp'] ?? 'Format nomor HP tidak valid.') ?></div>
    </div>

    <div class="col-md-4">
      <label for="email" class="form-label">Alamat Email <span class="text-danger">*</span></label>
      <input
        type="email"
        id="email"
        name="email"
        class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
        value="<?= e((string) $old['email']) ?>"
        maxlength="120"
        required
      >
      <div class="invalid-feedback"><?= e($errors['email'] ?? 'Email tidak valid.') ?></div>
    </div>

    <div class="col-12">
      <label for="alamat" class="form-label">Alamat Lengkap <span class="text-danger">*</span></label>
      <textarea
        id="alamat"
        name="alamat"
        rows="2"
        class="form-control <?= isset($errors['alamat']) ? 'is-invalid' : '' ?>"
        minlength="10"
        required
      ><?= e((string) $old['alamat']) ?></textarea>
      <div class="invalid-feedback"><?= e($errors['alamat'] ?? 'Alamat wajib diisi minimal 10 karakter.') ?></div>
    </div>
  </div>

  <div class="section-divider">2. Data Akademik &amp; Pilihan Jurusan</div>
  <div class="row g-3 mb-4">
    <div class="col-md-5">
      <label for="sekolah_asal" class="form-label">Sekolah Asal <span class="text-danger">*</span></label>
      <input
        type="text"
        id="sekolah_asal"
        name="sekolah_asal"
        class="form-control <?= isset($errors['sekolah_asal']) ? 'is-invalid' : '' ?>"
        value="<?= e((string) $old['sekolah_asal']) ?>"
        minlength="3"
        maxlength="120"
        required
      >
      <div class="invalid-feedback"><?= e($errors['sekolah_asal'] ?? 'Sekolah asal wajib diisi.') ?></div>
    </div>

    <div class="col-md-3">
      <label for="nilai_rata_rata" class="form-label">Nilai Rata-rata <span class="text-danger">*</span></label>
      <input
        type="number"
        id="nilai_rata_rata"
        name="nilai_rata_rata"
        class="form-control font-mono-code <?= isset($errors['nilai_rata_rata']) ? 'is-invalid' : '' ?>"
        value="<?= e((string) $old['nilai_rata_rata']) ?>"
        min="0"
        max="100"
        step="0.01"
        required
      >
      <div class="invalid-feedback"><?= e($errors['nilai_rata_rata'] ?? 'Nilai harus antara 0.00 - 100.00.') ?></div>
    </div>

    <div class="col-md-4">
      <label for="jurusan_id" class="form-label">Kompetensi Keahlian <span class="text-danger">*</span></label>
      <select
        id="jurusan_id"
        name="jurusan_id"
        class="form-select <?= isset($errors['jurusan_id']) ? 'is-invalid' : '' ?>"
        required
      >
        <?php foreach ($jurusanList as $j): ?>
          <option value="<?= (int) $j['id'] ?>" <?= (int) $old['jurusan_id'] === (int) $j['id'] ? 'selected' : '' ?>>
            [<?= e((string) $j['kode_jurusan']) ?>] <?= e((string) $j['nama_jurusan']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <div class="invalid-feedback"><?= e($errors['jurusan_id'] ?? 'Pilih jurusan.') ?></div>
    </div>
  </div>

  <div class="section-divider">3. Pas Foto Resmi 3&times;4</div>
  <div class="pas-foto-upload-panel mb-4">
    <div class="d-flex flex-column flex-sm-row align-items-sm-start gap-4">
      <div
        id="pasFotoPreviewBox"
        class="pas-foto-preview-box <?= $currentFotoUrl !== null ? 'has-photo' : '' ?> <?= ($old['hapus_foto'] && $currentFotoUrl !== null) ? 'is-dimmed' : '' ?>"
        data-initial-src="<?= e($currentFotoUrl ?? '') ?>"
      >
        <img
          id="pasFotoPreviewImg"
          src="<?= e($currentFotoUrl ?? '') ?>"
          alt="Pas foto 3x4 <?= e((string) $old['nama_lengkap']) ?>"
          class="<?= $currentFotoUrl !== null ? '' : 'd-none' ?>"
        >
        <div id="pasFotoPlaceholder" class="pas-foto-placeholder <?= $currentFotoUrl !== null ? 'd-none' : '' ?>">
          <span class="pas-foto-placeholder-ratio">3 &times; 4</span>
          <div class="small fw-semibold text-dark">Belum Ada Foto</div>
          <div class="small">JPG / PNG</div>
        </div>
      </div>

      <div class="flex-grow-1">
        <label for="pas_foto" class="form-label">
          <?= $currentFotoUrl !== null ? 'Ganti Pas Foto 3&times;4 (Opsional)' : 'Unggah Pas Foto 3&times;4 (Opsional)' ?>
        </label>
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
          <?= $currentFotoUrl !== null
              ? 'Foto tersimpan: ' . e((string) $record['pas_foto'])
              : 'Belum ada berkas pas foto tersimpan.' ?>
        </div>

        <p class="small text-muted mt-2 mb-2">
          Biarkan kosong untuk mempertahankan pas foto saat ini. Jika mengunggah berkas baru (JPG/PNG, maks. 2 MB), berkas foto lama akan otomatis dihapus dari server.
        </p>

        <?php if ($currentFotoUrl !== null): ?>
          <div class="form-check mt-2">
            <input
              class="form-check-input"
              type="checkbox"
              id="hapus_foto"
              name="hapus_foto"
              value="1"
              <?= $old['hapus_foto'] ? 'checked' : '' ?>
            >
            <label class="form-check-label small text-danger fw-medium" for="hapus_foto">
              Hapus pas foto saat ini tanpa mengganti
            </label>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="verifikasi-panel mb-4">
    <div class="section-divider border-warning-subtle">4. Panel Verifikasi Panitia PPDB</div>
    <div class="row g-3">
      <div class="col-md-4">
        <label for="status_verifikasi" class="form-label">Status Verifikasi <span class="text-danger">*</span></label>
        <select
          id="status_verifikasi"
          name="status_verifikasi"
          class="form-select <?= isset($errors['status_verifikasi']) ? 'is-invalid' : '' ?>"
          required
        >
          <?php foreach (getStatusOptions() as $st): ?>
            <option value="<?= e($st) ?>" <?= $old['status_verifikasi'] === $st ? 'selected' : '' ?>>
              <?= e($st) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <div class="invalid-feedback"><?= e($errors['status_verifikasi'] ?? 'Status verifikasi tidak valid.') ?></div>
      </div>

      <div class="col-md-8">
        <label for="catatan_verifikasi" class="form-label">Catatan Verifikator (Opsional)</label>
        <textarea
          id="catatan_verifikasi"
          name="catatan_verifikasi"
          rows="2"
          class="form-control"
          placeholder="Contoh: Berkas rapor dan pas foto 3x4 lengkap, memenuhi nilai ambang batas gelombang 1."
        ><?= e((string) $old['catatan_verifikasi']) ?></textarea>
      </div>
    </div>
  </div>

  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top">
    <small class="text-muted">
      Terdaftar: <span class="font-mono-code"><?= e((string) ($record['created_at'] ?? '-')) ?></span>
      &middot; Diperbarui: <span class="font-mono-code"><?= e((string) ($record['updated_at'] ?? '-')) ?></span>
    </small>
    <div class="d-flex gap-2">
      <a href="detail.php?id=<?= $id ?>" class="btn btn-outline-secondary">Batal</a>
      <button type="submit" class="btn btn-forest px-4 fw-semibold">Simpan Perubahan</button>
    </div>
  </div>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
