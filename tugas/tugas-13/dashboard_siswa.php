<?php
/**
 * Dashboard Calon Siswa — Status Pendaftaran Pribadi (Self-Service)
 * SMK Cendekia Teknologi Surabaya
 *
 * Penulis : Radhit Akriandra (5025251084)
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth_guard.php';

requireRole(['siswa']);

$pageTitle = 'Dashboard Siswa';
$activeNav = 'dashboard';
$user = currentUser();

$dbError = null;
$registration = null;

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
        WHERE c.user_id = :uid
        ORDER BY c.created_at DESC, c.id DESC
        LIMIT 1
    ');
    $stmt->execute([':uid' => $user['id']]);
    $registration = $stmt->fetch() ?: null;
} catch (PDOException $e) {
    $dbError = 'Gagal memuat status pendaftaran Anda: ' . $e->getMessage();
}

$fotoUrl = $registration ? getPasFotoUrl($registration['pas_foto'] ?? null) : null;

require __DIR__ . '/includes/header.php';
?>

<section class="hero-cendekia mb-4">
  <div class="row align-items-center gy-3">
    <div class="col-lg-8">
      <span class="hero-eyebrow">Portal Calon Peserta Didik</span>
      <h1 class="mb-2">Halo, <?= e($user['nama_lengkap']) ?></h1>
      <p class="hero-lead mb-0">
        Pantau status pendaftaran PPDB, nomor registrasi, pilihan kompetensi keahlian, serta catatan hasil verifikasi panitia secara langsung.
      </p>
    </div>
    <div class="col-lg-4 d-flex flex-wrap gap-2 justify-content-lg-end">
      <?php if ($registration): ?>
        <a href="bukti_pendaftaran.php?id=<?= (int) $registration['id'] ?>&amp;mode=preview" target="_blank" rel="noopener" class="btn btn-gold px-3 py-2 fw-semibold">
          Cetak Bukti PDF
        </a>
        <a href="bukti_pendaftaran.php?id=<?= (int) $registration['id'] ?>&amp;mode=download" class="btn btn-outline-light px-3 py-2 fw-semibold">
          Unduh PDF
        </a>
        <a href="detail.php?id=<?= (int) $registration['id'] ?>" class="btn btn-outline-light px-3 py-2">
          Detail Lengkap
        </a>
      <?php else: ?>
        <a href="daftar.php" class="btn btn-gold px-4 py-2 fw-semibold">
          Isi Formulir Pendaftaran
        </a>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php if ($dbError !== null): ?>
  <div class="alert alert-danger border-0 shadow-sm mb-4" role="alert"><?= e($dbError) ?></div>
<?php elseif ($registration === null): ?>
  <div class="card-cendekia p-5 text-center">
    <h2 class="h4 mb-2">Anda Belum Mengisi Formulir Pendaftaran PPDB</h2>
    <p class="text-muted mx-auto mb-4" style="max-width: 54ch;">
      Akun siswa Anda (<strong><?= e($user['username']) ?></strong>) belum terhubung dengan data pendaftaran calon siswa.
      Silakan lengkapi biodata, nilai rapor, pilihan jurusan, dan pas foto 3&times;4 melalui formulir pendaftaran.
    </p>
    <a href="daftar.php" class="btn btn-forest px-4 py-2 fw-semibold">Mulai Pendaftaran Sekarang</a>
  </div>
<?php else: ?>
  <div class="row g-4">
    <div class="col-lg-4">
      <div class="card-cendekia p-4 text-center h-100">
        <div class="pas-foto-detail-frame mb-3">
          <?php if ($fotoUrl !== null): ?>
            <img src="<?= e($fotoUrl) ?>" alt="Pas foto <?= e((string) $registration['nama_lengkap']) ?>">
          <?php else: ?>
            <div class="pas-foto-detail-fallback">
              <div class="pas-foto-detail-initials"><?= e(getInitials((string) $registration['nama_lengkap'])) ?></div>
              <div class="small fw-semibold">Belum Ada Pas Foto</div>
              <div class="small text-muted">3&times;4</div>
            </div>
          <?php endif; ?>
        </div>
        <h2 class="h5 mb-1"><?= e((string) $registration['nama_lengkap']) ?></h2>
        <div class="font-mono-code small text-muted mb-2"><?= e((string) $registration['no_registrasi']) ?></div>
        <div><?= renderStatusBadge((string) $registration['status_verifikasi']) ?></div>
      </div>
    </div>

    <div class="col-lg-8">
      <div class="card-cendekia p-4 mb-4">
        <div class="section-divider">Kartu Status Pendaftaran PPDB</div>
        <dl class="row detail-list">
          <div class="col-sm-6">
            <dt>Nomor Registrasi</dt>
            <dd class="font-mono-code fw-bold text-dark"><?= e((string) $registration['no_registrasi']) ?></dd>
          </div>
          <div class="col-sm-6">
            <dt>NISN</dt>
            <dd class="font-mono-code"><?= e((string) $registration['nisn']) ?></dd>
          </div>
          <div class="col-sm-6">
            <dt>Sekolah Asal</dt>
            <dd><?= e((string) $registration['sekolah_asal']) ?></dd>
          </div>
          <div class="col-sm-6">
            <dt>Nilai Rata-rata Rapor</dt>
            <dd class="font-mono-code fw-bold"><?= number_format((float) $registration['nilai_rata_rata'], 2) ?></dd>
          </div>
          <div class="col-12">
            <dt>Kompetensi Keahlian Pilihan</dt>
            <dd class="mb-0">
              <span class="jurusan-kode font-mono-code me-2"><?= e((string) $registration['kode_jurusan']) ?></span>
              <span class="fw-semibold"><?= e((string) $registration['nama_jurusan']) ?></span>
            </dd>
          </div>
        </dl>
      </div>

      <div class="verifikasi-panel">
        <div class="section-divider border-warning-subtle">Hasil &amp; Catatan Verifikasi Panitia</div>
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
          <span class="small text-muted">Status Terkini:</span>
          <?= renderStatusBadge((string) $registration['status_verifikasi']) ?>
        </div>
        <p class="small text-dark mb-3">
          <?= !empty($registration['catatan_verifikasi'])
              ? nl2br(e((string) $registration['catatan_verifikasi']))
              : '<span class="text-muted fst-italic">Berkas Anda sedang dalam antrean pengecekan panitia PPDB.</span>' ?>
        </p>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top border-warning-subtle">
          <small class="text-muted">
            Diperbarui: <span class="font-mono-code"><?= e((string) $registration['updated_at']) ?></span>
          </small>
          <a href="detail.php?id=<?= (int) $registration['id'] ?>" class="btn btn-sm btn-forest fw-semibold">
            Lihat Rincian Biodata &rarr;
          </a>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
