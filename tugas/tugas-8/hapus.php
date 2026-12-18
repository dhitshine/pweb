<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id <= 0) {
    header('Location: index.php?status=gagal');
    exit;
}

$sql = 'DELETE FROM calon_siswa WHERE id = ?';
$stmt = mysqli_prepare($db, $sql);

if (!$stmt) {
    header('Location: index.php?status=gagal');
    exit;
}

mysqli_stmt_bind_param($stmt, 'i', $id);
$executed = mysqli_stmt_execute($stmt);
$affected = mysqli_stmt_affected_rows($stmt);
mysqli_stmt_close($stmt);

if ($executed && $affected > 0) {
    header('Location: index.php?status=deleted');
} else {
    header('Location: index.php?status=gagal');
}
exit;
