<?php
/**
 * Header & Navigasi Bersama — Portal PPDB Online
 * SMK Cendekia Teknologi Surabaya
 */

declare(strict_types=1);

$pageTitle = isset($pageTitle) && is_string($pageTitle)
    ? $pageTitle . ' — PPDB SMK Cendekia Teknologi Surabaya'
    : 'PPDB Online — SMK Cendekia Teknologi Surabaya';

$activeNav = $activeNav ?? 'home';
$flash = getFlash();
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
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="d-flex flex-column min-vh-100">
  <nav class="navbar navbar-expand-lg navbar-cendekia sticky-top">
    <div class="container">
      <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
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
            <a class="nav-link <?= $activeNav === 'home' ? 'active' : '' ?>" href="index.php">Beranda</a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $activeNav === 'pendaftar' ? 'active' : '' ?>" href="pendaftar.php">Data Pendaftar</a>
          </li>
          <li class="nav-item ms-lg-2 mt-2 mt-lg-0">
            <a class="btn btn-gold btn-sm px-3 py-2 fw-semibold <?= $activeNav === 'daftar' ? 'active' : '' ?>" href="daftar.php">
              + Daftar Siswa Baru
            </a>
          </li>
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
