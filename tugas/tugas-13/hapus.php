<?php
/**
 * Handler Penghapusan Data Pendaftar + Berkas Pas Foto (DELETE — Khusus Admin, POST + CSRF)
 * SMK Cendekia Teknologi Surabaya
 *
 * Penulis : Radhit Akriandra (5025251084)
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth_guard.php';

requireRole(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    setFlash('danger', 'Permintaan penghapusan tidak diizinkan melalui metode GET.');
    redirect('pendaftar.php');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('danger', 'Token keamanan (CSRF) tidak valid. Penghapusan dibatalkan.');
    redirect('pendaftar.php');
}

$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0) {
    setFlash('danger', 'ID pendaftar tidak valid.');
    redirect('pendaftar.php');
}

try {
    $db = getDB();

    $findStmt = $db->prepare('SELECT no_registrasi, nama_lengkap, pas_foto FROM calon_siswa WHERE id = :id LIMIT 1');
    $findStmt->execute([':id' => $id]);
    $target = $findStmt->fetch();

    if (!$target) {
        setFlash('warning', 'Data pendaftar yang diminta tidak ditemukan atau sudah dihapus.');
        redirect('pendaftar.php');
    }

    $delStmt = $db->prepare('DELETE FROM calon_siswa WHERE id = :id');
    $delStmt->execute([':id' => $id]);

    deletePasFoto($target['pas_foto'] ?? null);

    setFlash(
        'success',
        'Data pendaftar ' . $target['no_registrasi'] . ' (' . $target['nama_lengkap'] . ') beserta berkas pas fotonya berhasil dihapus.'
    );
} catch (PDOException $e) {
    setFlash('danger', 'Gagal menghapus data pendaftar: ' . $e->getMessage());
}

redirect('pendaftar.php');
