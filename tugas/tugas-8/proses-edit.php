<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['simpan'])) {
    header('Location: list-siswa.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$nama = trim((string) ($_POST['nama'] ?? ''));
$alamat = trim((string) ($_POST['alamat'] ?? ''));
$jenis_kelamin = trim((string) ($_POST['jenis_kelamin'] ?? ''));
$agama = trim((string) ($_POST['agama'] ?? ''));
$sekolah_asal = trim((string) ($_POST['sekolah_asal'] ?? ''));

$is_valid =
    $id !== false &&
    $id !== null &&
    $id > 0 &&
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

$sql = 'UPDATE calon_siswa
        SET nama = ?, alamat = ?, jenis_kelamin = ?, agama = ?, sekolah_asal = ?
        WHERE id = ?';

$stmt = mysqli_prepare($db, $sql);
if (!$stmt) {
    header('Location: index.php?status=gagal');
    exit;
}

mysqli_stmt_bind_param($stmt, 'sssssi', $nama, $alamat, $jenis_kelamin, $agama, $sekolah_asal, $id);
$executed = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

if ($executed) {
    header('Location: index.php?status=updated');
} else {
    header('Location: index.php?status=gagal');
}
exit;
