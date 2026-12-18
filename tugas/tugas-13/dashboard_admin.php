<?php
/**
 * Dashboard Administrator — Kendali Penuh PPDB & Manajemen User
 * SMK Cendekia Teknologi Surabaya
 *
 * Penulis : Radhit Akriandra (5025251084)
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth_guard.php';

requireRole(['admin']);

$pageTitle = 'Dashboard Admin';
$activeNav = 'dashboard';
$user = currentUser();

$dbError = null;
$ppdbStats = ['total' => 0, 'menunggu' => 0, 'diterima' => 0, 'ditolak' => 0];
$userStats = ['total' => 0, 'aktif' => 0, 'admin' => 0, 'pegawai' => 0, 'pengurus' => 0, 'siswa' => 0];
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
        $ppdbStats = [
            'total'    => (int) ($statRow['total'] ?? 0),
            'menunggu' => (int) ($statRow['menunggu'] ?? 0),
            'diterima' => (int) ($statRow['diterima'] ?? 0),
            'ditolak'  => (int) ($statRow['ditolak'] ?? 0),
        ];
    }

    $uRow = $db->query("
        SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN status_aktif = 1 THEN 1 ELSE 0 END) AS aktif,
            SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) AS admin,
            SUM(CASE WHEN role = 'pegawai' THEN 1 ELSE 0 END) AS pegawai,
            SUM(CASE WHEN role = 'pengurus' THEN 1 ELSE 0 END) AS pengurus,
            SUM(CASE WHEN role = 'siswa' THEN 1 ELSE 0 END) AS siswa
        FROM users
    ")->fetch();

    if ($uRow) {
        $userStats = [
            'total'    => (int) ($uRow['total'] ?? 0),
            'aktif'    => (int) ($uRow['aktif'] ?? 0),
            'admin'    => (int) ($uRow['admin'] ?? 0),
            'pegawai'  => (int) ($uRow['pegawai'] ?? 0),
            'pengurus' => (int) ($uRow['pengurus'] ?? 0),
            'siswa'    => (int) ($uRow['siswa'] ?? 0),
        ];
    }

    $jurusanList = $db->query("
        SELECT
            j.id, j.kode_jurusan, j.nama_jurusan, j.kuota,
            COUNT(c.id) AS total_pendaftar,
            SUM(CASE WHEN c.status_verifikasi = 'Diterima' THEN 1 ELSE 0 END) AS total_diterima
        FROM jurusan j
        LEFT JOIN calon_siswa c ON c.jurusan_id = j.id
        GROUP BY j.id, j.kode_jurusan, j.nama_jurusan, j.kuota
        ORDER BY j.id ASC
    ")->fetchAll();

    $recentList = $db->query("
        SELECT
            c.id, c.no_registrasi, c.nama_lengkap, c.sekolah_asal,
            c.nilai_rata_rata, c.pas_foto, c.status_verifikasi,
            j.kode_jurusan
        FROM calon_siswa c
        INNER JOIN jurusan j ON j.id = c.jurusan_id
        ORDER BY c.created_at DESC, c.id DESC
        LIMIT 5
    ")->fetchAll();
} catch (PDOException $e) {
    $dbError = 'Gagal memuat data dashboard admin: ' . $e->getMessage();
}

require __DIR__ . '/includes/header.php';
?>

<section class="hero-cendekia mb-4">
  <div class="row align-items-center gy-3">
    <div class="col-lg-8">
      <span class="hero-eyebrow">Panel Kendali Administrator</span>
      <h1 class="mb-2">Halo, <?= e($user['nama_lengkap']) ?></h1>
      <p class="hero-lead mb-0">
        Anda memiliki akses penuh terhadap seluruh data pendaftar PPDB, verifikasi berkas, penghapusan data, serta pengelolaan akun pengguna multi-role.
      </p>
    </div>
    <div class="col-lg-4 d-flex flex-wrap gap-2 justify-content-lg-end">
      <a href="admin/users.php" class="btn btn-gold px-3 py-2 fw-semibold">Manajemen User</a>
      <a href="pendaftar.php" class="btn btn-outline-light px-3 py-2 fw-semibold">Data Pendaftar</a>
      <a href="laporan_pendaftar.php?mode=preview" target="_blank" rel="noopener" class="btn btn-outline-light px-3 py-2">Laporan PDF</a>
      <a href="laporan_pendaftar.php?mode=download" class="btn btn-outline-light px-3 py-2">Unduh PDF</a>
    </div>
  </div>
</section>

<?php if ($dbError !== null): ?>
  <div class="alert alert-danger border-0 shadow-sm mb-4" role="alert"><?= e($dbError) ?></div>
<?php endif; ?>

<!-- Statistik PPDB -->
<section class="mb-4" aria-label="Ringkasan PPDB">
  <div class="row g-3">
    <div class="col-6 col-lg-3">
      <div class="stat-card">
        <div class="stat-label">Total Pendaftar</div>
        <div class="stat-value mt-1"><?= $ppdbStats['total'] ?></div>
        <div class="small text-muted mt-1">Seluruh kompetensi keahlian</div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="stat-card stat-gold">
        <div class="stat-label">Menunggu Verifikasi</div>
        <div class="stat-value mt-1"><?= $ppdbStats['menunggu'] ?></div>
        <div class="small text-muted mt-1">Perlu tindakan panitia</div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="stat-card stat-success">
        <div class="stat-label">Diterima</div>
        <div class="stat-value mt-1"><?= $ppdbStats['diterima'] ?></div>
        <div class="small text-muted mt-1">Lolos seleksi berkas</div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="stat-card stat-danger">
        <div class="stat-label">Ditolak</div>
        <div class="stat-value mt-1"><?= $ppdbStats['ditolak'] ?></div>
        <div class="small text-muted mt-1">Belum memenuhi kriteria</div>
      </div>
    </div>
  </div>
</section>

<div class="row g-4 mb-4">
  <!-- Ringkasan Akun Pengguna per Role -->
  <div class="col-lg-5">
    <div class="card-cendekia p-4 h-100 d-flex flex-column">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
          <h2 class="h5 mb-0">Ringkasan Akun Pengguna</h2>
          <small class="text-muted"><?= $userStats['aktif'] ?> dari <?= $userStats['total'] ?> akun aktif</small>
        </div>
        <a href="admin/users.php" class="btn btn-sm btn-forest fw-semibold">Kelola User</a>
      </div>

      <div class="row g-2 mb-3 flex-grow-1">
        <div class="col-6">
          <div class="p-3 rounded-3 border bg-light h-100">
            <div class="mb-1"><?= renderRoleBadge('admin') ?></div>
            <div class="fs-4 fw-bold font-mono-code"><?= $userStats['admin'] ?></div>
            <div class="small text-muted">Administrator</div>
          </div>
        </div>
        <div class="col-6">
          <div class="p-3 rounded-3 border bg-light h-100">
            <div class="mb-1"><?= renderRoleBadge('pegawai') ?></div>
            <div class="fs-4 fw-bold font-mono-code"><?= $userStats['pegawai'] ?></div>
            <div class="small text-muted">Staff Verifikator</div>
          </div>
        </div>
        <div class="col-6">
          <div class="p-3 rounded-3 border bg-light h-100">
            <div class="mb-1"><?= renderRoleBadge('pengurus') ?></div>
            <div class="fs-4 fw-bold font-mono-code"><?= $userStats['pengurus'] ?></div>
            <div class="small text-muted">Monitoring Read-Only</div>
          </div>
        </div>
        <div class="col-6">
          <div class="p-3 rounded-3 border bg-light h-100">
            <div class="mb-1"><?= renderRoleBadge('siswa') ?></div>
            <div class="fs-4 fw-bold font-mono-code"><?= $userStats['siswa'] ?></div>
            <div class="small text-muted">Akun Calon Siswa</div>
          </div>
        </div>
      </div>

      <div class="d-flex flex-wrap gap-2 pt-2 border-top">
        <a href="dashboard_pegawai.php" class="btn btn-sm btn-outline-forest">Antrean Pegawai</a>
        <a href="dashboard_pengurus.php" class="btn btn-sm btn-outline-secondary">Rekap Pengurus</a>
      </div>
    </div>
  </div>

  <!-- Progres Kuota Jurusan -->
  <div class="col-lg-7">
    <div class="card-cendekia p-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
          <h2 class="h5 mb-0">Progres Kuota Kompetensi Keahlian</h2>
          <small class="text-muted">Perbandingan jumlah pendaftar &amp; diterima terhadap daya tampung.</small>
        </div>
        <a href="pendaftar.php" class="btn btn-sm btn-outline-forest">Lihat Detail</a>
      </div>

      <div class="d-flex flex-column gap-3">
        <?php foreach ($jurusanList as $j): ?>
          <?php
            $kuota = max(1, (int) $j['kuota']);
            $totalP = (int) $j['total_pendaftar'];
            $diterima = (int) ($j['total_diterima'] ?? 0);
            $persen = min(100, (int) round(($totalP / $kuota) * 100));
            $barClass = $persen >= 80 ? 'bg-gold' : '';
          ?>
          <div>
            <div class="d-flex justify-content-between align-items-center mb-1 gap-2">
              <div>
                <span class="jurusan-kode font-mono-code me-2"><?= e((string) $j['kode_jurusan']) ?></span>
                <span class="fw-semibold small"><?= e((string) $j['nama_jurusan']) ?></span>
              </div>
              <span class="small font-mono-code text-muted">
                <?= $totalP ?> daftar &middot; <?= $diterima ?>/<?= $kuota ?> kursi (<?= $persen ?>%)
              </span>
            </div>
            <div class="progress progress-cendekia">
              <div class="progress-bar <?= $barClass ?>" style="width: <?= $persen ?>%"></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<!-- Pendaftar Terbaru -->
<section class="card-cendekia p-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
      <h2 class="h5 mb-0">Pendaftar Terbaru</h2>
      <small class="text-muted">Akses cepat ke lima pendaftaran terakhir.</small>
    </div>
    <a href="pendaftar.php" class="btn btn-sm btn-forest">Buka Semua Pendaftar</a>
  </div>

  <?php if (empty($recentList)): ?>
    <p class="text-muted mb-0">Belum ada data calon siswa terdaftar.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-cendekia align-middle mb-0">
        <thead>
          <tr>
            <th>Foto</th>
            <th>No. Registrasi</th>
            <th>Nama Lengkap</th>
            <th>Jurusan</th>
            <th class="text-end">Nilai</th>
            <th>Status</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentList as $row): ?>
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
              <td>
                <div class="fw-semibold"><?= e((string) $row['nama_lengkap']) ?></div>
                <div class="small text-muted"><?= e((string) $row['sekolah_asal']) ?></div>
              </td>
              <td><span class="jurusan-kode font-mono-code"><?= e((string) $row['kode_jurusan']) ?></span></td>
              <td class="text-end font-mono-code"><?= number_format((float) $row['nilai_rata_rata'], 2) ?></td>
              <td><?= renderStatusBadge((string) $row['status_verifikasi']) ?></td>
              <td class="text-end text-nowrap">
                <a href="detail.php?id=<?= (int) $row['id'] ?>" class="btn btn-sm btn-outline-secondary">Detail</a>
                <a href="edit.php?id=<?= (int) $row['id'] ?>" class="btn btn-sm btn-outline-forest ms-1">Edit</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
