<?php
/**
 * Beranda & Dashboard Ringkasan PPDB Online (dengan Pas Foto 3x4)
 * SMK Cendekia Teknologi Surabaya
 *
 * Penulis : Radhit Akriandra (5025251084)
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Beranda PPDB';
$activeNav = 'home';

$dbError = null;
$stats = [
    'total'    => 0,
    'menunggu' => 0,
    'diterima' => 0,
    'ditolak'  => 0,
];
$jurusanList = [];
$recentList = [];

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

    $jurusanList = $db->query("
        SELECT
            j.id,
            j.kode_jurusan,
            j.nama_jurusan,
            j.kuota,
            j.deskripsi,
            COUNT(c.id) AS total_pendaftar,
            SUM(CASE WHEN c.status_verifikasi = 'Diterima' THEN 1 ELSE 0 END) AS total_diterima
        FROM jurusan j
        LEFT JOIN calon_siswa c ON c.jurusan_id = j.id
        GROUP BY j.id, j.kode_jurusan, j.nama_jurusan, j.kuota, j.deskripsi
        ORDER BY j.id ASC
    ")->fetchAll();

    $recentList = $db->query("
        SELECT
            c.id,
            c.no_registrasi,
            c.nama_lengkap,
            c.sekolah_asal,
            c.nilai_rata_rata,
            c.pas_foto,
            c.status_verifikasi,
            c.created_at,
            j.kode_jurusan,
            j.nama_jurusan
        FROM calon_siswa c
        INNER JOIN jurusan j ON j.id = c.jurusan_id
        ORDER BY c.created_at DESC, c.id DESC
        LIMIT 5
    ")->fetchAll();
} catch (PDOException $e) {
    $dbError = 'Gagal memuat data dari basis data. Pastikan MySQL berjalan dan schema.sql / migration.sql telah dijalankan (' . $e->getMessage() . ').';
}

require __DIR__ . '/includes/header.php';
?>

<section class="hero-cendekia mb-4">
  <div class="row align-items-center gy-3">
    <div class="col-lg-8">
      <span class="hero-eyebrow">Tahun Ajaran 2026 / 2027 &middot; Gelombang 1</span>
      <h1 class="mb-2">Penerimaan Peserta Didik Baru SMK Cendekia Teknologi Surabaya</h1>
      <p class="hero-lead mb-0">
        Portal pendaftaran dan pengelolaan calon peserta didik baru berbasis PHP &amp; MySQL lengkap dengan unggah pas foto 3&times;4.
        Pantau ketersediaan kuota jurusan, unggah berkas foto resmi, dan kelola verifikasi pendaftar secara terpusat.
      </p>
    </div>
    <div class="col-lg-4 d-flex flex-wrap gap-2 justify-content-lg-end">
      <a href="daftar.php" class="btn btn-gold px-4 py-2 fw-semibold">Daftar Sekarang</a>
      <a href="pendaftar.php" class="btn btn-outline-light px-4 py-2 fw-semibold">Lihat Data Pendaftar</a>
    </div>
  </div>
</section>

<?php if ($dbError !== null): ?>
  <div class="alert alert-danger border-0 shadow-sm mb-4" role="alert">
    <strong>Kesalahan Koneksi Basis Data:</strong> <?= e($dbError) ?>
  </div>
<?php endif; ?>

<section class="mb-4" aria-label="Ringkasan Statistik Pendaftar">
  <div class="row g-3">
    <div class="col-6 col-lg-3">
      <div class="stat-card">
        <div class="stat-label">Total Pendaftar</div>
        <div class="stat-value mt-1"><?= $stats['total'] ?></div>
        <div class="small text-muted mt-1">Seluruh jurusan aktif</div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="stat-card stat-gold">
        <div class="stat-label">Menunggu Verifikasi</div>
        <div class="stat-value mt-1"><?= $stats['menunggu'] ?></div>
        <div class="small text-muted mt-1">Dalam antrean panitia</div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="stat-card stat-success">
        <div class="stat-label">Diterima</div>
        <div class="stat-value mt-1"><?= $stats['diterima'] ?></div>
        <div class="small text-muted mt-1">Lolos seleksi berkas</div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="stat-card stat-danger">
        <div class="stat-label">Ditolak</div>
        <div class="stat-value mt-1"><?= $stats['ditolak'] ?></div>
        <div class="small text-muted mt-1">Belum memenuhi syarat</div>
      </div>
    </div>
  </div>
</section>

<section class="mb-4" aria-label="Kuota Kompetensi Keahlian">
  <div class="d-flex flex-wrap justify-content-between align-items-end mb-3 gap-2">
    <div>
      <h2 class="h4 mb-1">Kompetensi Keahlian &amp; Kuota</h2>
      <p class="text-muted small mb-0">Pemantauan pendaftar dan kursi terisi untuk empat program keahlian unggulan.</p>
    </div>
    <a href="daftar.php" class="btn btn-sm btn-outline-forest fw-semibold">Pilih Jurusan &amp; Daftar</a>
  </div>

  <div class="row g-3">
    <?php foreach ($jurusanList as $j): ?>
      <?php
        $kuota = max(1, (int) $j['kuota']);
        $pendaftarCount = (int) $j['total_pendaftar'];
        $diterimaCount = (int) ($j['total_diterima'] ?? 0);
        $persen = min(100, (int) round(($pendaftarCount / $kuota) * 100));
        $barClass = $persen >= 80 ? 'bg-gold' : '';
      ?>
      <div class="col-md-6">
        <div class="card-cendekia p-4 h-100 d-flex flex-column">
          <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
            <div>
              <span class="jurusan-kode font-mono-code mb-2"><?= e((string) $j['kode_jurusan']) ?></span>
              <h3 class="h5 mb-1"><?= e((string) $j['nama_jurusan']) ?></h3>
            </div>
            <div class="text-end">
              <div class="small text-muted">Kuota</div>
              <div class="fw-bold font-mono-code"><?= $kuota ?> kursi</div>
            </div>
          </div>
          <p class="text-muted small mb-3 flex-grow-1"><?= e((string) $j['deskripsi']) ?></p>
          <div>
            <div class="d-flex justify-content-between small mb-1">
              <span><strong><?= $pendaftarCount ?></strong> pendaftar &middot; <strong><?= $diterimaCount ?></strong> diterima</span>
              <span class="font-mono-code text-muted"><?= $persen ?>%</span>
            </div>
            <div class="progress progress-cendekia" role="progressbar" aria-valuenow="<?= $persen ?>" aria-valuemin="0" aria-valuemax="100">
              <div class="progress-bar <?= $barClass ?>" style="width: <?= $persen ?>%"></div>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<section class="card-cendekia p-4" aria-label="Pendaftar Terbaru">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
      <h2 class="h5 mb-0">Pendaftar Terbaru</h2>
      <small class="text-muted">Lima calon siswa terakhir yang masuk ke sistem PPDB.</small>
    </div>
    <a href="pendaftar.php" class="btn btn-sm btn-forest">Kelola Semua Pendaftar</a>
  </div>

  <?php if (empty($recentList)): ?>
    <p class="text-muted mb-0">Belum ada data pendaftar. Silakan tambahkan pendaftar melalui formulir pendaftaran.</p>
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
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentList as $row): ?>
            <?php $fotoUrl = getPasFotoUrl($row['pas_foto'] ?? null); ?>
            <tr>
              <td>
                <a href="detail.php?id=<?= (int) $row['id'] ?>" class="text-decoration-none" title="Lihat detail <?= e((string) $row['nama_lengkap']) ?>">
                  <?php if ($fotoUrl !== null): ?>
                    <img src="<?= e($fotoUrl) ?>" alt="Pas foto <?= e((string) $row['nama_lengkap']) ?>" class="pas-foto-thumb">
                  <?php else: ?>
                    <span class="pas-foto-fallback" aria-hidden="true"><?= e(getInitials((string) $row['nama_lengkap'])) ?></span>
                  <?php endif; ?>
                </a>
              </td>
              <td class="font-mono-code fw-semibold"><?= e((string) $row['no_registrasi']) ?></td>
              <td>
                <a href="detail.php?id=<?= (int) $row['id'] ?>" class="text-decoration-none fw-semibold text-dark">
                  <?= e((string) $row['nama_lengkap']) ?>
                </a>
              </td>
              <td class="text-muted small"><?= e((string) $row['sekolah_asal']) ?></td>
              <td><span class="jurusan-kode font-mono-code"><?= e((string) $row['kode_jurusan']) ?></span></td>
              <td class="text-end font-mono-code"><?= number_format((float) $row['nilai_rata_rata'], 2) ?></td>
              <td><?= renderStatusBadge((string) $row['status_verifikasi']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
