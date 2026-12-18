<?php
/**
 * Header & Navigasi Bersama (Mendukung Multi-Role & $basePath)
 * Portal PPDB Online SMK Cendekia Teknologi Surabaya
 *
 * Penulis : Radhit Akriandra (5025251084)
 */

declare(strict_types=1);

$basePath = isset($basePath) && is_string($basePath) ? $basePath : '';

$pageTitle = isset($pageTitle) && is_string($pageTitle)
    ? $pageTitle . ' — PPDB SMK Cendekia Teknologi Surabaya'
    : 'PPDB Online — SMK Cendekia Teknologi Surabaya';

$activeNav = $activeNav ?? 'home';
$flash = getFlash();
$authUser = function_exists('currentUser') ? currentUser() : null;
$userRole = $authUser['role'] ?? null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Merriweather:wght@700;900&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
  <link rel="stylesheet" href="<?= e($basePath) ?>assets/css/style.css">
</head>
<body class="d-flex flex-column min-vh-100">
  <nav class="navbar navbar-expand-lg navbar-cendekia sticky-top">
    <div class="container">
      <a class="navbar-brand d-flex align-items-center gap-2" href="<?= e($basePath) ?>index.php">
        <span class="brand-emblem" aria-hidden="true">CT</span>
        <span class="d-flex flex-column lh-sm">
          <span class="brand-title">SMK Cendekia Teknologi</span>
          <span class="brand-subtitle">PPDB Online Surabaya 2026/2027</span>
        </span>
      </a>
      <button class="navbar-toggler border-0 text-white" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Buka navigasi">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="mainNavbar">
        <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1 mt-3 mt-lg-0">
          <li class="nav-item">
            <a class="nav-link <?= $activeNav === 'home' ? 'active' : '' ?>" href="<?= e($basePath) ?>index.php">Beranda</a>
          </li>

          <?php if ($authUser !== null): ?>
            <li class="nav-item">
              <a class="nav-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>" href="<?= e(dashboardUrlForRole($authUser['role'], $basePath)) ?>">
                Dashboard
              </a>
            </li>

            <?php if (in_array($userRole, ['admin', 'pegawai', 'pengurus'], true)): ?>
              <li class="nav-item">
                <a class="nav-link <?= $activeNav === 'pendaftar' ? 'active' : '' ?>" href="<?= e($basePath) ?>pendaftar.php">Data Pendaftar</a>
              </li>
            <?php endif; ?>

            <?php if ($userRole === 'admin'): ?>
              <li class="nav-item">
                <a class="nav-link <?= $activeNav === 'users' ? 'active' : '' ?>" href="<?= e($basePath) ?>admin/users.php">Manajemen User</a>
              </li>
            <?php endif; ?>

            <?php if (in_array($userRole, ['admin', 'pegawai', 'siswa'], true)): ?>
              <li class="nav-item">
                <a class="nav-link <?= $activeNav === 'daftar' ? 'active' : '' ?>" href="<?= e($basePath) ?>daftar.php">Daftar Siswa</a>
              </li>
            <?php endif; ?>

            <li class="nav-item ms-lg-2 mt-2 mt-lg-0 d-flex align-items-center gap-2 flex-wrap">
              <span class="nav-user-pill">
                <span class="nav-user-name"><?= e($authUser['nama_lengkap']) ?></span>
                <?= renderRoleBadge($authUser['role']) ?>
              </span>
              <a class="btn btn-outline-light btn-sm px-3 fw-semibold" href="<?= e($basePath) ?>logout.php">
                Keluar
              </a>
            </li>
          <?php else: ?>
            <li class="nav-item">
              <a class="nav-link <?= $activeNav === 'daftar' ? 'active' : '' ?>" href="<?= e($basePath) ?>daftar.php">Daftar Siswa Baru</a>
            </li>
            <li class="nav-item ms-lg-2 mt-2 mt-lg-0">
              <a class="btn btn-gold btn-sm px-3 py-2 fw-semibold <?= $activeNav === 'login' ? 'active' : '' ?>" href="<?= e($basePath) ?>login.php">
                Masuk / Login
              </a>
            </li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
  </nav>

  <main class="flex-grow-1 py-4">
    <div class="container">
      <?php if ($flash !== null): ?>
        <?php
          $alertClass = match ($flash['type']) {
              'success' => 'alert-success',
              'danger', 'error' => 'alert-danger',
              'warning' => 'alert-warning',
              default => 'alert-info',
          };
        ?>
        <div class="alert <?= $alertClass ?> alert-dismissible fade show shadow-sm border-0 mb-4" role="alert">
          <?= e($flash['message']) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      <?php endif; ?>
