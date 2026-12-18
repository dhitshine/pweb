<?php
/**
 * Manajemen User Multi-Role (CRUD Khusus Administrator)
 * Portal PPDB Online SMK Cendekia Teknologi Surabaya
 *
 * Penulis : Radhit Akriandra (5025251084)
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_guard.php';

$basePath = '../';
requireRole(['admin'], $basePath);

$pageTitle = 'Manajemen User';
$activeNav = 'users';

$currentAdmin = currentUser();
$currentAdminId = (int) $currentAdmin['id'];

$dbError = null;
$formErrors = [];

// Proses seluruh mutasi (Create, Update, Toggle Status, Delete) via POST + CSRF
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('danger', 'Token keamanan (CSRF) tidak valid. Permintaan dibatalkan.');
        redirect('users.php');
    }

    $action = trim((string) ($_POST['action'] ?? ''));

    try {
        $db = getDB();

        if ($action === 'create') {
            $nama = trim((string) ($_POST['nama_lengkap'] ?? ''));
            $username = strtolower(trim((string) ($_POST['username'] ?? '')));
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $role = trim((string) ($_POST['role'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $statusAktif = isset($_POST['status_aktif']) && $_POST['status_aktif'] === '1' ? 1 : 0;

            if ($nama === '' || mb_strlen($nama) < 3 || mb_strlen($nama) > 100) {
                $formErrors[] = 'Nama lengkap wajib diisi (3-100 karakter).';
            }
            if (!preg_match('/^[a-z0-9._-]{3,50}$/', $username)) {
                $formErrors[] = 'Username harus 3-50 karakter (huruf kecil, angka, titik, underscore, atau strip).';
            }
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $formErrors[] = 'Alamat email tidak valid.';
            }
            if (!in_array($role, getRoleOptions(), true)) {
                $formErrors[] = 'Role pengguna tidak valid.';
            }
            if (strlen($password) < 6) {
                $formErrors[] = 'Kata sandi baru minimal 6 karakter.';
            }

            if (empty($formErrors)) {
                $dupStmt = $db->prepare('SELECT id FROM users WHERE username = :u OR email = :e LIMIT 1');
                $dupStmt->execute([':u' => $username, ':e' => $email]);
                if ($dupStmt->fetchColumn() !== false) {
                    $formErrors[] = 'Username atau email sudah digunakan oleh akun lain.';
                }
            }

            if (empty($formErrors)) {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $ins = $db->prepare('
                    INSERT INTO users (nama_lengkap, username, email, password, role, status_aktif)
                    VALUES (:nama, :username, :email, :password, :role, :status_aktif)
                ');
                $ins->execute([
                    ':nama'         => $nama,
                    ':username'     => $username,
                    ':email'        => $email,
                    ':password'     => $hash,
                    ':role'         => $role,
                    ':status_aktif' => $statusAktif,
                ]);

                setFlash('success', 'Akun pengguna "' . $username . '" (' . roleLabel($role) . ') berhasil ditambahkan.');
                redirect('users.php');
            }
        } elseif ($action === 'update') {
            $targetId = (int) ($_POST['id'] ?? 0);
            $nama = trim((string) ($_POST['nama_lengkap'] ?? ''));
            $username = strtolower(trim((string) ($_POST['username'] ?? '')));
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $role = trim((string) ($_POST['role'] ?? ''));
            $newPassword = (string) ($_POST['password'] ?? '');

            if ($targetId <= 0) {
                $formErrors[] = 'ID pengguna tidak valid.';
            }
            if ($nama === '' || mb_strlen($nama) < 3 || mb_strlen($nama) > 100) {
                $formErrors[] = 'Nama lengkap wajib diisi (3-100 karakter).';
            }
            if (!preg_match('/^[a-z0-9._-]{3,50}$/', $username)) {
                $formErrors[] = 'Username harus 3-50 karakter (huruf kecil, angka, titik, underscore, atau strip).';
            }
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $formErrors[] = 'Alamat email tidak valid.';
            }
            if (!in_array($role, getRoleOptions(), true)) {
                $formErrors[] = 'Role pengguna tidak valid.';
            }
            if ($newPassword !== '' && strlen($newPassword) < 6) {
                $formErrors[] = 'Kata sandi baru minimal 6 karakter jika ingin diubah.';
            }

            // Self-protection: Admin tidak boleh menurunkan level dirinya sendiri dari admin
            if ($targetId === $currentAdminId && $role !== 'admin') {
                $formErrors[] = 'Proteksi diri: Anda tidak dapat menurunkan role akun Anda sendiri dari Admin.';
            }

            if (empty($formErrors)) {
                $dupStmt = $db->prepare('SELECT id FROM users WHERE (username = :u OR email = :e) AND id <> :id LIMIT 1');
                $dupStmt->execute([':u' => $username, ':e' => $email, ':id' => $targetId]);
                if ($dupStmt->fetchColumn() !== false) {
                    $formErrors[] = 'Username atau email sudah dipakai oleh akun lain.';
                }
            }

            if (empty($formErrors)) {
                if ($newPassword !== '') {
                    $upd = $db->prepare('
                        UPDATE users
                        SET nama_lengkap = :nama, username = :username, email = :email, role = :role, password = :password
                        WHERE id = :id
                    ');
                    $upd->execute([
                        ':nama'     => $nama,
                        ':username' => $username,
                        ':email'    => $email,
                        ':role'     => $role,
                        ':password' => password_hash($newPassword, PASSWORD_BCRYPT),
                        ':id'       => $targetId,
                    ]);
                } else {
                    $upd = $db->prepare('
                        UPDATE users
                        SET nama_lengkap = :nama, username = :username, email = :email, role = :role
                        WHERE id = :id
                    ');
                    $upd->execute([
                        ':nama'     => $nama,
                        ':username' => $username,
                        ':email'    => $email,
                        ':role'     => $role,
                        ':id'       => $targetId,
                    ]);
                }

                // Sinkronkan sesi jika admin memperbarui profilnya sendiri
                if ($targetId === $currentAdminId) {
                    $_SESSION['user']['nama_lengkap'] = $nama;
                    $_SESSION['user']['username'] = $username;
                    $_SESSION['user']['email'] = $email;
                }

                setFlash('success', 'Data pengguna "' . $username . '" berhasil diperbarui.');
                redirect('users.php');
            }
        } elseif ($action === 'toggle_status') {
            $targetId = (int) ($_POST['id'] ?? 0);

            if ($targetId <= 0) {
                setFlash('danger', 'ID pengguna tidak valid.');
                redirect('users.php');
            }

            // Self-protection: Admin tidak boleh menonaktifkan akunnya sendiri
            if ($targetId === $currentAdminId) {
                setFlash('danger', 'Proteksi diri: Anda tidak dapat menonaktifkan akun Anda sendiri.');
                redirect('users.php');
            }

            $find = $db->prepare('SELECT username, status_aktif FROM users WHERE id = :id LIMIT 1');
            $find->execute([':id' => $targetId]);
            $target = $find->fetch();

            if (!$target) {
                setFlash('warning', 'Akun pengguna tidak ditemukan.');
                redirect('users.php');
            }

            $nextStatus = ((int) $target['status_aktif'] === 1) ? 0 : 1;
            $upd = $db->prepare('UPDATE users SET status_aktif = :st WHERE id = :id');
            $upd->execute([':st' => $nextStatus, ':id' => $targetId]);

            $statusLabel = $nextStatus === 1 ? 'diaktifkan' : 'dinonaktifkan';
            setFlash('success', 'Akun "' . $target['username'] . '" berhasil ' . $statusLabel . '.');
            redirect('users.php');
        } elseif ($action === 'delete') {
            $targetId = (int) ($_POST['id'] ?? 0);

            if ($targetId <= 0) {
                setFlash('danger', 'ID pengguna tidak valid.');
                redirect('users.php');
            }

            // Self-protection: Admin tidak boleh menghapus akunnya sendiri
            if ($targetId === $currentAdminId) {
                setFlash('danger', 'Proteksi diri: Anda tidak dapat menghapus akun Anda sendiri.');
                redirect('users.php');
            }

            $find = $db->prepare('SELECT username, nama_lengkap FROM users WHERE id = :id LIMIT 1');
            $find->execute([':id' => $targetId]);
            $target = $find->fetch();

            if (!$target) {
                setFlash('warning', 'Akun pengguna tidak ditemukan atau sudah dihapus.');
                redirect('users.php');
            }

            $del = $db->prepare('DELETE FROM users WHERE id = :id');
            $del->execute([':id' => $targetId]);

            setFlash('success', 'Akun pengguna "' . $target['username'] . '" (' . $target['nama_lengkap'] . ') berhasil dihapus.');
            redirect('users.php');
        }
    } catch (PDOException $e) {
        $dbError = 'Kesalahan basis data: ' . $e->getMessage();
    }
}

// Pencarian & Filter Daftar User
$q = trim((string) ($_GET['q'] ?? ''));
$roleFilter = trim((string) ($_GET['role'] ?? ''));
if (!in_array($roleFilter, getRoleOptions(), true)) {
    $roleFilter = '';
}
$statusFilter = trim((string) ($_GET['status'] ?? ''));
if (!in_array($statusFilter, ['1', '0'], true)) {
    $statusFilter = '';
}

$users = [];
$counts = ['total' => 0, 'aktif' => 0, 'nonaktif' => 0];

try {
    $db = getDB();

    $conditions = [];
    $params = [];

    if ($q !== '') {
        $conditions[] = '(nama_lengkap LIKE :q1 OR username LIKE :q2 OR email LIKE :q3)';
        $like = '%' . $q . '%';
        $params[':q1'] = $like;
        $params[':q2'] = $like;
        $params[':q3'] = $like;
    }

    if ($roleFilter !== '') {
        $conditions[] = 'role = :role';
        $params[':role'] = $roleFilter;
    }

    if ($statusFilter !== '') {
        $conditions[] = 'status_aktif = :status_aktif';
        $params[':status_aktif'] = (int) $statusFilter;
    }

    $whereSql = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

    $stmt = $db->prepare("
        SELECT id, nama_lengkap, username, email, role, status_aktif, created_at
        FROM users
        {$whereSql}
        ORDER BY FIELD(role, 'admin', 'pegawai', 'pengurus', 'siswa'), id ASC
    ");
    $stmt->execute($params);
    $users = $stmt->fetchAll();

    $counts['total'] = count($users);
    foreach ($users as $u) {
        if ((int) $u['status_aktif'] === 1) {
            $counts['aktif']++;
        } else {
            $counts['nonaktif']++;
        }
    }
} catch (PDOException $e) {
    $dbError = 'Gagal memuat daftar pengguna: ' . $e->getMessage();
}

$hasFilter = ($q !== '' || $roleFilter !== '' || $statusFilter !== '');

require __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <div>
    <h1 class="h3 mb-1">Manajemen Akun Pengguna</h1>
    <p class="text-muted mb-0">Tambah akun, ubah role atau kata sandi, aktifkan/nonaktifkan, dan hapus pengguna portal PPDB.</p>
  </div>
  <div class="d-flex gap-2">
    <a href="../dashboard_admin.php" class="btn btn-outline-secondary btn-sm">&larr; Dashboard Admin</a>
    <button type="button" class="btn btn-forest fw-semibold" data-bs-toggle="modal" data-bs-target="#createUserModal">
      + Tambah User Baru
    </button>
  </div>
</div>

<?php if ($dbError !== null): ?>
  <div class="alert alert-danger border-0 shadow-sm mb-4" role="alert"><?= e($dbError) ?></div>
<?php endif; ?>

<?php if (!empty($formErrors)): ?>
  <div class="alert alert-warning border-0 shadow-sm mb-4" role="alert">
    <strong>Permintaan tidak dapat diproses:</strong>
    <ul class="mb-0 mt-1 ps-3">
      <?php foreach ($formErrors as $err): ?>
        <li><?= e($err) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<!-- Filter & Pencarian -->
<section class="card-cendekia p-3 p-md-4 mb-4">
  <form method="get" action="users.php" class="row g-2 align-items-end">
    <div class="col-md-5">
      <label for="q" class="form-label small mb-1">Cari Pengguna</label>
      <input
        type="search"
        id="q"
        name="q"
        class="form-control"
        value="<?= e($q) ?>"
        placeholder="Cari nama lengkap, username, atau email..."
      >
    </div>
    <div class="col-sm-6 col-md-3">
      <label for="role" class="form-label small mb-1">Filter Role</label>
      <select id="role" name="role" class="form-select">
        <option value="">Semua Role</option>
        <?php foreach (getRoleOptions() as $rOpt): ?>
          <option value="<?= e($rOpt) ?>" <?= $roleFilter === $rOpt ? 'selected' : '' ?>>
            <?= e(roleLabel($rOpt)) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-sm-6 col-md-2">
      <label for="status" class="form-label small mb-1">Status Akun</label>
      <select id="status" name="status" class="form-select">
        <option value="">Semua</option>
        <option value="1" <?= $statusFilter === '1' ? 'selected' : '' ?>>Aktif</option>
        <option value="0" <?= $statusFilter === '0' ? 'selected' : '' ?>>Nonaktif</option>
      </select>
    </div>
    <div class="col-md-2 d-flex gap-2">
      <button type="submit" class="btn btn-forest flex-grow-1">Terapkan</button>
      <?php if ($hasFilter): ?>
        <a href="users.php" class="btn btn-outline-secondary">Reset</a>
      <?php endif; ?>
    </div>
  </form>

  <div class="d-flex flex-wrap gap-2 mt-3 pt-3 border-top align-items-center">
    <span class="small text-muted me-1">Ringkasan:</span>
    <span class="badge rounded-pill text-bg-dark">Total: <?= $counts['total'] ?></span>
    <span class="badge-status badge-status-diterima">Aktif: <?= $counts['aktif'] ?></span>
    <span class="badge-status badge-status-ditolak">Nonaktif: <?= $counts['nonaktif'] ?></span>
  </div>
</section>

<!-- Tabel Daftar User -->
<section class="card-cendekia overflow-hidden">
  <?php if (empty($users)): ?>
    <div class="p-5 text-center">
      <h2 class="h5 mb-2">Pengguna Tidak Ditemukan</h2>
      <p class="text-muted mb-3">Tidak ada akun pengguna yang sesuai dengan kriteria pencarian.</p>
      <a href="users.php" class="btn btn-outline-forest btn-sm">Tampilkan Semua User</a>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-cendekia align-middle mb-0">
        <thead>
          <tr>
            <th>#</th>
            <th>Nama Lengkap</th>
            <th>Username &amp; Email</th>
            <th>Role</th>
            <th>Status</th>
            <th>Dibuat</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): ?>
            <?php
              $uid = (int) $u['id'];
              $isSelf = ($uid === $currentAdminId);
              $isActive = ((int) $u['status_aktif'] === 1);
            ?>
            <tr>
              <td class="font-mono-code text-muted"><?= $uid ?></td>
              <td>
                <div class="fw-semibold">
                  <?= e((string) $u['nama_lengkap']) ?>
                  <?php if ($isSelf): ?>
                    <span class="badge rounded-pill text-bg-warning text-dark ms-1">Akun Anda</span>
                  <?php endif; ?>
                </div>
              </td>
              <td>
                <div class="font-mono-code fw-semibold"><?= e((string) $u['username']) ?></div>
                <div class="small text-muted"><?= e((string) $u['email']) ?></div>
              </td>
              <td><?= renderRoleBadge((string) $u['role']) ?></td>
              <td>
                <?php if ($isActive): ?>
                  <span class="badge-status badge-status-diterima">Aktif</span>
                <?php else: ?>
                  <span class="badge-status badge-status-ditolak">Nonaktif</span>
                <?php endif; ?>
              </td>
              <td class="small font-mono-code text-muted"><?= e(substr((string) $u['created_at'], 0, 10)) ?></td>
              <td class="text-end text-nowrap">
                <button
                  type="button"
                  class="btn btn-sm btn-outline-forest btn-edit-user"
                  data-bs-toggle="modal"
                  data-bs-target="#editUserModal"
                  data-id="<?= $uid ?>"
                  data-nama="<?= e((string) $u['nama_lengkap']) ?>"
                  data-username="<?= e((string) $u['username']) ?>"
                  data-email="<?= e((string) $u['email']) ?>"
                  data-role="<?= e((string) $u['role']) ?>"
                  data-self="<?= $isSelf ? '1' : '0' ?>"
                >
                  Edit
                </button>

                <?php if ($isSelf): ?>
                  <button type="button" class="btn btn-sm btn-outline-secondary ms-1" disabled title="Tidak dapat menonaktifkan akun sendiri">
                    Terproteksi
                  </button>
                <?php else: ?>
                  <form method="post" action="users.php" class="d-inline ms-1">
                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                    <input type="hidden" name="action" value="toggle_status">
                    <input type="hidden" name="id" value="<?= $uid ?>">
                    <button type="submit" class="btn btn-sm <?= $isActive ? 'btn-outline-warning' : 'btn-outline-success' ?>">
                      <?= $isActive ? 'Nonaktifkan' : 'Aktifkan' ?>
                    </button>
                  </form>

                  <button
                    type="button"
                    class="btn btn-sm btn-outline-danger ms-1 btn-delete-user"
                    data-bs-toggle="modal"
                    data-bs-target="#deleteUserModal"
                    data-id="<?= $uid ?>"
                    data-nama="<?= e((string) $u['nama_lengkap']) ?>"
                    data-username="<?= e((string) $u['username']) ?>"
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

<!-- Modal Tambah User Baru -->
<div class="modal fade" id="createUserModal" tabindex="-1" aria-labelledby="createUserModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" action="users.php" class="modal-content border-0 shadow needs-validation" novalidate>
      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
      <input type="hidden" name="action" value="create">
      <div class="modal-header" style="background-color: var(--ct-forest); color: #fff;">
        <h2 class="modal-title fs-5 text-white" id="createUserModalLabel">Tambah Pengguna Baru</h2>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label for="create_nama" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
          <input type="text" id="create_nama" name="nama_lengkap" class="form-control" minlength="3" maxlength="100" required>
        </div>
        <div class="row g-2 mb-3">
          <div class="col-sm-6">
            <label for="create_username" class="form-label">Username <span class="text-danger">*</span></label>
            <input type="text" id="create_username" name="username" class="form-control font-mono-code" pattern="[a-zA-Z0-9._-]{3,50}" required>
          </div>
          <div class="col-sm-6">
            <label for="create_role" class="form-label">Role <span class="text-danger">*</span></label>
            <select id="create_role" name="role" class="form-select" required>
              <?php foreach (getRoleOptions() as $rOpt): ?>
                <option value="<?= e($rOpt) ?>"><?= e(roleLabel($rOpt)) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="mb-3">
          <label for="create_email" class="form-label">Email <span class="text-danger">*</span></label>
          <input type="email" id="create_email" name="email" class="form-control" maxlength="120" required>
        </div>
        <div class="mb-3">
          <label for="create_password" class="form-label">Kata Sandi <span class="text-danger">*</span></label>
          <input type="password" id="create_password" name="password" class="form-control" minlength="6" required>
          <div class="form-text">Minimal 6 karakter; disimpan terenkripsi dengan bcrypt.</div>
        </div>
        <div class="form-check">
          <input class="form-check-input" type="checkbox" id="create_status" name="status_aktif" value="1" checked>
          <label class="form-check-label small" for="create_status">Aktifkan akun segera setelah dibuat</label>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-forest fw-semibold">Simpan Pengguna</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Edit User -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" action="users.php" class="modal-content border-0 shadow needs-validation" novalidate>
      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="id" id="edit_id" value="">
      <div class="modal-header" style="background-color: var(--ct-forest); color: #fff;">
        <h2 class="modal-title fs-5 text-white" id="editUserModalLabel">Edit Data Pengguna</h2>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label for="edit_nama" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
          <input type="text" id="edit_nama" name="nama_lengkap" class="form-control" minlength="3" maxlength="100" required>
        </div>
        <div class="row g-2 mb-3">
          <div class="col-sm-6">
            <label for="edit_username" class="form-label">Username <span class="text-danger">*</span></label>
            <input type="text" id="edit_username" name="username" class="form-control font-mono-code" pattern="[a-zA-Z0-9._-]{3,50}" required>
          </div>
          <div class="col-sm-6">
            <label for="edit_role" class="form-label">Role <span class="text-danger">*</span></label>
            <select id="edit_role" name="role" class="form-select" required>
              <?php foreach (getRoleOptions() as $rOpt): ?>
                <option value="<?= e($rOpt) ?>"><?= e(roleLabel($rOpt)) ?></option>
              <?php endforeach; ?>
            </select>
            <input type="hidden" id="edit_role_hidden" name="role" value="admin" disabled>
            <div id="editSelfRoleNote" class="form-text text-warning-emphasis d-none">
              Role akun Anda sendiri terkunci sebagai Admin.
            </div>
          </div>
        </div>
        <div class="mb-3">
          <label for="edit_email" class="form-label">Email <span class="text-danger">*</span></label>
          <input type="email" id="edit_email" name="email" class="form-control" maxlength="120" required>
        </div>
        <div class="mb-0">
          <label for="edit_password" class="form-label">Kata Sandi Baru (Opsional)</label>
          <input type="password" id="edit_password" name="password" class="form-control" minlength="6" placeholder="Kosongkan jika tidak diubah">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-forest fw-semibold">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Konfirmasi Hapus User -->
<div class="modal fade" id="deleteUserModal" tabindex="-1" aria-labelledby="deleteUserModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-danger text-white">
        <h2 class="modal-title fs-5 text-white" id="deleteUserModalLabel">Konfirmasi Hapus Pengguna</h2>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <p class="mb-2">Apakah Anda yakin ingin menghapus akun pengguna berikut secara permanen?</p>
        <div class="p-3 rounded bg-light border">
          <div class="fw-semibold" id="delUserNama">-</div>
          <div class="small text-muted font-mono-code" id="delUserUsername">-</div>
        </div>
        <p class="small text-muted mt-2 mb-0">
          Jika akun ini terhubung dengan data pendaftar di <span class="font-mono-code">calon_siswa</span>, data pendaftar tetap tersimpan (<span class="font-mono-code">user_id = NULL</span>).
        </p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <form method="post" action="users.php" class="d-inline">
          <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" id="delUserId" value="">
          <button type="submit" class="btn btn-danger fw-semibold">Ya, Hapus Akun</button>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', () => {
    const editModal = document.getElementById('editUserModal');
    if (editModal) {
      editModal.addEventListener('show.bs.modal', (event) => {
        const btn = event.relatedTarget;
        if (!btn) return;

        const isSelf = btn.getAttribute('data-self') === '1';
        document.getElementById('edit_id').value = btn.getAttribute('data-id') || '';
        document.getElementById('edit_nama').value = btn.getAttribute('data-nama') || '';
        document.getElementById('edit_username').value = btn.getAttribute('data-username') || '';
        document.getElementById('edit_email').value = btn.getAttribute('data-email') || '';
        document.getElementById('edit_password').value = '';

        const roleSelect = document.getElementById('edit_role');
        const roleHidden = document.getElementById('edit_role_hidden');
        const selfNote = document.getElementById('editSelfRoleNote');

        roleSelect.value = btn.getAttribute('data-role') || 'siswa';
        if (isSelf) {
          roleSelect.disabled = true;
          roleHidden.disabled = false;
          roleHidden.value = roleSelect.value;
          selfNote.classList.remove('d-none');
        } else {
          roleSelect.disabled = false;
          roleHidden.disabled = true;
          selfNote.classList.add('d-none');
        }
      });
    }

    const delModal = document.getElementById('deleteUserModal');
    if (delModal) {
      delModal.addEventListener('show.bs.modal', (event) => {
        const btn = event.relatedTarget;
        if (!btn) return;
        document.getElementById('delUserId').value = btn.getAttribute('data-id') || '';
        document.getElementById('delUserNama').textContent = btn.getAttribute('data-nama') || '-';
        document.getElementById('delUserUsername').textContent = '@' + (btn.getAttribute('data-username') || '-');
      });
    }
  });
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
