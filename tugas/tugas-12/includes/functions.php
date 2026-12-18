<?php
/**
 * Fungsi Utilitas, Keamanan, Role Helper, & Manajemen Upload Pas Foto 3x4
 * Portal PPDB Online SMK Cendekia Teknologi Surabaya
 *
 * Penulis : Radhit Akriandra (5025251084)
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    if (function_exists('startSecureSession')) {
        startSecureSession();
    } else {
        session_start();
    }
}

if (!defined('UPLOAD_FOTO_DIR')) {
    define('UPLOAD_FOTO_DIR', __DIR__ . '/../uploads/foto');
}
if (!defined('UPLOAD_FOTO_WEB_PATH')) {
    define('UPLOAD_FOTO_WEB_PATH', 'uploads/foto');
}
if (!defined('UPLOAD_FOTO_MAX_BYTES')) {
    define('UPLOAD_FOTO_MAX_BYTES', 2 * 1024 * 1024); // 2 MB
}

/**
 * Escape string untuk mencegah XSS saat ditampilkan di HTML.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Mengambil atau membuat token CSRF per sesi.
 */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Memverifikasi token CSRF dari permintaan POST secara timing-safe.
 */
function verifyCsrfToken(?string $token): bool
{
    if ($token === null || $token === '' || empty($_SESSION['csrf_token'])) {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Menyimpan pesan notifikasi sementara (flash message) di sesi.
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Mengambil lalu menghapus flash message dari sesi.
 *
 * @return array{type: string, message: string}|null
 */
function getFlash(): ?array
{
    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return [
        'type'    => (string) ($flash['type'] ?? 'info'),
        'message' => (string) ($flash['message'] ?? ''),
    ];
}

/**
 * Daftar role sistem yang valid.
 *
 * @return list<string>
 */
function getRoleOptions(): array
{
    return ['admin', 'pegawai', 'pengurus', 'siswa'];
}

/**
 * Label bahasa Indonesia yang ramah untuk setiap role.
 */
function roleLabel(string $role): string
{
    return match ($role) {
        'admin'    => 'Admin',
        'pegawai'  => 'Pegawai / Staff',
        'pengurus' => 'Pengurus',
        'siswa'    => 'Siswa',
        default    => ucfirst($role),
    };
}

/**
 * Merender lencana (badge) HTML untuk role pengguna.
 */
function renderRoleBadge(string $role): string
{
    $class = match ($role) {
        'admin'    => 'badge-role badge-role-admin',
        'pegawai'  => 'badge-role badge-role-pegawai',
        'pengurus' => 'badge-role badge-role-pengurus',
        'siswa'    => 'badge-role badge-role-siswa',
        default    => 'badge-role badge-role-siswa',
    };

    return '<span class="' . $class . '">' . e(roleLabel($role)) . '</span>';
}

/**
 * Menghasilkan nomor registrasi unik berformat PPDB-YYYY-XXXX.
 */
function generateNoRegistrasi(PDO $db): string
{
    $year = date('Y');
    $prefix = "PPDB-{$year}-";

    $stmt = $db->prepare(
        'SELECT no_registrasi FROM calon_siswa WHERE no_registrasi LIKE :prefix ORDER BY id DESC LIMIT 1'
    );
    $stmt->execute([':prefix' => $prefix . '%']);
    $last = $stmt->fetchColumn();

    $nextSeq = 1;
    if (is_string($last) && preg_match('/^PPDB-\d{4}-(\d+)$/', $last, $matches)) {
        $nextSeq = ((int) $matches[1]) + 1;
    }

    return sprintf('%s%04d', $prefix, $nextSeq);
}

/**
 * Daftar pilihan agama standar.
 *
 * @return list<string>
 */
function getAgamaOptions(): array
{
    return ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'];
}

/**
 * Daftar status verifikasi yang valid.
 *
 * @return list<string>
 */
function getStatusOptions(): array
{
    return ['Menunggu', 'Diterima', 'Ditolak'];
}

/**
 * Mengembalikan kelas CSS lencana status verifikasi.
 */
function statusBadgeClass(string $status): string
{
    return match ($status) {
        'Diterima' => 'badge-status badge-status-diterima',
        'Ditolak'  => 'badge-status badge-status-ditolak',
        default    => 'badge-status badge-status-menunggu',
    };
}

/**
 * Merender HTML badge status verifikasi.
 */
function renderStatusBadge(string $status): string
{
    $class = statusBadgeClass($status);
    return '<span class="' . $class . '">' . e($status) . '</span>';
}

/**
 * Mengambil inisial maksimal 2 huruf dari nama lengkap untuk fallback pas foto.
 */
function getInitials(string $namaLengkap): string
{
    $trimmed = trim($namaLengkap);
    if ($trimmed === '') {
        return '?';
    }

    $parts = preg_split('/\s+/', $trimmed) ?: [];
    if (count($parts) === 1) {
        return mb_strtoupper(mb_substr($parts[0], 0, 2));
    }

    $first = mb_substr($parts[0], 0, 1);
    $last = mb_substr($parts[count($parts) - 1], 0, 1);

    return mb_strtoupper($first . $last);
}

/**
 * Memformat tanggal YYYY-MM-DD menjadi format Indonesia (mis. 14 Maret 2010).
 */
function formatTanggalIndo(?string $date): string
{
    if ($date === null || trim($date) === '') {
        return '-';
    }

    $bulan = [
        1  => 'Januari',
        2  => 'Februari',
        3  => 'Maret',
        4  => 'April',
        5  => 'Mei',
        6  => 'Juni',
        7  => 'Juli',
        8  => 'Agustus',
        9  => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    $dt = DateTimeImmutable::createFromFormat('Y-m-d', substr(trim($date), 0, 10));
    if (!$dt) {
        return $date;
    }

    $m = (int) $dt->format('n');
    return $dt->format('j') . ' ' . ($bulan[$m] ?? $dt->format('F')) . ' ' . $dt->format('Y');
}

/**
 * Mengambil seluruh data kompetensi keahlian dari tabel `jurusan`.
 *
 * @return list<array<string, mixed>>
 */
function getAllJurusan(PDO $db): array
{
    $stmt = $db->query('SELECT id, kode_jurusan, nama_jurusan, kuota, deskripsi FROM jurusan ORDER BY id ASC');
    return $stmt->fetchAll();
}

/**
 * Menghapus berkas pas foto secara aman di dalam direktori uploads/foto/.
 */
function deletePasFoto(?string $filename): void
{
    if ($filename === null || trim($filename) === '') {
        return;
    }

    $safeName = basename($filename);
    if ($safeName === '' || $safeName === '.' || $safeName === '..') {
        return;
    }

    $fullPath = UPLOAD_FOTO_DIR . DIRECTORY_SEPARATOR . $safeName;
    if (file_exists($fullPath) && is_file($fullPath)) {
        @unlink($fullPath);
    }
}

/**
 * Mengembalikan URL relatif pas foto (uploads/foto/<nama>) jika berkas fisik tersedia.
 */
function getPasFotoUrl(?string $filename, string $basePath = ''): ?string
{
    if ($filename === null || trim($filename) === '') {
        return null;
    }

    $safeName = basename($filename);
    if ($safeName === '' || $safeName === '.' || $safeName === '..') {
        return null;
    }

    $fullPath = UPLOAD_FOTO_DIR . DIRECTORY_SEPARATOR . $safeName;
    if (!file_exists($fullPath) || !is_file($fullPath)) {
        return null;
    }

    return $basePath . UPLOAD_FOTO_WEB_PATH . '/' . $safeName;
}

/**
 * Memvalidasi dan menyimpan unggahan pas foto 3x4 (JPG/PNG, maks. 2 MB).
 *
 * @param array<string, mixed> $file    Elemen $_FILES['pas_foto']
 * @param string|null          $oldFile Nama berkas lama untuk dihapus via unlink() bila diganti
 * @return array{uploaded: bool, filename: ?string, error: ?string}
 */
function uploadPasFoto(array $file, ?string $oldFile = null): array
{
    $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($errorCode === UPLOAD_ERR_NO_FILE) {
        return [
            'uploaded' => false,
            'filename' => $oldFile,
            'error'    => null,
        ];
    }

    if ($errorCode !== UPLOAD_ERR_OK) {
        $message = match ($errorCode) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran berkas pas foto melebihi batas maksimal 2 MB.',
            UPLOAD_ERR_PARTIAL                        => 'Unggahan pas foto terputus. Silakan coba kembali.',
            UPLOAD_ERR_NO_TMP_DIR                     => 'Direktori sementara server tidak tersedia.',
            UPLOAD_ERR_CANT_WRITE                     => 'Server gagal menulis berkas pas foto ke disk.',
            UPLOAD_ERR_EXTENSION                      => 'Unggahan berkas dihentikan oleh ekstensi PHP.',
            default                                   => 'Terjadi kesalahan saat mengunggah pas foto (kode: ' . $errorCode . ').',
        };

        return [
            'uploaded' => false,
            'filename' => $oldFile,
            'error'    => $message,
        ];
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    $fileSize = (int) ($file['size'] ?? 0);

    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return [
            'uploaded' => false,
            'filename' => $oldFile,
            'error'    => 'Berkas unggahan tidak valid.',
        ];
    }

    if ($fileSize <= 0 || $fileSize > UPLOAD_FOTO_MAX_BYTES) {
        return [
            'uploaded' => false,
            'filename' => $oldFile,
            'error'    => 'Ukuran pas foto maksimal 2 MB dan tidak boleh kosong.',
        ];
    }

    // Validasi tipe MIME asli menggunakan finfo_file()
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $detectedMime = $finfo !== false ? (string) finfo_file($finfo, $tmpPath) : '';
    if ($finfo !== false) {
        finfo_close($finfo);
    }

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
    ];

    if (!isset($allowedMimes[$detectedMime])) {
        return [
            'uploaded' => false,
            'filename' => $oldFile,
            'error'    => 'Format pas foto tidak didukung. Hanya gambar JPG/JPEG atau PNG yang diizinkan.',
        ];
    }

    // Validasi ganda struktur gambar menggunakan getimagesize()
    $imageInfo = @getimagesize($tmpPath);
    if (
        $imageInfo === false
        || !isset($imageInfo['mime'], $allowedMimes[$imageInfo['mime']])
        || ($imageInfo[0] ?? 0) <= 0
        || ($imageInfo[1] ?? 0) <= 0
    ) {
        return [
            'uploaded' => false,
            'filename' => $oldFile,
            'error'    => 'Berkas yang diunggah bukan gambar JPG/PNG yang valid atau rusak.',
        ];
    }

    if (!is_dir(UPLOAD_FOTO_DIR) && !@mkdir(UPLOAD_FOTO_DIR, 0755, true)) {
        return [
            'uploaded' => false,
            'filename' => $oldFile,
            'error'    => 'Direktori penyimpanan pas foto tidak dapat dibuat.',
        ];
    }

    $ext = $allowedMimes[$detectedMime];
    $newFilename = sprintf('foto_%d_%s.%s', time(), bin2hex(random_bytes(8)), $ext);
    $destPath = UPLOAD_FOTO_DIR . DIRECTORY_SEPARATOR . $newFilename;

    if (!move_uploaded_file($tmpPath, $destPath)) {
        return [
            'uploaded' => false,
            'filename' => $oldFile,
            'error'    => 'Gagal memindahkan berkas pas foto ke folder penyimpanan.',
        ];
    }

    if ($oldFile !== null && $oldFile !== '' && basename($oldFile) !== $newFilename) {
        deletePasFoto($oldFile);
    }

    return [
        'uploaded' => true,
        'filename' => $newFilename,
        'error'    => null,
    ];
}

/**
 * Memvalidasi input formulir pendaftaran / edit calon siswa.
 *
 * @param array<string, mixed> $input
 * @return array{data: array<string, mixed>, errors: array<string, string>}
 */
function validateCalonSiswaInput(array $input, PDO $db, ?int $ignoreId = null, bool $includeVerifikasi = false): array
{
    $data = [
        'nama_lengkap'       => trim((string) ($input['nama_lengkap'] ?? '')),
        'nisn'               => preg_replace('/\s+/', '', (string) ($input['nisn'] ?? '')) ?? '',
        'jenis_kelamin'      => trim((string) ($input['jenis_kelamin'] ?? '')),
        'tempat_lahir'       => trim((string) ($input['tempat_lahir'] ?? '')),
        'tanggal_lahir'      => trim((string) ($input['tanggal_lahir'] ?? '')),
        'agama'              => trim((string) ($input['agama'] ?? '')),
        'alamat'             => trim((string) ($input['alamat'] ?? '')),
        'no_hp'              => preg_replace('/\s+/', '', (string) ($input['no_hp'] ?? '')) ?? '',
        'email'              => trim((string) ($input['email'] ?? '')),
        'sekolah_asal'       => trim((string) ($input['sekolah_asal'] ?? '')),
        'nilai_rata_rata'    => str_replace(',', '.', trim((string) ($input['nilai_rata_rata'] ?? ''))),
        'jurusan_id'         => (int) ($input['jurusan_id'] ?? 0),
        'status_verifikasi'  => trim((string) ($input['status_verifikasi'] ?? 'Menunggu')),
        'catatan_verifikasi' => trim((string) ($input['catatan_verifikasi'] ?? '')),
    ];

    $errors = [];

    if ($data['nama_lengkap'] === '' || mb_strlen($data['nama_lengkap']) < 3) {
        $errors['nama_lengkap'] = 'Nama lengkap wajib diisi minimal 3 karakter.';
    } elseif (mb_strlen($data['nama_lengkap']) > 120) {
        $errors['nama_lengkap'] = 'Nama lengkap maksimal 120 karakter.';
    }

    if (!preg_match('/^\d{10}$/', $data['nisn'])) {
        $errors['nisn'] = 'NISN harus terdiri dari tepat 10 digit angka.';
    } else {
        $sql = 'SELECT id FROM calon_siswa WHERE nisn = :nisn';
        $params = [':nisn' => $data['nisn']];
        if ($ignoreId !== null) {
            $sql .= ' AND id <> :ignore_id';
            $params[':ignore_id'] = $ignoreId;
        }
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        if ($stmt->fetchColumn() !== false) {
            $errors['nisn'] = 'NISN tersebut sudah terdaftar dalam sistem PPDB.';
        }
    }

    if (!in_array($data['jenis_kelamin'], ['Laki-laki', 'Perempuan'], true)) {
        $errors['jenis_kelamin'] = 'Pilih jenis kelamin yang valid.';
    }

    if ($data['tempat_lahir'] === '' || mb_strlen($data['tempat_lahir']) > 60) {
        $errors['tempat_lahir'] = 'Tempat lahir wajib diisi (maksimal 60 karakter).';
    }

    $dateObj = DateTimeImmutable::createFromFormat('Y-m-d', $data['tanggal_lahir']);
    if (!$dateObj || $dateObj->format('Y-m-d') !== $data['tanggal_lahir']) {
        $errors['tanggal_lahir'] = 'Tanggal lahir tidak valid.';
    } elseif ($dateObj > new DateTimeImmutable('today')) {
        $errors['tanggal_lahir'] = 'Tanggal lahir tidak boleh melebihi hari ini.';
    }

    if (!in_array($data['agama'], getAgamaOptions(), true)) {
        $errors['agama'] = 'Pilih agama yang valid.';
    }

    if ($data['alamat'] === '' || mb_strlen($data['alamat']) < 10) {
        $errors['alamat'] = 'Alamat lengkap wajib diisi minimal 10 karakter.';
    }

    if (!preg_match('/^(\+62|62|0)8[0-9]{7,13}$/', $data['no_hp'])) {
        $errors['no_hp'] = 'Format nomor HP tidak valid (contoh: 081234567890).';
    }

    if ($data['email'] === '' || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Alamat email tidak valid.';
    }

    if ($data['sekolah_asal'] === '' || mb_strlen($data['sekolah_asal']) < 3) {
        $errors['sekolah_asal'] = 'Nama sekolah asal wajib diisi.';
    }

    if ($data['nilai_rata_rata'] === '' || !is_numeric($data['nilai_rata_rata'])) {
        $errors['nilai_rata_rata'] = 'Nilai rata-rata rapor harus berupa angka.';
    } else {
        $nilai = (float) $data['nilai_rata_rata'];
        if ($nilai < 0.0 || $nilai > 100.0) {
            $errors['nilai_rata_rata'] = 'Nilai rata-rata harus berada di rentang 0.00 sampai 100.00.';
        } else {
            $data['nilai_rata_rata'] = number_format($nilai, 2, '.', '');
        }
    }

    if ($data['jurusan_id'] <= 0) {
        $errors['jurusan_id'] = 'Silakan pilih kompetensi keahlian (jurusan).';
    } else {
        $stmt = $db->prepare('SELECT id FROM jurusan WHERE id = :id');
        $stmt->execute([':id' => $data['jurusan_id']]);
        if ($stmt->fetchColumn() === false) {
            $errors['jurusan_id'] = 'Jurusan yang dipilih tidak ditemukan.';
        }
    }

    if ($includeVerifikasi) {
        if (!in_array($data['status_verifikasi'], getStatusOptions(), true)) {
            $errors['status_verifikasi'] = 'Status verifikasi tidak valid.';
        }
    } else {
        $data['status_verifikasi'] = 'Menunggu';
        $data['catatan_verifikasi'] = '';
    }

    return [
        'data'   => $data,
        'errors' => $errors,
    ];
}

/**
 * Mengalihkan permintaan ke URL tujuan dan menghentikan eksekusi skrip.
 */
function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}
