<?php
/**
 * Dashboard Pengurus — Rekapitulasi Eksekutif PPDB (Read-Only)
 * SMK Cendekia Teknologi Surabaya
 *
 * Penulis : Radhit Akriandra (5025251084)
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth_guard.php';

requireRole(['pengurus', 'admin']);

$pageTitle = 'Dashboard Pengurus';
$activeNav = 'dashboard';
$user = currentUser();

$dbError = null;
$stats = ['total' => 0, 'menunggu' => 0, 'diterima' => 0, 'ditolak' => 0, 'rata_nilai' => 0.0];
$jurusanList = [];
$pendaftarList = [];

try {
    $db = getDB();

    $statRow = $db->query("
        SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN status_verifikasi = 'Menunggu' THEN 1 ELSE 0 END) AS menunggu,
            SUM(CASE WHEN status_verifikasi = 'Diterima' THEN 1 ELSE 0 END) AS diterima,
            SUM(CASE WHEN status_verifikasi = 'Ditolak'  THEN 1 ELSE 0 END) AS ditolak,
            AVG(nilai_rata_rata) AS rata_nilai
        FROM calon_siswa
    ")->fetch();

    if ($statRow) {
        $stats = [
            'total'      => (int) ($statRow['total'] ?? 0),
            'menunggu'   => (int) ($statRow['menunggu'] ?? 0),
            'diterima'   => (int) ($statRow['diterima'] ?? 0),
            'ditolak'    => (int) ($statRow['ditolak'] ?? 0),
            'rata_nilai' => (float) ($statRow['rata_nilai'] ?? 0.0),
        ];
    }

    $jurusanList = $db->query("
        SELECT
            j.id, j.kode_jurusan, j.nama_jurusan, j.kuota,
            COUNT(c.id) AS total_pendaftar,
            SUM(CASE WHEN c.status_verifikasi = 'Menunggu' THEN 1 ELSE 0 END) AS total_menunggu,
            SUM(CASE WHEN c.status_verifikasi = 'Diterima' THEN 1 ELSE 0 END) AS total_diterima,
            SUM(CASE WHEN c.status_verifikasi = 'Ditolak'  THEN 1 ELSE 0 END) AS total_ditolak
        FROM jurusan j
        LEFT JOIN calon_siswa c ON c.jurusan_id = j.id
        GROUP BY j.id, j.kode_jurusan, j.nama_jurusan, j.kuota
        ORDER BY j.id ASC
    ")->fetchAll();

    $pendaftarList = $db->query("
        SELECT
            c.id, c.no_registrasi, c.nama_lengkap, c.sekolah_asal,
            c.nilai_rata_rata, c.pas_foto, c.status_verifikasi,
            j.kode_jurusan, j.nama_jurusan
        FROM calon_siswa c
        INNER JOIN jurusan j ON j.id = c.jurusan_id
        ORDER BY c.created_at DESC, c.id DESC
    ")->fetchAll();
} catch (PDOException $e) {
    $dbError = 'Gagal memuat rekapitulasi pengurus: ' . $e->getMessage();
}

require __DIR__ . '/includes/header.php';
?>

<section class="hero-cendekia mb-4">
  <div class="row align-items-center gy-3">
    <div class="col-lg-8">
      <span class="hero-eyebrow">Monitoring &amp; Rekap Eksekutif (Read-Only)</span>
      <h1 class="mb-2">Halo, <?= e($user['nama_lengkap']) ?></h1>
      <p class="hero-lead mb-0">
        Ringkasan statistik penerimaan peserta didik baru, utilisasi kuota per kompetensi keahlian, serta daftar pendaftar untuk kebutuhan pemantauan pimpinan.
      </p>
    </div>
    <div class="col-lg-4 d-flex flex-wrap gap-2 justify-content-lg-end">
      <a href="laporan_pendaftar.php?mode=preview" target="_blank" rel="noopener" class="btn btn-gold px-3 py-2 fw-semibold">Preview Laporan PDF</a>
      <a href="laporan_pendaftar.php?mode=download" class="btn btn-outline-light px-3 py-2 fw-semibold">Unduh PDF</a>
      <a href="pendaftar.php" class="btn btn-outline-light px-3 py-2">Data Pendaftar</a>
    </div>
  </div>
</section>

<?php if ($dbError !== null): ?>
  <div class="alert alert-danger border-0 shadow-sm mb-4" role="alert"><?= e($dbError) ?></div>
<?php endif; ?>

<section class="mb-4" aria-label="Statistik Eksekutif">
  <div class="row g-3">
    <div class="col-6 col-lg-3">
      <div class="stat-card">
        <div class="stat-label">Total Pendaftar</div>
        <div class="stat-value mt-1"><?= $stats['total'] ?></div>
        <div class="small text-muted mt-1">Rata-rata nilai: <span class="font-mono-code fw-semibold"><?= number_format($stats['rata_nilai'], 2) ?></span></div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="stat-card stat-success">
        <div class="stat-label">Diterima</div>
        <div class="stat-value mt-1"><?= $stats['diterima'] ?></div>
        <div class="small text-muted mt-1">Sudah ditetapkan lolos</div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="stat-card stat-gold">
        <div class="stat-label">Menunggu</div>
        <div class="stat-value mt-1"><?= $stats['menunggu'] ?></div>
        <div class="small text-muted mt-1">Sedang diverifikasi staff</div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="stat-card stat-danger">
        <div class="stat-label">Ditolak</div>
        <div class="stat-value mt-1"><?= $stats['ditolak'] ?></div>
        <div class="small text-muted mt-1">Tidak memenuhi syarat</div>
      </div>
    </div>
  </div>
</section>

<!-- Tabel Utilisasi Kuota Jurusan -->
<section class="card-cendekia overflow-hidden mb-4">
  <div class="p-4 border-bottom">
    <h2 class="h5 mb-0">Rekapitulasi Kuota per Kompetensi Keahlian</h2>
    <small class="text-muted">Perbandingan kuota tersedia dengan jumlah pendaftar dan siswa yang telah diterima.</small>
  </div>
  <div class="table-responsive">
    <table class="table table-cendekia align-middle mb-0">
      <thead>
        <tr>
          <th>Kode</th>
          <th>Kompetensi Keahlian</th>
          <th class="text-end">Kuota</th>
          <th class="text-end">Pendaftar</th>
          <th class="text-end">Menunggu</th>
          <th class="text-end">Diterima</th>
          <th class="text-end">Ditolak</th>
          <th style="min-width: 170px;">Utilisasi Kuota</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($jurusanList as $j): ?>
          <?php
            $kuota = max(1, (int) $j['kuota']);
            $diterima = (int) ($j['total_diterima'] ?? 0);
            $persen = min(100, (int) round(($diterima / $kuota) * 100));
            $barClass = $persen >= 80 ? 'bg-gold' : '';
          ?>
          <tr>
            <td><span class="jurusan-kode font-mono-code"><?= e((string) $j['kode_jurusan']) ?></span></td>
            <td class="fw-semibold"><?= e((string) $j['nama_jurusan']) ?></td>
            <td class="text-end font-mono-code"><?= $kuota ?></td>
            <td class="text-end font-mono-code fw-semibold"><?= (int) $j['total_pendaftar'] ?></td>
            <td class="text-end font-mono-code"><?= (int) ($j['total_menunggu'] ?? 0) ?></td>
            <td class="text-end font-mono-code text-success fw-semibold"><?= $diterima ?></td>
            <td class="text-end font-mono-code text-danger"><?= (int) ($j['total_ditolak'] ?? 0) ?></td>
            <td>
              <div class="d-flex align-items-center gap-2">
                <div class="progress progress-cendekia flex-grow-1">
                  <div class="progress-bar <?= $barClass ?>" style="width: <?= $persen ?>%"></div>
                </div>
                <span class="small font-mono-code text-muted"><?= $persen ?>%</span>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<!-- Daftar Pendaftar Read-Only -->
<section class="card-cendekia overflow-hidden">
  <div class="p-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div>
      <h2 class="h5 mb-0">Daftar Pendaftar PPDB (Mode Baca)</h2>
      <small class="text-muted">Hak akses pengurus bersifat read-only; hanya dapat melihat rincian berkas pendaftar.</small>
    </div>
    <span class="badge-role badge-role-pengurus">Read-Only View</span>
  </div>

  <?php if (empty($pendaftarList)): ?>
    <div class="p-4 text-center text-muted">Belum ada data pendaftar.</div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-cendekia align-middle mb-0">
        <thead>
          <tr>
            <th>Foto</th>
            <th>No. Registrasi</th>
            <th>Nama Lengkap</th>
            <th>Sekolah Asal</th>
            <th>Jurusan</th>
            <th class="text-end">Nilai</th>
            <th>Status</th>
            <th class="text-end">Rincian</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($pendaftarList as $row): ?>
            <?php $fotoUrl = getPasFotoUrl($row['pas_foto'] ?? null); ?>
            <tr>
              <td>
                <?php if ($fotoUrl !== null): ?>
                  <img src="<?= e($fotoUrl) ?>" alt="Pas foto <?= e((string) $row['nama_lengkap']) ?>" class="pas-foto-thumb">
                <?php else: ?>
                  <span class="pas-foto-fallback"><?= e(getInitials((string) $row['nama_lengkap'])) ?></span>
                <?php endif; ?>
              </td>
              <td class="font-mono-code fw-semibold"><?= e((string) $row['no_registrasi']) ?></td>
              <td class="fw-semibold"><?= e((string) $row['nama_lengkap']) ?></td>
              <td class="small text-muted"><?= e((string) $row['sekolah_asal']) ?></td>
              <td><span class="jurusan-kode font-mono-code"><?= e((string) $row['kode_jurusan']) ?></span></td>
              <td class="text-end font-mono-code"><?= number_format((float) $row['nilai_rata_rata'], 2) ?></td>
              <td><?= renderStatusBadge((string) $row['status_verifikasi']) ?></td>
              <td class="text-end">
                <a href="detail.php?id=<?= (int) $row['id'] ?>" class="btn btn-sm btn-outline-forest">Detail</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
