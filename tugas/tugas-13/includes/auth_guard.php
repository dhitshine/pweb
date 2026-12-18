<?php
/**
 * Autentikasi, Session Bootstrap Aman, & Role-Based Access Control (RBAC)
 * Portal PPDB Online SMK Cendekia Teknologi Surabaya
 *
 * Penulis : Radhit Akriandra (5025251084)
 */

declare(strict_types=1);

/**
 * Menginisialisasi sesi PHP dengan pengaturan cookie yang aman.
 */
function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443)
    );

    if (!headers_sent()) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    session_start();
}

startSecureSession();

require_once __DIR__ . '/functions.php';

/**
 * Memeriksa apakah pengguna saat ini sudah login.
 */
function isLoggedIn(): bool
{
    return isset($_SESSION['user'])
        && is_array($_SESSION['user'])
        && !empty($_SESSION['user']['user_id'])
        && !empty($_SESSION['user']['role']);
}

/**
 * Mengembalikan data pengguna yang sedang login dari sesi, atau null jika tamu.
 *
 * @return array{id: int, user_id: int, username: string, nama_lengkap: string, email: string, role: string}|null
 */
function currentUser(): ?array
{
    if (!isLoggedIn()) {
        return null;
    }

    $u = $_SESSION['user'];
    $id = (int) ($u['user_id'] ?? $u['id'] ?? 0);

    return [
        'id'           => $id,
        'user_id'      => $id,
        'username'     => (string) ($u['username'] ?? ''),
        'nama_lengkap' => (string) ($u['nama_lengkap'] ?? ''),
        'email'        => (string) ($u['email'] ?? ''),
        'role'         => (string) ($u['role'] ?? ''),
    ];
}

/**
 * Memeriksa apakah pengguna yang login memiliki salah satu role pada daftar.
 *
 * @param list<string> $roles
 */
function hasRole(array $roles): bool
{
    $user = currentUser();
    if ($user === null) {
        return false;
    }

    return in_array($user['role'], $roles, true);
}

/**
 * Mengembalikan URL dashboard sesuai role pengguna.
 */
function dashboardUrlForRole(string $role, string $basePath = ''): string
{
    $target = match ($role) {
        'admin'    => 'dashboard_admin.php',
        'pegawai'  => 'dashboard_pegawai.php',
        'pengurus' => 'dashboard_pengurus.php',
        'siswa'    => 'dashboard_siswa.php',
        default    => 'index.php',
    };

    return $basePath . $target;
}

/**
 * Mewajibkan pengguna sudah login; jika belum, arahkan ke login.php dengan flash message.
 */
function requireLogin(string $basePath = ''): void
{
    if (isLoggedIn()) {
        return;
    }

    setFlash('warning', 'Silakan masuk terlebih dahulu untuk mengakses halaman tersebut.');
    redirect($basePath . 'login.php');
}

/**
 * Merender halaman 403 Forbidden dengan tema Forest-Gold-Ivory lalu menghentikan eksekusi.
 */
function renderForbiddenPage(string $basePath = '', ?string $customMessage = null): never
{
    http_response_code(403);

    $user = currentUser();
    $pageTitle = '403 Akses Ditolak';
    $activeNav = '';
    $dashboardHref = $user !== null
        ? dashboardUrlForRole($user['role'], $basePath)
        : $basePath . 'login.php';

    require __DIR__ . '/header.php';
    ?>
    <div class="row justify-content-center my-4">
      <div class="col-lg-7">
        <div class="card-cendekia forbidden-card p-4 p-md-5 text-center">
          <div class="forbidden-code font-mono-code mb-2">403</div>
          <h1 class="h3 mb-2">Akses Ditolak (Forbidden)</h1>
          <p class="text-muted mb-3">
            <?= e($customMessage ?? 'Maaf, akun Anda tidak memiliki hak akses (role) untuk membuka halaman atau menjalankan tindakan ini.') ?>
          </p>
          <?php if ($user !== null): ?>
            <div class="d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 bg-light border mb-4">
              <span class="small text-muted">Masuk sebagai:</span>
              <span class="fw-semibold small"><?= e($user['nama_lengkap']) ?></span>
              <?= renderRoleBadge($user['role']) ?>
            </div>
          <?php endif; ?>
          <div class="d-flex flex-wrap justify-content-center gap-2">
            <a href="<?= e($dashboardHref) ?>" class="btn btn-forest px-4 fw-semibold">
              Kembali ke Dashboard Saya
            </a>
            <a href="<?= e($basePath) ?>index.php" class="btn btn-outline-secondary px-4">
              Ke Beranda
            </a>
          </div>
        </div>
      </div>
    </div>
    <?php
    require __DIR__ . '/footer.php';
    exit;
}

/**
 * Mewajibkan pengguna sudah login DAN memiliki salah satu role yang diizinkan.
 * Jika role tidak sesuai, menampilkan halaman HTTP 403 Forbidden.
 *
 * @param list<string> $allowedRoles
 */
function requireRole(array $allowedRoles, string $basePath = ''): void
{
    requireLogin($basePath);

    if (!hasRole($allowedRoles)) {
        $allowedLabels = array_map(static fn (string $r): string => roleLabel($r), $allowedRoles);
        $message = 'Halaman ini hanya dapat diakses oleh role: ' . implode(', ', $allowedLabels) . '.';
        renderForbiddenPage($basePath, $message);
    }
}
