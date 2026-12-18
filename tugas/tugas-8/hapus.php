<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id <= 0) {
    header('Location: index.php?status=gagal');
    exit;
}

try {
    $sql = 'DELETE FROM calon_siswa WHERE id = ?';
    $stmt = $db->prepare($sql);
    $executed = $stmt->execute([$id]);
    $affected = $stmt->rowCount();
} catch (PDOException $e) {
    $executed = false;
    $affected = 0;
}

if ($executed && $affected > 0) {
    header('Location: index.php?status=deleted');
} else {
    header('Location: index.php?status=gagal');
}
exit;
