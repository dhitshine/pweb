<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['daftar'])) {
    header('Location: form-daftar.php');
    exit;
}

$nama = trim((string) ($_POST['nama'] ?? ''));
$alamat = trim((string) ($_POST['alamat'] ?? ''));
$jenis_kelamin = trim((string) ($_POST['jenis_kelamin'] ?? ''));
$agama = trim((string) ($_POST['agama'] ?? ''));
$sekolah_asal = trim((string) ($_POST['sekolah_asal'] ?? ''));

$is_valid =
    $nama !== '' &&
    mb_strlen($nama) <= 100 &&
    $alamat !== '' &&
    in_array($jenis_kelamin, ALLOWED_GENDER, true) &&
    in_array($agama, ALLOWED_RELIGION, true) &&
    $sekolah_asal !== '' &&
    mb_strlen($sekolah_asal) <= 100;

if (!$is_valid) {
    header('Location: index.php?status=gagal');
    exit;
}

$sql = 'INSERT INTO calon_siswa (nama, alamat, jenis_kelamin, agama, sekolah_asal) VALUES (?, ?, ?, ?, ?)';
$stmt = mysqli_prepare($db, $sql);

if (!$stmt) {
    header('Location: index.php?status=gagal');
    exit;
}

mysqli_stmt_bind_param($stmt, 'sssss', $nama, $alamat, $jenis_kelamin, $agama, $sekolah_asal);
$executed = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

if ($executed) {
    header('Location: index.php?status=sukses');
} else {
    header('Location: index.php?status=gagal');
}
exit;
