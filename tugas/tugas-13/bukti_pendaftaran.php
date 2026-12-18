<?php
/**
 * Generator PDF Bukti Pendaftaran Peserta Didik Baru (A4 Portrait)
 * Menggunakan Library FPDF dengan Identitas Visual SMK Cendekia Teknologi Surabaya
 *
 * Hak Akses : Admin, Pegawai, Pengurus, Siswa (khusus data milik sendiri)
 * Parameter : ?id=<int>&mode=preview|download
 * Penulis   : Radhit Akriandra (5025251084)
 */

declare(strict_types=1);

ob_start();
date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth_guard.php';
require_once __DIR__ . '/fpdf/fpdf.php';

requireRole(['admin', 'pegawai', 'pengurus', 'siswa']);

$authUser = currentUser();
$isSiswa = ($authUser['role'] === 'siswa');
$backUrl = $isSiswa ? 'dashboard_siswa.php' : 'pendaftar.php';

/**
 * Konversi UTF-8 ke ISO-8859-1 agar aman untuk core font FPDF.
 */
function buktiPdfText(?string $text): string
{
    $value = trim((string) ($text ?? ''));
    if ($value === '') {
        return '-';
    }

    $normalized = preg_replace('/\s+/u', ' ', $value) ?? $value;
    if (function_exists('iconv')) {
        $converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $normalized);
        if ($converted !== false) {
            return $converted;
        }
    }

    return $normalized;
}

/**
 * Mengembalikan path absolut foto 3x4 jika file ada dan valid (JPG/PNG untuk FPDF).
 */
function resolveValidPhotoPath(?string $filename): ?string
{
    if ($filename === null || trim($filename) === '') {
        return null;
    }

    $safeName = basename($filename);
    $fullPath = __DIR__ . '/uploads/foto/' . $safeName;
    if (!is_file($fullPath) || !is_readable($fullPath)) {
        return null;
    }

    $info = @getimagesize($fullPath);
    if ($info === false) {
        return null;
    }

    $mime = $info['mime'] ?? '';
    if (!in_array($mime, ['image/jpeg', 'image/png'], true)) {
        return null;
    }

    return $fullPath;
}

/**
 * Subclass FPDF Khusus Bukti Pendaftaran Individu (A4 Portrait).
 * Palet Institusional: Deep Forest Green (20, 69, 61) & Warm Gold (196, 139, 40).
 */
class BuktiPendaftaranPDF extends FPDF
{
    public string $printedAt = '';

    public function Header()
    {
        $leftX = 15.0;
        $usableW = 180.0; // A4 Portrait 210mm - 15mm kiri - 15mm kanan

        // Pita aksen atas
        $this->SetFillColor(20, 69, 61);
        $this->Rect(0, 0, 210, 4.5, 'F');
        $this->SetFillColor(196, 139, 40);
        $this->Rect(0, 4.5, 210, 1.2, 'F');

        // Kop surat instansi
        $this->SetY(10);
        $this->SetTextColor(20, 69, 61);
        $this->SetFont('Helvetica', 'B', 10);
        $this->Cell(0, 5, buktiPdfText('YAYASAN PENDIDIKAN CENDEKIA TEKNOLOGI'), 0, 1, 'C');

        $this->SetFont('Helvetica', 'B', 15);
        $this->Cell(0, 7, buktiPdfText('SMK CENDEKIA TEKNOLOGI SURABAYA'), 0, 1, 'C');

        $this->SetTextColor(75, 85, 99);
        $this->SetFont('Helvetica', '', 8.5);
        $this->Cell(
            0,
            4.5,
            buktiPdfText('Jl. Teknologi Raya No. 45, Sukolilo, Surabaya, Jawa Timur 60111 | Telp. (031) 594-8210'),
            0,
            1,
            'C'
        );
        $this->Cell(
            0,
            4.5,
            buktiPdfText('Email: ppdb@smkcendekiateknologi.sch.id | Laman: https://ppdb.smkcendekiateknologi.sch.id'),
            0,
            1,
            'C'
        );

        // Garis pemisah ganda
        $lineY = $this->GetY() + 2.5;
        $this->SetDrawColor(20, 69, 61);
        $this->SetLineWidth(0.8);
        $this->Line($leftX, $lineY, $leftX + $usableW, $lineY);
        $this->SetDrawColor(196, 139, 40);
        $this->SetLineWidth(0.35);
        $this->Line($leftX, $lineY + 1.3, $leftX + $usableW, $lineY + 1.3);

        // Judul Dokumen
        $this->SetY($lineY + 5);
        $this->SetTextColor(20, 69, 61);
        $this->SetFont('Helvetica', 'B', 12.5);
        $this->Cell(0, 6.5, buktiPdfText('BUKTI PENDAFTARAN PESERTA DIDIK BARU (PPDB)'), 0, 1, 'C');

        $this->SetTextColor(100, 116, 139);
        $this->SetFont('Helvetica', '', 9);
        $this->Cell(0, 5, buktiPdfText('Tahun Ajaran 2026/2027 - Panitia Penerimaan Peserta Didik Baru'), 0, 1, 'C');
        $this->Ln(4);
    }

    public function Footer()
    {
        $this->SetY(-16);
        $this->SetDrawColor(200, 210, 206);
        $this->SetLineWidth(0.25);
        $this->Line(15, $this->GetY(), 195, $this->GetY());

        $this->Ln(2);
        $this->SetFont('Helvetica', 'I', 8);
        $this->SetTextColor(100, 116, 139);
        $this->Cell(120, 5, buktiPdfText('Dokumen ini dicetak dari Sistem PPDB Online SMK Cendekia Teknologi | ' . $this->printedAt), 0, 0, 'L');
        $this->Cell(60, 5, buktiPdfText('Halaman ' . $this->PageNo() . ' dari {nb}'), 0, 0, 'R');
    }
}

$id = (int) ($_GET['id'] ?? 0);
$mode = strtolower(trim((string) ($_GET['mode'] ?? 'preview')));
$outputDest = ($mode === 'download') ? 'D' : 'I';

$record = null;

try {
    $db = getDB();

    if ($id > 0) {
        $stmt = $db->prepare('
            SELECT c.*, j.kode_jurusan, j.nama_jurusan
            FROM calon_siswa c
            INNER JOIN jurusan j ON j.id = c.jurusan_id
            WHERE c.id = :id
            LIMIT 1
        ');
        $stmt->execute([':id' => $id]);
        $record = $stmt->fetch() ?: null;
    } elseif ($isSiswa) {
        // Jika role siswa membuka tanpa parameter id, ambil data pendaftarannya sendiri
        $stmt = $db->prepare('
            SELECT c.*, j.kode_jurusan, j.nama_jurusan
            FROM calon_siswa c
            INNER JOIN jurusan j ON j.id = c.jurusan_id
            WHERE c.user_id = :uid
            ORDER BY c.created_at DESC, c.id DESC
            LIMIT 1
        ');
        $stmt->execute([':uid' => (int) $authUser['id']]);
        $record = $stmt->fetch() ?: null;
    }
} catch (PDOException $e) {
    ob_end_clean();
    setFlash('danger', 'Gagal mengambil data pendaftaran untuk PDF: ' . $e->getMessage());
    redirect($backUrl);
}

if ($record === null) {
    ob_end_clean();
    setFlash('danger', 'Data calon siswa tidak ditemukan untuk dicetak.');
    redirect($backUrl);
}

// Proteksi kepemilikan: role siswa hanya boleh mencetak bukti pendaftaran miliknya sendiri
if ($isSiswa && (int) ($record['user_id'] ?? 0) !== (int) $authUser['id']) {
    ob_end_clean();
    renderForbiddenPage('', 'Anda hanya diperbolehkan mencetak bukti pendaftaran milik akun Anda sendiri.');
}

$status = (string) ($record['status_verifikasi'] ?? 'Menunggu');
$statusColors = [
    'Diterima' => ['bg' => [220, 252, 231], 'text' => [21, 128, 61],  'border' => [134, 239, 172]],
    'Ditolak'  => ['bg' => [254, 226, 226], 'text' => [185, 28, 28],  'border' => [252, 165, 165]],
    'Menunggu' => ['bg' => [254, 243, 199], 'text' => [180, 83, 9],   'border' => [252, 211, 77]],
];
$badgeStyle = $statusColors[$status] ?? $statusColors['Menunggu'];

$printedAt = date('d/m/Y H:i') . ' WIB';
$tglDaftar = !empty($record['created_at']) ? date('d/m/Y H:i', strtotime((string) $record['created_at'])) . ' WIB' : '-';
$ttl = trim((string) ($record['tempat_lahir'] ?? '')) . ', ' . formatTanggalIndo($record['tanggal_lahir'] ?? null);
$jurusanLabel = '[' . (string) $record['kode_jurusan'] . '] ' . (string) $record['nama_jurusan'];
$nilaiLabel = number_format((float) ($record['nilai_rata_rata'] ?? 0), 2, ',', '.');
$photoPath = resolveValidPhotoPath($record['pas_foto'] ?? null);

$pdf = new BuktiPendaftaranPDF('P', 'mm', 'A4');
$pdf->printedAt = $printedAt;
$pdf->AliasNbPages();
$pdf->SetMargins(15, 12, 15);
$pdf->SetAutoPageBreak(true, 20);
$pdf->SetTitle('Bukti Pendaftaran - ' . (string) $record['no_registrasi']);
$pdf->SetAuthor('SMK Cendekia Teknologi Surabaya');
$pdf->AddPage();

// Kotak Nomor Registrasi & Status Verifikasi + Area Pas Foto 3x4 di Kanan
$topBlockY = $pdf->GetY();

// Panel Ringkasan Kiri (lebar 142mm)
$pdf->SetFillColor(247, 246, 241);
$pdf->SetDrawColor(20, 69, 61);
$pdf->SetLineWidth(0.35);
$pdf->Rect(15, $topBlockY, 142, 42, 'DF');

$pdf->SetXY(20, $topBlockY + 4);
$pdf->SetFont('Helvetica', 'B', 8.5);
$pdf->SetTextColor(100, 116, 139);
$pdf->Cell(132, 4.5, buktiPdfText('NOMOR REGISTRASI PESERTA'), 0, 1, 'L');

$pdf->SetX(20);
$pdf->SetFont('Courier', 'B', 16);
$pdf->SetTextColor(20, 69, 61);
$pdf->Cell(132, 8.5, buktiPdfText((string) $record['no_registrasi']), 0, 1, 'L');

$pdf->SetX(20);
$pdf->SetFont('Helvetica', 'B', 11);
$pdf->SetTextColor(15, 23, 42);
$pdf->Cell(132, 6, buktiPdfText((string) $record['nama_lengkap']), 0, 1, 'L');

$pdf->SetX(20);
$pdf->SetFont('Helvetica', '', 9);
$pdf->SetTextColor(71, 85, 105);
$pdf->Cell(132, 5, buktiPdfText('NISN: ' . (string) $record['nisn'] . '  |  Jurusan: ' . $jurusanLabel), 0, 1, 'L');

// Pill Status Verifikasi di dalam panel kiri
$pdf->SetXY(20, $topBlockY + 31);
$pdf->SetFillColor($badgeStyle['bg'][0], $badgeStyle['bg'][1], $badgeStyle['bg'][2]);
$pdf->SetDrawColor($badgeStyle['border'][0], $badgeStyle['border'][1], $badgeStyle['border'][2]);
$pdf->SetTextColor($badgeStyle['text'][0], $badgeStyle['text'][1], $badgeStyle['text'][2]);
$pdf->SetFont('Helvetica', 'B', 9);
$pdf->Cell(58, 7, buktiPdfText('STATUS: ' . strtoupper($status)), 1, 0, 'C', true);

$pdf->SetXY(82, $topBlockY + 32);
$pdf->SetFont('Helvetica', '', 8.5);
$pdf->SetTextColor(100, 116, 139);
$pdf->Cell(72, 5, buktiPdfText('Terdaftar: ' . $tglDaftar), 0, 0, 'R');

// Bingkai Pas Foto 3x4 di Kanan (30mm x 40mm, dengan bingkai luar 32mm x 42mm)
$photoBoxX = 163.0;
$photoBoxY = $topBlockY;
$pdf->SetFillColor(255, 255, 255);
$pdf->SetDrawColor(196, 139, 40);
$pdf->SetLineWidth(0.45);
$pdf->Rect($photoBoxX, $photoBoxY, 32, 42, 'DF');

if ($photoPath !== null) {
    $pdf->Image($photoPath, $photoBoxX + 1, $photoBoxY + 1, 30, 40);
} else {
    $pdf->SetFillColor(247, 246, 241);
    $pdf->Rect($photoBoxX + 1, $photoBoxY + 1, 30, 40, 'F');
    $pdf->SetXY($photoBoxX + 1, $photoBoxY + 16);
    $pdf->SetFont('Helvetica', 'B', 8.5);
    $pdf->SetTextColor(100, 116, 139);
    $pdf->Cell(30, 4.5, buktiPdfText('PAS FOTO'), 0, 2, 'C');
    $pdf->SetFont('Helvetica', '', 8);
    $pdf->Cell(30, 4.5, buktiPdfText('3 x 4 cm'), 0, 0, 'C');
}

// Tabel Biodata & Pilihan Akademik
$pdf->SetY($topBlockY + 48);

$pdf->SetFillColor(20, 69, 61);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('Helvetica', 'B', 9.5);
$pdf->Cell(180, 7.5, buktiPdfText('  A. IDENTITAS CALON PESERTA DIDIK & DATA AKADEMIK'), 0, 1, 'L', true);

$rows = [
    ['Nomor Registrasi',      (string) $record['no_registrasi']],
    ['Nama Lengkap',          (string) $record['nama_lengkap']],
    ['NISN',                  (string) $record['nisn']],
    ['Jenis Kelamin',         (string) $record['jenis_kelamin']],
    ['Tempat, Tanggal Lahir', $ttl],
    ['Agama',                 (string) $record['agama']],
    ['Alamat Lengkap',        (string) $record['alamat']],
    ['No. Handphone / WA',    (string) $record['no_hp']],
    ['Alamat Email',          (string) $record['email']],
    ['Sekolah Asal (SMP/MTs)',(string) $record['sekolah_asal']],
    ['Nilai Rata-rata Rapor', $nilaiLabel],
    ['Kompetensi Keahlian',   $jurusanLabel],
    ['Status Verifikasi',     $status],
    ['Catatan Verifikasi',    !empty($record['catatan_verifikasi']) ? (string) $record['catatan_verifikasi'] : 'Belum ada catatan tambahan dari panitia.'],
    ['Tanggal Pendaftaran',   $tglDaftar],
];

$labelW = 54.0;
$colonW = 5.0;
$valW = 121.0;

$pdf->SetDrawColor(218, 224, 221);
$pdf->SetLineWidth(0.2);

foreach ($rows as $idx => [$label, $val]) {
    $isAlt = ($idx % 2 === 1);
    $fillRgb = $isAlt ? [249, 250, 248] : [255, 255, 255];

    $startX = 15.0;
    $startY = $pdf->GetY();

    // Hitung tinggi MultiCell untuk nilai panjang (alamat / catatan)
    $cleanVal = buktiPdfText($val);
    $pdf->SetFont('Helvetica', '', 9);
    $valLines = max(1, (int) ceil(($pdf->GetStringWidth($cleanVal) + 4) / ($valW - 4)));
    $rowH = max(6.8, $valLines * 5.2 + 1.6);

    $pdf->SetFillColor($fillRgb[0], $fillRgb[1], $fillRgb[2]);
    $pdf->Rect($startX, $startY, 180.0, $rowH, 'DF');

    $pdf->SetXY($startX + 2.5, $startY + 1.0);
    $pdf->SetFont('Helvetica', 'B', 8.8);
    $pdf->SetTextColor(20, 69, 61);
    $pdf->Cell($labelW - 2.5, 5.2, buktiPdfText($label), 0, 0, 'L');

    $pdf->SetFont('Helvetica', 'B', 8.8);
    $pdf->Cell($colonW, 5.2, ':', 0, 0, 'C');

    $pdf->SetFont('Helvetica', '', 9);
    $pdf->SetTextColor(30, 41, 59);
    $pdf->MultiCell($valW - 2.5, 5.2, $cleanVal, 0, 'L');

    $pdf->SetY($startY + $rowH);
}

// Kotak Petunjuk Verifikasi
$pdf->Ln(5);
$infoY = $pdf->GetY();
$pdf->SetFillColor(247, 246, 241);
$pdf->SetDrawColor(196, 139, 40);
$pdf->SetLineWidth(0.3);
$pdf->Rect(15, $infoY, 180, 22, 'DF');

$pdf->SetXY(19, $infoY + 2.5);
$pdf->SetFont('Helvetica', 'B', 8.8);
$pdf->SetTextColor(20, 69, 61);
$pdf->Cell(172, 5, buktiPdfText('CATATAN PENTING UNTUK CALON PESERTA DIDIK:'), 0, 1, 'L');

$pdf->SetX(19);
$pdf->SetFont('Helvetica', '', 8.2);
$pdf->SetTextColor(71, 85, 105);
$pdf->MultiCell(
    172,
    4.2,
    buktiPdfText(
        "1. Simpan bukti pendaftaran ini sebagai syarat daftar ulang dan verifikasi berkas fisik di SMK Cendekia Teknologi Surabaya.\n"
        . "2. Bawa fotokopi ijazah/SKL, rapor semester 1-5, Kartu Keluarga, serta pas foto 3x4 terbaru (2 lembar) saat verifikasi.\n"
        . "3. Pantau pembaruan status verifikasi secara berkala melalui Portal Siswa PPDB Online menggunakan akun terdaftar."
    ),
    0,
    'L'
);

// Blok Tanda Tangan Calon Siswa & Panitia PPDB
$pdf->SetY($infoY + 28);
$sigY = $pdf->GetY();

$pdf->SetFont('Helvetica', '', 9);
$pdf->SetTextColor(30, 41, 59);

// Kiri: Calon Peserta Didik
$pdf->SetXY(18, $sigY);
$pdf->Cell(70, 5, buktiPdfText('Mengetahui,'), 0, 1, 'C');
$pdf->SetX(18);
$pdf->Cell(70, 5, buktiPdfText('Calon Peserta Didik'), 0, 1, 'C');
$pdf->Ln(14);
$pdf->SetX(18);
$pdf->SetFont('Helvetica', 'BU', 9);
$pdf->Cell(70, 5, buktiPdfText((string) $record['nama_lengkap']), 0, 1, 'C');
$pdf->SetX(18);
$pdf->SetFont('Helvetica', '', 8);
$pdf->SetTextColor(100, 116, 139);
$pdf->Cell(70, 4.5, buktiPdfText('NISN: ' . (string) $record['nisn']), 0, 1, 'C');

// Kanan: Panitia PPDB
$pdf->SetXY(118, $sigY);
$pdf->SetFont('Helvetica', '', 9);
$pdf->SetTextColor(30, 41, 59);
$pdf->Cell(74, 5, buktiPdfText('Surabaya, ' . formatTanggalIndo(date('Y-m-d'))), 0, 1, 'C');
$pdf->SetX(118);
$pdf->Cell(74, 5, buktiPdfText('Ketua Panitia PPDB'), 0, 1, 'C');
$pdf->Ln(14);
$pdf->SetX(118);
$pdf->SetFont('Helvetica', 'BU', 9);
$pdf->Cell(74, 5, buktiPdfText('Drs. Hendra Kusuma, M.Pd.'), 0, 1, 'C');
$pdf->SetX(118);
$pdf->SetFont('Helvetica', '', 8);
$pdf->SetTextColor(100, 116, 139);
$pdf->Cell(74, 4.5, buktiPdfText('NIP. 19740512 200003 1 004'), 0, 1, 'C');

$safeReg = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $record['no_registrasi']) ?: 'ppdb';
$fileName = 'bukti-pendaftaran-' . $safeReg . '.pdf';

if (ob_get_length()) {
    ob_end_clean();
}

$pdf->Output($outputDest, $fileName);
exit;
