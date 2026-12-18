<?php
/**
 * Dashboard Pegawai / Staff — Antrean Verifikasi Operasional PPDB
 * SMK Cendekia Teknologi Surabaya
 *
 * Penulis : Radhit Akriandra (5025251084)
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth_guard.php';

requireRole(['pegawai', 'admin']);

$pageTitle = 'Dashboard Pegawai';
$activeNav = 'dashboard';
$user = currentUser();

$dbError = null;
$stats = ['total' => 0, 'menunggu' => 0, 'diterima' => 0, 'ditolak' => 0];
$pendingList = [];

try {
    $db = getDB();

    $statRow = $db->query("
        SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN status_verifikasi = 'Menunggu' THEN 1 ELSE 0 END) AS menunggu,
            SUM(CASE WHEN status_verifikasi = 'Diterima' THEN 1 ELSE 0 END) AS diterima,
            SUM(CASE WHEN status_verifikasi = 'Ditolak'  THEN 1 ELSE 0 END) AS ditolak
        FROM calon_siswa
    ")->fetch();

    if ($statRow) {
        $stats = [
            'total'    => (int) ($statRow['total'] ?? 0),
            'menunggu' => (int) ($statRow['menunggu'] ?? 0),
            'diterima' => (int) ($statRow['diterima'] ?? 0),
            'ditolak'  => (int) ($statRow['ditolak'] ?? 0),
        ];
    }

    $pendingList = $db->query("
        SELECT
            c.id, c.no_registrasi, c.nama_lengkap, c.nisn, c.sekolah_asal,
            c.nilai_rata_rata, c.pas_foto, c.catatan_verifikasi, c.created_at,
            j.kode_jurusan, j.nama_jurusan
        FROM calon_siswa c
        INNER JOIN jurusan j ON j.id = c.jurusan_id
        WHERE c.status_verifikasi = 'Menunggu'
        ORDER BY c.created_at ASC, c.id ASC
    ")->fetchAll();
} catch (PDOException $e) {
    $dbError = 'Gagal memuat antrean verifikasi: ' . $e->getMessage();
}

require __DIR__ . '/includes/header.php';
?>

<section class="hero-cendekia mb-4">
  <div class="row align-items-center gy-3">
    <div class="col-lg-8">
      <span class="hero-eyebrow">Operasional Verifikasi PPDB</span>
      <h1 class="mb-2">Halo, <?= e($user['nama_lengkap']) ?></h1>
      <p class="hero-lead mb-0">
        Pantau antrean pendaftar berstatus <strong>Menunggu</strong>, periksa kelengkapan biodata serta pas foto 3&times;4, lalu tetapkan status verifikasi.
      </p>
    </div>
    <div class="col-lg-4 d-flex flex-wrap gap-2 justify-content-lg-end">
      <a href="pendaftar.php" class="btn btn-gold px-3 py-2 fw-semibold">Semua Pendaftar</a>
      <a href="laporan_pendaftar.php?mode=preview" target="_blank" rel="noopener" class="btn btn-outline-light px-3 py-2 fw-semibold">Laporan PDF</a>
      <a href="daftar.php" class="btn btn-outline-light px-3 py-2">+ Input Pendaftar</a>
    </div>
  </div>
</section>

<?php if ($dbError !== null): ?>
  <div class="alert alert-danger border-0 shadow-sm mb-4" role="alert"><?= e($dbError) ?></div>
<?php endif; ?>

<section class="mb-4" aria-label="Statistik Verifikasi">
  <div class="row g-3">
    <div class="col-6 col-lg-3">
      <div class="stat-card stat-gold">
        <div class="stat-label">Antrean Menunggu</div>
        <div class="stat-value mt-1"><?= $stats['menunggu'] ?></div>
        <div class="small text-muted mt-1">Prioritas verifikasi</div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="stat-card stat-success">
        <div class="stat-label">Sudah Diterima</div>
        <div class="stat-value mt-1"><?= $stats['diterima'] ?></div>
        <div class="small text-muted mt-1">Berkas tervalidasi</div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="stat-card stat-danger">
        <div class="stat-label">Ditolak</div>
        <div class="stat-value mt-1"><?= $stats['ditolak'] ?></div>
        <div class="small text-muted mt-1">Tidak lolos seleksi</div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="stat-card">
        <div class="stat-label">Total Pendaftar</div>
        <div class="stat-value mt-1"><?= $stats['total'] ?></div>
        <div class="small text-muted mt-1">Seluruh gelombang</div>
      </div>
    </div>
  </div>
</section>

<section class="card-cendekia overflow-hidden">
  <div class="p-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div>
      <h2 class="h5 mb-0">Antrean Pendaftar Menunggu Verifikasi</h2>
      <small class="text-muted">Diurutkan dari pendaftar paling awal (FIFO) agar segera diproses.</small>
    </div>
    <a href="pendaftar.php?status=Menunggu" class="btn btn-sm btn-outline-forest">Filter di Data Pendaftar</a>
  </div>

  <?php if (empty($pendingList)): ?>
    <div class="p-5 text-center">
      <h3 class="h5 mb-2">Seluruh Antrean Sudah Terverifikasi</h3>
      <p class="text-muted mb-3">Tidak ada calon siswa berstatus Menunggu saat ini.</p>
      <a href="pendaftar.php" class="btn btn-forest btn-sm">Lihat Semua Pendaftar</a>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-cendekia align-middle mb-0">
        <thead>
          <tr>
            <th>Foto</th>
            <th>No. Registrasi</th>
            <th>Calon Siswa</th>
            <th>Sekolah Asal</th>
            <th>Jurusan</th>
            <th class="text-end">Nilai</th>
            <th>Catatan Awal</th>
            <th class="text-end">Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($pendingList as $row): ?>
            <?php $fotoUrl = getPasFotoUrl($row['pas_foto'] ?? null); ?>
            <tr>
              <td>
                <?php if ($fotoUrl !== null): ?>
                  <img src="<?= e($fotoUrl) ?>" alt="Pas foto <?= e((string) $row['nama_lengkap']) ?>" class="pas-foto-thumb">
                <?php else: ?>
                  <span class="pas-foto-fallback"><?= e(getInitials((string) $row['nama_lengkap'])) ?></span>
                <?php endif; ?>
              </td>
              <td>
                <div class="font-mono-code fw-semibold"><?= e((string) $row['no_registrasi']) ?></div>
                <div class="small text-muted font-mono-code">NISN: <?= e((string) $row['nisn']) ?></div>
              </td>
              <td class="fw-semibold"><?= e((string) $row['nama_lengkap']) ?></td>
              <td class="small"><?= e((string) $row['sekolah_asal']) ?></td>
              <td><span class="jurusan-kode font-mono-code"><?= e((string) $row['kode_jurusan']) ?></span></td>
              <td class="text-end font-mono-code fw-semibold"><?= number_format((float) $row['nilai_rata_rata'], 2) ?></td>
              <td class="small text-muted" style="max-width: 240px;">
                <?= !empty($row['catatan_verifikasi']) ? e((string) $row['catatan_verifikasi']) : '<span class="fst-italic">Belum ada catatan</span>' ?>
              </td>
              <td class="text-end text-nowrap">
                <a href="detail.php?id=<?= (int) $row['id'] ?>" class="btn btn-sm btn-outline-secondary">Detail</a>
                <a href="edit.php?id=<?= (int) $row['id'] ?>" class="btn btn-sm btn-forest fw-semibold ms-1">Verifikasi / Edit</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
