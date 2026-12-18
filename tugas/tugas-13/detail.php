<?php
/**
 * Detail Data Calon Siswa & Pas Foto 3x4 (RBAC: Admin, Pegawai, Pengurus, Siswa [own only])
 * SMK Cendekia Teknologi Surabaya
 *
 * Penulis : Radhit Akriandra (5025251084)
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth_guard.php';

requireRole(['admin', 'pegawai', 'pengurus', 'siswa']);

$authUser = currentUser();
$isSiswa = ($authUser['role'] === 'siswa');
$canEdit = hasRole(['admin', 'pegawai']);
$canDelete = hasRole(['admin']);

$pageTitle = 'Detail Pendaftar';
$activeNav = $isSiswa ? 'dashboard' : 'pendaftar';
$backUrl = $isSiswa ? 'dashboard_siswa.php' : 'pendaftar.php';
$backLabel = $isSiswa ? 'Kembali ke Dashboard Siswa' : 'Kembali ke Daftar';

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    setFlash('danger', 'Parameter ID pendaftar tidak valid.');
    redirect($backUrl);
}

$record = null;
$dbError = null;

try {
    $db = getDB();
    $stmt = $db->prepare('
        SELECT
            c.*,
            j.kode_jurusan,
            j.nama_jurusan,
            j.kuota
        FROM calon_siswa c
        INNER JOIN jurusan j ON j.id = c.jurusan_id
        WHERE c.id = :id
        LIMIT 1
    ');
    $stmt->execute([':id' => $id]);
    $record = $stmt->fetch();

    if (!$record) {
        setFlash('danger', 'Data calon siswa tidak ditemukan.');
        redirect($backUrl);
    }

    // Proteksi kepemilikan: role siswa hanya boleh mengakses data miliknya sendiri
    if ($isSiswa && (int) ($record['user_id'] ?? 0) !== (int) $authUser['id']) {
        renderForbiddenPage('', 'Anda hanya diperbolehkan melihat detail pendaftaran milik akun Anda sendiri.');
    }
} catch (PDOException $e) {
    $dbError = 'Gagal memuat detail pendaftar: ' . $e->getMessage();
}

$fotoUrl = $record ? getPasFotoUrl($record['pas_foto'] ?? null) : null;

require __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <div>
    <h1 class="h3 mb-1">Detail Data Calon Siswa</h1>
    <?php if ($record): ?>
      <p class="text-muted mb-0">
        No. Registrasi:
        <span class="font-mono-code fw-semibold text-dark"><?= e((string) $record['no_registrasi']) ?></span>
        &middot; <?= renderStatusBadge((string) $record['status_verifikasi']) ?>
      </p>
    <?php endif; ?>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a href="<?= e($backUrl) ?>" class="btn btn-outline-secondary btn-sm">&larr; <?= e($backLabel) ?></a>
    <?php if ($record): ?>
      <a href="bukti_pendaftaran.php?id=<?= (int) $record['id'] ?>&amp;mode=preview" target="_blank" rel="noopener" class="btn btn-outline-forest btn-sm fw-semibold">Cetak Bukti PDF</a>
      <a href="bukti_pendaftaran.php?id=<?= (int) $record['id'] ?>&amp;mode=download" class="btn btn-gold btn-sm fw-semibold">Unduh Bukti PDF</a>
    <?php endif; ?>
    <?php if ($record && $canEdit): ?>
      <a href="edit.php?id=<?= (int) $record['id'] ?>" class="btn btn-forest btn-sm fw-semibold">Edit &amp; Verifikasi</a>
    <?php endif; ?>
  </div>
</div>

<?php if ($dbError !== null): ?>
  <div class="alert alert-danger border-0 shadow-sm mb-4" role="alert">
    <?= e($dbError) ?>
  </div>
<?php elseif ($record): ?>
  <div class="row g-4">
    <!-- Kolom Kiri: Pas Foto 3x4 & Ringkasan Verifikasi -->
    <div class="col-lg-4">
      <div class="card-cendekia p-4 text-center mb-4">
        <div class="pas-foto-detail-frame mb-3">
          <?php if ($fotoUrl !== null): ?>
            <img
              src="<?= e($fotoUrl) ?>"
              alt="Pas foto 3x4 <?= e((string) $record['nama_lengkap']) ?>"
            >
          <?php else: ?>
            <div class="pas-foto-detail-fallback">
              <div class="pas-foto-detail-initials"><?= e(getInitials((string) $record['nama_lengkap'])) ?></div>
              <div class="small fw-semibold">Belum Ada Foto</div>
              <div class="small text-muted">Pas Foto 3&times;4</div>
            </div>
          <?php endif; ?>
        </div>

        <h2 class="h5 mb-1"><?= e((string) $record['nama_lengkap']) ?></h2>
        <div class="font-mono-code small text-muted mb-2">NISN: <?= e((string) $record['nisn']) ?></div>
        <div class="mb-3"><?= renderStatusBadge((string) $record['status_verifikasi']) ?></div>

        <?php if ($fotoUrl !== null): ?>
          <div class="small text-muted font-mono-code text-truncate" title="<?= e((string) $record['pas_foto']) ?>">
            Berkas: <?= e((string) $record['pas_foto']) ?>
          </div>
        <?php elseif ($canEdit): ?>
          <div class="small text-muted">
            Unggah pas foto melalui halaman <a href="edit.php?id=<?= (int) $record['id'] ?>" class="link-dark fw-semibold">Edit Data</a>.
          </div>
        <?php else: ?>
          <div class="small text-muted">Pas foto 3&times;4 belum diunggah.</div>
        <?php endif; ?>
      </div>

      <div class="verifikasi-panel">
        <div class="section-divider border-warning-subtle">Status &amp; Catatan Verifikasi</div>
        <div class="mb-2">
          <div class="small text-muted mb-1">Keputusan Panitia</div>
          <div><?= renderStatusBadge((string) $record['status_verifikasi']) ?></div>
        </div>
        <div class="mb-3">
          <div class="small text-muted mb-1">Catatan Verifikator</div>
          <div class="small text-dark">
            <?= !empty($record['catatan_verifikasi'])
                ? nl2br(e((string) $record['catatan_verifikasi']))
                : '<span class="text-muted fst-italic">Belum ada catatan dari panitia verifikasi.</span>' ?>
          </div>
        </div>
        <div class="small text-muted pt-2 border-top border-warning-subtle">
          <div>Terdaftar: <span class="font-mono-code"><?= e((string) $record['created_at']) ?></span></div>
          <div>Diperbarui: <span class="font-mono-code"><?= e((string) $record['updated_at']) ?></span></div>
        </div>
      </div>
    </div>

    <!-- Kolom Kanan: Biodata Lengkap & Data Akademik -->
    <div class="col-lg-8">
      <div class="card-cendekia p-4 mb-4">
        <div class="section-divider">1. Biodata Calon Siswa</div>
        <dl class="row detail-list">
          <div class="col-sm-6">
            <dt>Nama Lengkap</dt>
            <dd class="fw-semibold"><?= e((string) $record['nama_lengkap']) ?></dd>
          </div>
          <div class="col-sm-6">
            <dt>NISN</dt>
            <dd class="font-mono-code"><?= e((string) $record['nisn']) ?></dd>
          </div>
          <div class="col-sm-6">
            <dt>Jenis Kelamin</dt>
            <dd><?= e((string) $record['jenis_kelamin']) ?></dd>
          </div>
          <div class="col-sm-6">
            <dt>Agama</dt>
            <dd><?= e((string) $record['agama']) ?></dd>
          </div>
          <div class="col-sm-6">
            <dt>Tempat, Tanggal Lahir</dt>
            <dd><?= e((string) $record['tempat_lahir']) ?>, <?= e(formatTanggalIndo((string) $record['tanggal_lahir'])) ?></dd>
          </div>
          <div class="col-sm-6">
            <dt>No. HP / WhatsApp</dt>
            <dd class="font-mono-code"><?= e((string) $record['no_hp']) ?></dd>
          </div>
          <div class="col-sm-6">
            <dt>Alamat Email</dt>
            <dd><?= e((string) $record['email']) ?></dd>
          </div>
          <div class="col-12">
            <dt>Alamat Lengkap</dt>
            <dd class="mb-0"><?= nl2br(e((string) $record['alamat'])) ?></dd>
          </div>
        </dl>
      </div>

      <div class="card-cendekia p-4">
        <div class="section-divider">2. Data Akademik &amp; Kompetensi Keahlian</div>
        <dl class="row detail-list">
          <div class="col-sm-6">
            <dt>Sekolah Asal (SMP / MTs)</dt>
            <dd class="fw-semibold"><?= e((string) $record['sekolah_asal']) ?></dd>
          </div>
          <div class="col-sm-6">
            <dt>Nilai Rata-rata Rapor</dt>
            <dd class="font-mono-code fw-bold fs-5 text-dark"><?= number_format((float) $record['nilai_rata_rata'], 2) ?></dd>
          </div>
          <div class="col-12">
            <dt>Kompetensi Keahlian Pilihan</dt>
            <dd class="mb-0">
              <span class="jurusan-kode font-mono-code me-2"><?= e((string) $record['kode_jurusan']) ?></span>
              <span class="fw-semibold"><?= e((string) $record['nama_jurusan']) ?></span>
              <span class="text-muted small ms-1">(Kuota <?= (int) $record['kuota'] ?> kursi)</span>
            </dd>
          </div>
        </dl>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4 pt-3 border-top">
          <a href="<?= e($backUrl) ?>" class="btn btn-outline-secondary"><?= e($backLabel) ?></a>
          <div class="d-flex gap-2">
            <?php if ($canEdit): ?>
              <a href="edit.php?id=<?= (int) $record['id'] ?>" class="btn btn-forest fw-semibold">Edit Data &amp; Foto</a>
            <?php endif; ?>
            <?php if ($canDelete): ?>
              <button
                type="button"
                class="btn btn-outline-danger"
                data-bs-toggle="modal"
                data-bs-target="#deleteDetailModal"
              >
                Hapus
              </button>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <?php if ($canDelete): ?>
    <!-- Modal Konfirmasi Hapus dari Halaman Detail (Khusus Admin) -->
    <div class="modal fade" id="deleteDetailModal" tabindex="-1" aria-labelledby="deleteDetailModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
          <div class="modal-header bg-danger text-white">
            <h2 class="modal-title fs-5 text-white" id="deleteDetailModalLabel">Konfirmasi Hapus Data Pendaftar</h2>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <p class="mb-2">Apakah Anda yakin ingin menghapus data pendaftar ini beserta berkas pas fotonya?</p>
            <div class="p-3 rounded bg-light border">
              <div class="fw-semibold"><?= e((string) $record['nama_lengkap']) ?></div>
              <div class="small text-muted font-mono-code"><?= e((string) $record['no_registrasi']) ?></div>
            </div>
            <p class="small text-danger mt-2 mb-0">Tindakan ini bersifat permanen dan tidak dapat dibatalkan.</p>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
            <form method="post" action="hapus.php" class="d-inline">
              <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
              <input type="hidden" name="id" value="<?= (int) $record['id'] ?>">
              <button type="submit" class="btn btn-danger fw-semibold">Ya, Hapus Permanen</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
