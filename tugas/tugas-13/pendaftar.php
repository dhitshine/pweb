<?php
/**
 * Daftar Pendaftar Calon Siswa (RBAC: Admin, Pegawai, Pengurus)
 * SMK Cendekia Teknologi Surabaya
 *
 * Penulis : Radhit Akriandra (5025251084)
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth_guard.php';

requireRole(['admin', 'pegawai', 'pengurus']);

$pageTitle = 'Data Pendaftar PPDB';
$activeNav = 'pendaftar';

$canCreateOrEdit = hasRole(['admin', 'pegawai']);
$canDelete = hasRole(['admin']);

$q = trim((string) ($_GET['q'] ?? ''));
$jurusanFilter = (int) ($_GET['jurusan_id'] ?? 0);
$statusFilter = trim((string) ($_GET['status'] ?? ''));
if (!in_array($statusFilter, getStatusOptions(), true)) {
    $statusFilter = '';
}

$dbError = null;
$jurusanList = [];
$rows = [];
$summary = [
    'total'    => 0,
    'menunggu' => 0,
    'diterima' => 0,
    'ditolak'  => 0,
];

try {
    $db = getDB();
    $jurusanList = getAllJurusan($db);

    $conditions = [];
    $params = [];

    if ($q !== '') {
        $conditions[] = '(c.nama_lengkap LIKE :q1 OR c.no_registrasi LIKE :q2 OR c.nisn LIKE :q3 OR c.sekolah_asal LIKE :q4)';
        $like = '%' . $q . '%';
        $params[':q1'] = $like;
        $params[':q2'] = $like;
        $params[':q3'] = $like;
        $params[':q4'] = $like;
    }

    if ($jurusanFilter > 0) {
        $conditions[] = 'c.jurusan_id = :jurusan_id';
        $params[':jurusan_id'] = $jurusanFilter;
    }

    if ($statusFilter !== '') {
        $conditions[] = 'c.status_verifikasi = :status';
        $params[':status'] = $statusFilter;
    }

    $whereSql = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

    $stmt = $db->prepare("
        SELECT
            c.id,
            c.no_registrasi,
            c.nama_lengkap,
            c.nisn,
            c.jenis_kelamin,
            c.no_hp,
            c.sekolah_asal,
            c.nilai_rata_rata,
            c.pas_foto,
            c.status_verifikasi,
            c.created_at,
            j.kode_jurusan,
            j.nama_jurusan
        FROM calon_siswa c
        INNER JOIN jurusan j ON j.id = c.jurusan_id
        {$whereSql}
        ORDER BY c.created_at DESC, c.id DESC
    ");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $summary['total'] = count($rows);
    foreach ($rows as $r) {
        if ($r['status_verifikasi'] === 'Diterima') {
            $summary['diterima']++;
        } elseif ($r['status_verifikasi'] === 'Ditolak') {
            $summary['ditolak']++;
        } else {
            $summary['menunggu']++;
        }
    }
} catch (PDOException $e) {
    $dbError = 'Gagal mengambil data pendaftar: ' . $e->getMessage();
}

$hasActiveFilter = ($q !== '' || $jurusanFilter > 0 || $statusFilter !== '');

require __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <div>
    <h1 class="h3 mb-1">Data Pendaftar Calon Siswa</h1>
    <p class="text-muted mb-0">
      <?php if ($canCreateOrEdit): ?>
        Cari, saring berdasarkan jurusan atau status verifikasi, lihat detail berkas &amp; pas foto, serta kelola status verifikasi.
      <?php else: ?>
        Mode baca (Pengurus): cari, saring, dan pantau rincian berkas pendaftar tanpa mengubah data.
      <?php endif; ?>
    </p>
  </div>
  <div class="d-flex flex-wrap align-items-center gap-2">
    <?php
      $pdfParams = array_filter([
          'q'          => $q !== '' ? $q : null,
          'jurusan_id' => $jurusanFilter > 0 ? $jurusanFilter : null,
          'status'     => $statusFilter !== '' ? $statusFilter : null,
      ], static fn($v) => $v !== null);
      $pdfPreviewUrl  = 'laporan_pendaftar.php?' . http_build_query($pdfParams + ['mode' => 'preview']);
      $pdfDownloadUrl = 'laporan_pendaftar.php?' . http_build_query($pdfParams + ['mode' => 'download']);
    ?>
    <a href="<?= e($pdfPreviewUrl) ?>" target="_blank" rel="noopener" class="btn btn-outline-forest btn-sm fw-semibold">
      Preview Laporan PDF
    </a>
    <a href="<?= e($pdfDownloadUrl) ?>" class="btn btn-gold btn-sm fw-semibold">
      Unduh Laporan PDF
    </a>
    <?php if ($canCreateOrEdit): ?>
      <a href="daftar.php" class="btn btn-forest btn-sm fw-semibold">+ Tambah Pendaftar</a>
    <?php else: ?>
      <span class="badge-role badge-role-pengurus">Akses Read-Only</span>
    <?php endif; ?>
  </div>
</div>

<?php if ($dbError !== null): ?>
  <div class="alert alert-danger border-0 shadow-sm mb-4" role="alert">
    <?= e($dbError) ?>
  </div>
<?php endif; ?>

<section class="card-cendekia p-3 p-md-4 mb-4">
  <form method="get" action="pendaftar.php" class="row g-2 align-items-end">
    <div class="col-md-5">
      <label for="q" class="form-label small mb-1">Pencarian Cepat</label>
      <input
        type="search"
        id="q"
        name="q"
        class="form-control"
        value="<?= e($q) ?>"
        placeholder="Cari nama, no. registrasi, NISN, atau sekolah asal..."
      >
    </div>
    <div class="col-sm-6 col-md-3">
      <label for="jurusan_id" class="form-label small mb-1">Kompetensi Keahlian</label>
      <select id="jurusan_id" name="jurusan_id" class="form-select">
        <option value="0">Semua Jurusan</option>
        <?php foreach ($jurusanList as $j): ?>
          <option value="<?= (int) $j['id'] ?>" <?= $jurusanFilter === (int) $j['id'] ? 'selected' : '' ?>>
            <?= e((string) $j['kode_jurusan']) ?> — <?= e((string) $j['nama_jurusan']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-sm-6 col-md-2">
      <label for="status" class="form-label small mb-1">Status Verifikasi</label>
      <select id="status" name="status" class="form-select">
        <option value="">Semua Status</option>
        <?php foreach (getStatusOptions() as $st): ?>
          <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2 d-flex gap-2">
      <button type="submit" class="btn btn-forest flex-grow-1">Terapkan</button>
      <?php if ($hasActiveFilter): ?>
        <a href="pendaftar.php" class="btn btn-outline-secondary" title="Reset filter">Reset</a>
      <?php endif; ?>
    </div>
  </form>

  <div class="d-flex flex-wrap gap-2 mt-3 pt-3 border-top align-items-center">
    <span class="small text-muted me-1">Ringkasan tampilan:</span>
    <span class="badge rounded-pill text-bg-dark">Total: <?= $summary['total'] ?></span>
    <span class="badge-status badge-status-menunggu">Menunggu: <?= $summary['menunggu'] ?></span>
    <span class="badge-status badge-status-diterima">Diterima: <?= $summary['diterima'] ?></span>
    <span class="badge-status badge-status-ditolak">Ditolak: <?= $summary['ditolak'] ?></span>
  </div>
</section>

<section class="card-cendekia overflow-hidden">
  <?php if (empty($rows)): ?>
    <div class="p-5 text-center">
      <h2 class="h5 mb-2">Data Pendaftar Tidak Ditemukan</h2>
      <p class="text-muted mb-3">
        <?= $hasActiveFilter
            ? 'Tidak ada pendaftar yang cocok dengan kata kunci atau filter yang dipilih.'
            : 'Belum ada calon siswa yang terdaftar pada sistem saat ini.' ?>
      </p>
      <?php if ($hasActiveFilter): ?>
        <a href="pendaftar.php" class="btn btn-outline-forest btn-sm">Tampilkan Semua Data</a>
      <?php elseif ($canCreateOrEdit): ?>
        <a href="daftar.php" class="btn btn-forest btn-sm">Daftarkan Siswa Pertama</a>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-cendekia align-middle mb-0">
        <thead>
          <tr>
            <th>Foto 3&times;4</th>
            <th>No. Registrasi</th>
            <th>Calon Siswa</th>
            <th>Sekolah Asal</th>
            <th>Jurusan</th>
            <th class="text-end">Nilai</th>
            <th>Status</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $row): ?>
            <?php $fotoUrl = getPasFotoUrl($row['pas_foto'] ?? null); ?>
            <tr>
              <td>
                <a href="detail.php?id=<?= (int) $row['id'] ?>" class="text-decoration-none" title="Lihat detail <?= e((string) $row['nama_lengkap']) ?>">
                  <?php if ($fotoUrl !== null): ?>
                    <img
                      src="<?= e($fotoUrl) ?>"
                      alt="Pas foto <?= e((string) $row['nama_lengkap']) ?>"
                      class="pas-foto-thumb"
                    >
                  <?php else: ?>
                    <span class="pas-foto-fallback" title="Belum ada pas foto" aria-label="Inisial <?= e((string) $row['nama_lengkap']) ?>">
                      <?= e(getInitials((string) $row['nama_lengkap'])) ?>
                    </span>
                  <?php endif; ?>
                </a>
              </td>
              <td>
                <div class="font-mono-code fw-semibold"><?= e((string) $row['no_registrasi']) ?></div>
                <div class="small text-muted font-mono-code">NISN: <?= e((string) $row['nisn']) ?></div>
              </td>
              <td>
                <a href="detail.php?id=<?= (int) $row['id'] ?>" class="text-decoration-none fw-semibold text-dark">
                  <?= e((string) $row['nama_lengkap']) ?>
                </a>
                <div class="small text-muted">
                  <?= e((string) $row['jenis_kelamin']) ?> &middot; <?= e((string) $row['no_hp']) ?>
                </div>
              </td>
              <td class="small"><?= e((string) $row['sekolah_asal']) ?></td>
              <td>
                <span class="jurusan-kode font-mono-code"><?= e((string) $row['kode_jurusan']) ?></span>
                <div class="small text-muted mt-1"><?= e((string) $row['nama_jurusan']) ?></div>
              </td>
              <td class="text-end font-mono-code fw-semibold">
                <?= number_format((float) $row['nilai_rata_rata'], 2) ?>
              </td>
              <td><?= renderStatusBadge((string) $row['status_verifikasi']) ?></td>
              <td class="text-end text-nowrap">
                <a href="detail.php?id=<?= (int) $row['id'] ?>" class="btn btn-sm btn-outline-secondary">Detail</a>
                <a href="bukti_pendaftaran.php?id=<?= (int) $row['id'] ?>&amp;mode=preview" target="_blank" rel="noopener" class="btn btn-sm btn-outline-warning text-dark ms-1" title="Cetak Bukti Pendaftaran PDF">Bukti PDF</a>
                <?php if ($canCreateOrEdit): ?>
                  <a href="edit.php?id=<?= (int) $row['id'] ?>" class="btn btn-sm btn-outline-forest ms-1">Edit</a>
                <?php endif; ?>
                <?php if ($canDelete): ?>
                  <button
                    type="button"
                    class="btn btn-sm btn-outline-danger ms-1 btn-trigger-delete"
                    data-bs-toggle="modal"
                    data-bs-target="#deleteModal"
                    data-id="<?= (int) $row['id'] ?>"
                    data-nama="<?= e((string) $row['nama_lengkap']) ?>"
                    data-noreg="<?= e((string) $row['no_registrasi']) ?>"
                  >
                    Hapus
                  </button>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php if ($canDelete): ?>
  <!-- Modal Konfirmasi Penghapusan (Khusus Admin, POST + CSRF) -->
  <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow">
        <div class="modal-header bg-danger text-white">
          <h2 class="modal-title fs-5 text-white" id="deleteModalLabel">Konfirmasi Hapus Data Pendaftar</h2>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <p class="mb-2">Apakah Anda yakin ingin menghapus data calon siswa beserta berkas pas fotonya?</p>
          <div class="p-3 rounded bg-light border">
            <div class="fw-semibold" id="deleteTargetNama">-</div>
            <div class="small text-muted font-mono-code" id="deleteTargetNoReg">-</div>
          </div>
          <p class="small text-danger mt-2 mb-0">Tindakan ini bersifat permanen dan berkas pas foto di server juga akan dihapus.</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
          <form method="post" action="hapus.php" class="d-inline">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="id" id="deleteTargetId" value="">
            <button type="submit" class="btn btn-danger fw-semibold">Ya, Hapus Permanen</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', () => {
      const deleteModal = document.getElementById('deleteModal');
      if (!deleteModal) return;

      deleteModal.addEventListener('show.bs.modal', (event) => {
        const button = event.relatedTarget;
        if (!button) return;

        document.getElementById('deleteTargetId').value = button.getAttribute('data-id') || '';
        document.getElementById('deleteTargetNama').textContent = button.getAttribute('data-nama') || '-';
        document.getElementById('deleteTargetNoReg').textContent = button.getAttribute('data-noreg') || '-';
      });
    });
  </script>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
