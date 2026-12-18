<?php
/**
 * Halaman Masuk (Login Multi-User dengan RBAC)
 * Portal PPDB Online SMK Cendekia Teknologi Surabaya
 *
 * Penulis : Radhit Akriandra (5025251084)
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth_guard.php';

if (isLoggedIn()) {
    $u = currentUser();
    redirect(dashboardUrlForRole($u['role']));
}

$pageTitle = 'Masuk Portal PPDB';
$activeNav = 'login';

$identifier = '';
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim((string) ($_POST['identifier'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Token keamanan tidak valid atau sesi kedaluwarsa. Silakan muat ulang halaman dan coba lagi.';
    } elseif ($identifier === '' || $password === '') {
        $error = 'Username / email dan kata sandi wajib diisi.';
    } else {
        try {
            $db = getDB();
            $stmt = $db->prepare('
                SELECT id, nama_lengkap, username, email, password, role, status_aktif
                FROM users
                WHERE username = :u OR email = :e
                LIMIT 1
            ');
            $stmt->execute([
                ':u' => $identifier,
                ':e' => $identifier,
            ]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, (string) $user['password'])) {
                $error = 'Username / email atau kata sandi tidak sesuai.';
            } elseif ((int) $user['status_aktif'] !== 1) {
                $error = 'Akun Anda sedang dinonaktifkan oleh Administrator. Silakan hubungi panitia PPDB.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id'           => (int) $user['id'],
                    'user_id'      => (int) $user['id'],
                    'username'     => (string) $user['username'],
                    'nama_lengkap' => (string) $user['nama_lengkap'],
                    'email'        => (string) $user['email'],
                    'role'         => (string) $user['role'],
                ];
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                setFlash(
                    'success',
                    'Selamat datang, ' . $user['nama_lengkap'] . ' (' . roleLabel((string) $user['role']) . ').'
                );
                redirect(dashboardUrlForRole((string) $user['role']));
            }
        } catch (PDOException $e) {
            $error = 'Gagal terhubung ke basis data. Pastikan MySQL aktif dan schema.sql sudah diimpor (' . $e->getMessage() . ').';
        }
    }
}

$demoAccounts = [
    ['role' => 'admin',    'username' => 'admin',    'password' => 'admin123',    'desc' => 'Akses penuh + Manajemen User'],
    ['role' => 'pegawai',  'username' => 'pegawai',  'password' => 'pegawai123',  'desc' => 'Verifikasi & kelola pendaftar'],
    ['role' => 'pengurus', 'username' => 'pengurus', 'password' => 'pengurus123', 'desc' => 'Rekap eksekutif (read-only)'],
    ['role' => 'siswa',    'username' => 'siswa',    'password' => 'siswa123',    'desc' => 'Cek status pendaftaran pribadi'],
];

require __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center my-2 my-lg-4">
  <div class="col-xl-10">
    <div class="login-shell">
      <div class="row g-0">
        <!-- Panel Kiri: Identitas Sekolah & Info Multi-Role -->
        <div class="col-lg-5 login-hero-panel d-flex flex-column justify-content-between">
          <div>
            <span class="hero-eyebrow">Sistem Autentikasi Multi-Level</span>
            <h1 class="h3 mb-3">Portal PPDB Online SMK Cendekia Teknologi Surabaya</h1>
            <p class="small mb-4" style="color: rgba(255, 255, 255, 0.84);">
              Masuk menggunakan akun terdaftar untuk mengakses dashboard sesuai peran Anda:
              <strong>Admin</strong>, <strong>Pegawai</strong>, <strong>Pengurus</strong>, atau <strong>Siswa</strong>.
            </p>

            <ul class="list-unstyled small mb-0 d-flex flex-column gap-2" style="color: rgba(255, 255, 255, 0.88);">
              <li>&#10003; Verifikasi sandi terenkripsi <span class="font-mono-code">bcrypt</span></li>
              <li>&#10003; Regenerasi ID sesi otomatis saat masuk</li>
              <li>&#10003; Pembatasan hak akses berbasis role (RBAC)</li>
              <li>&#10003; Perlindungan formulir dengan token CSRF</li>
            </ul>
          </div>

          <div class="mt-4 pt-3 border-top border-light border-opacity-25 small" style="color: rgba(255, 255, 255, 0.72);">
            Belum mendaftar sebagai calon siswa?
            <a href="daftar.php" class="text-warning fw-semibold text-decoration-none">Isi formulir PPDB &rarr;</a>
          </div>
        </div>

        <!-- Panel Kanan: Form Login & Kartu Kredensial Demo -->
        <div class="col-lg-7 p-4 p-md-5">
          <h2 class="h4 mb-1">Masuk ke Akun Anda</h2>
          <p class="text-muted small mb-4">Gunakan username atau alamat email yang terdaftar pada sistem.</p>

          <?php if ($error !== null): ?>
            <div class="alert alert-danger border-0 shadow-sm mb-3" role="alert">
              <?= e($error) ?>
            </div>
          <?php endif; ?>

          <form method="post" action="login.php" class="needs-validation mb-4" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

            <div class="mb-3">
              <label for="identifier" class="form-label">Username atau Email</label>
              <input
                type="text"
                id="identifier"
                name="identifier"
                class="form-control"
                value="<?= e($identifier) ?>"
                placeholder="contoh: admin atau admin@smkcendekia.sch.id"
                autocomplete="username"
                required
                autofocus
              >
              <div class="invalid-feedback">Masukkan username atau email Anda.</div>
            </div>

            <div class="mb-3">
              <label for="password" class="form-label">Kata Sandi</label>
              <input
                type="password"
                id="password"
                name="password"
                class="form-control"
                placeholder="Masukkan kata sandi"
                autocomplete="current-password"
                required
              >
              <div class="invalid-feedback">Masukkan kata sandi Anda.</div>
            </div>

            <button type="submit" class="btn btn-forest w-100 py-2 fw-semibold">
              Masuk ke Portal
            </button>
          </form>

          <!-- Kartu Kredensial Demo -->
          <div class="demo-cred-card">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="small fw-bold text-uppercase" style="letter-spacing: 0.05em; color: var(--ct-forest);">
                Akun Demo Pengujian (4 Role)
              </span>
              <span class="small text-muted">Klik untuk isi otomatis</span>
            </div>
            <div class="d-flex flex-column gap-2">
              <?php foreach ($demoAccounts as $acc): ?>
                <button
                  type="button"
                  class="demo-cred-btn"
                  data-demo-user="<?= e($acc['username']) ?>"
                  data-demo-pass="<?= e($acc['password']) ?>"
                >
                  <div>
                    <div class="d-flex align-items-center gap-2">
                      <?= renderRoleBadge($acc['role']) ?>
                      <span class="font-mono-code fw-semibold text-dark"><?= e($acc['username']) ?></span>
                      <span class="text-muted small">/</span>
                      <span class="font-mono-code text-muted"><?= e($acc['password']) ?></span>
                    </div>
                    <div class="small text-muted mt-1"><?= e($acc['desc']) ?></div>
                  </div>
                  <span class="small fw-semibold" style="color: var(--ct-forest);">Isi &rarr;</span>
                </button>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', () => {
    const idInput = document.getElementById('identifier');
    const passInput = document.getElementById('password');
    document.querySelectorAll('[data-demo-user]').forEach((btn) => {
      btn.addEventListener('click', () => {
        if (idInput) idInput.value = btn.getAttribute('data-demo-user') || '';
        if (passInput) passInput.value = btn.getAttribute('data-demo-pass') || '';
        if (passInput) passInput.focus();
      });
    });
  });
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
