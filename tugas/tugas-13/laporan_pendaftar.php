<?php
/**
 * Generator PDF Laporan Rekapitulasi Pendaftar PPDB (A4 Landscape)
 * Menggunakan Library FPDF dengan Identitas Visual SMK Cendekia Teknologi Surabaya
 *
 * Hak Akses : Admin, Pegawai, Pengurus
 * Parameter : ?jurusan_id=...&status=...&q=...&mode=preview|download
 * Penulis   : Radhit Akriandra (5025251084)
 */

declare(strict_types=1);

ob_start();
date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth_guard.php';
require_once __DIR__ . '/fpdf/fpdf.php';

requireRole(['admin', 'pegawai', 'pengurus']);

/**
 * Mengonversi teks UTF-8 ke ISO-8859-1 agar aman dirender oleh core font FPDF.
 */
function pdfText(?string $text): string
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
 * Memotong teks agar tidak melampaui lebar kolom tabel FPDF.
 */
function pdfClip(FPDF $pdf, string $text, float $maxWidth): string
{
    $clean = pdfText($text);
    if ($pdf->GetStringWidth($clean) <= $maxWidth) {
        return $clean;
    }

    $ellipsis = '...';
    $limitWidth = max(2.0, $maxWidth - $pdf->GetStringWidth($ellipsis));
    $result = $clean;
    while (strlen($result) > 0 && $pdf->GetStringWidth($result) > $limitWidth) {
        $result = substr($result, 0, -1);
    }

    return rtrim($result) . $ellipsis;
}

/**
 * Subclass FPDF Khusus Laporan Rekapitulasi Pendaftar PPDB (A4 Landscape).
 * Palet Institusional: Deep Forest Green (20, 69, 61) & Warm Gold (196, 139, 40).
 */
class LaporanPPDBPDF extends FPDF
{
    public string $filterSummary = 'Jurusan: Semua Jurusan  |  Status: Semua Status';
    public string $printedAt = '';
    public bool $showTableHeader = true;

    /** @var list<array{label: string, width: float, align: string}> */
    public array $columns = [
        ['label' => 'No',             'width' => 10.0, 'align' => 'C'],
        ['label' => 'No. Registrasi', 'width' => 32.0, 'align' => 'C'],
        ['label' => 'Nama Lengkap',   'width' => 48.0, 'align' => 'L'],
        ['label' => 'NISN',           'width' => 24.0, 'align' => 'C'],
        ['label' => 'Sekolah Asal',   'width' => 46.0, 'align' => 'L'],
        ['label' => 'Jurusan',        'width' => 46.0, 'align' => 'L'],
        ['label' => 'Nilai',          'width' => 17.0, 'align' => 'R'],
        ['label' => 'Status',         'width' => 22.0, 'align' => 'C'],
        ['label' => 'Tgl Daftar',     'width' => 28.0, 'align' => 'C'],
    ];

    public function Header()
    {
        $leftX = 12.0;
        $usableW = 273.0; // A4 Landscape 297mm - 12mm kiri - 12mm kanan

        // Emblem monogram institusi di sisi kiri kop surat
        $this->SetFillColor(20, 69, 61);
        $this->SetDrawColor(196, 139, 40);
        $this->SetLineWidth(0.6);
        $this->Rect($leftX, 11.5, 16.0, 16.0, 'DF');

        $this->SetFont('Helvetica', 'B', 13);
        $this->SetTextColor(246, 212, 132);
        $this->SetXY($leftX, 16.0);
        $this->Cell(16.0, 7.0, 'CT', 0, 0, 'C');

        // Kop surat institusi
        $this->SetXY($leftX + 20.0, 11.2);
        $this->SetFont('Helvetica', 'B', 14.5);
        $this->SetTextColor(20, 69, 61);
        $this->Cell($usableW - 20.0, 6.2, 'SMK CENDEKIA TEKNOLOGI SURABAYA', 0, 1, 'L');

        $this->SetX($leftX + 20.0);
        $this->SetFont('Helvetica', 'B', 8.5);
        $this->SetTextColor(196, 139, 40);
        $this->Cell($usableW - 20.0, 4.2, 'PANITIA PENERIMAAN PESERTA DIDIK BARU (PPDB) TAHUN AJARAN 2026/2027', 0, 1, 'L');

        $this->SetX($leftX + 20.0);
        $this->SetFont('Helvetica', '', 8);
        $this->SetTextColor(80, 92, 88);
        $this->Cell(
            $usableW - 20.0,
            4.2,
            'Jl. Teknologi Raya No. 45, Sukolilo, Surabaya, Jawa Timur 60111  |  Email: ppdb@smkcendekia.sch.id  |  Web: https://smkcendekia.sch.id',
            0,
            1,
            'L'
        );

        // Garis ganda horizontal (Deep Forest Green + Warm Gold)
        $lineY = 29.5;
        $this->SetDrawColor(20, 69, 61);
        $this->SetLineWidth(0.85);
        $this->Line($leftX, $lineY, $leftX + $usableW, $lineY);

        $this->SetDrawColor(196, 139, 40);
        $this->SetLineWidth(0.4);
        $this->Line($leftX, $lineY + 1.3, $leftX + $usableW, $lineY + 1.3);
        $this->SetLineWidth(0.2);

        // Judul Laporan & Ringkasan Filter Aktif
        $this->SetY($lineY + 3.8);
        $this->SetFont('Helvetica', 'B', 11.5);
        $this->SetTextColor(20, 69, 61);
        $this->Cell($usableW, 6.0, 'LAPORAN REKAPITULASI PENDAFTAR PPDB 2026/2027', 0, 1, 'C');

        $this->SetFont('Helvetica', '', 8.5);
        $this->SetTextColor(95, 108, 104);
        $this->Cell($usableW, 4.5, pdfText($this->filterSummary), 0, 1, 'C');
        $this->Ln(2.5);

        // Header kolom tabel berulang pada setiap halaman
        if ($this->showTableHeader) {
            $this->renderTableHeader();
        }
    }

    public function renderTableHeader(): void
    {
        $this->SetFillColor(20, 69, 61);
        $this->SetDrawColor(20, 69, 61);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Helvetica', 'B', 8.5);

        foreach ($this->columns as $col) {
            $this->Cell($col['width'], 8.0, $col['label'], 1, 0, $col['align'], true);
        }
        $this->Ln();

        // Aksen garis tipis Warm Gold tepat di bawah header tabel
        $y = $this->GetY();
        $this->SetDrawColor(196, 139, 40);
        $this->SetLineWidth(0.45);
        $this->Line(12.0, $y, 285.0, $y);
        $this->SetLineWidth(0.2);
    }

    public function Footer()
    {
        $this->SetY(-13.5);
        $this->SetDrawColor(196, 139, 40);
        $this->SetLineWidth(0.35);
        $this->Line(12.0, $this->GetY(), 285.0, $this->GetY());
        $this->SetLineWidth(0.2);

        $this->Ln(1.5);
        $this->SetFont('Helvetica', 'I', 8);
        $this->SetTextColor(95, 108, 104);

        $leftLabel = 'Dicetak: ' . $this->printedAt . '  |  Portal PPDB Online SMK Cendekia Teknologi Surabaya';
        $this->Cell(190.0, 5.5, pdfText($leftLabel), 0, 0, 'L');
        $this->Cell(83.0, 5.5, 'Halaman ' . $this->PageNo() . ' dari {nb}', 0, 0, 'R');
    }
}

// Ambil dan validasi parameter filter dari GET
$q = trim((string) ($_GET['q'] ?? ''));
$jurusanFilter = (int) ($_GET['jurusan_id'] ?? 0);
$statusFilter = trim((string) ($_GET['status'] ?? ''));
if (!in_array($statusFilter, getStatusOptions(), true)) {
    $statusFilter = '';
}

$mode = strtolower(trim((string) ($_GET['mode'] ?? 'preview')));
$outputDest = ($mode === 'download') ? 'D' : 'I';

$rows = [];
$jurusanLabel = 'Semua Jurusan';
$summary = [
    'total'    => 0,
    'menunggu' => 0,
    'diterima' => 0,
    'ditolak'  => 0,
];

try {
    $db = getDB();

    if ($jurusanFilter > 0) {
        $stmtJur = $db->prepare('SELECT kode_jurusan, nama_jurusan FROM jurusan WHERE id = :id LIMIT 1');
        $stmtJur->execute([':id' => $jurusanFilter]);
        $jurRow = $stmtJur->fetch();
        if ($jurRow) {
            $jurusanLabel = $jurRow['kode_jurusan'] . ' - ' . $jurRow['nama_jurusan'];
        } else {
            $jurusanFilter = 0;
        }
    }

    $conditions = [];
    $params = [];

    if ($q !== '') {
        $conditions[] = '(c.nama_lengkap LIKE :q1 OR c.no_registrasi LIKE :q2 OR c.nisn LIKE :q3 OR c.sekolah_asal LIKE :q4)';
        $like = '%' . $q . '%';
        $params[':q1'] = $like;
        $params[':q2'] = $like;
        $params[':q3'] = $like;
        $params[':q4'] = $like;
    }

    if ($jurusanFilter > 0) {
        $conditions[] = 'c.jurusan_id = :jurusan_id';
        $params[':jurusan_id'] = $jurusanFilter;
    }

    if ($statusFilter !== '') {
        $conditions[] = 'c.status_verifikasi = :status';
        $params[':status'] = $statusFilter;
    }

    $whereSql = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

    $stmt = $db->prepare("
        SELECT
            c.no_registrasi,
            c.nama_lengkap,
            c.nisn,
            c.sekolah_asal,
            c.nilai_rata_rata,
            c.status_verifikasi,
            c.created_at,
            j.kode_jurusan,
            j.nama_jurusan
        FROM calon_siswa c
        INNER JOIN jurusan j ON j.id = c.jurusan_id
        {$whereSql}
        ORDER BY c.created_at DESC, c.id DESC
    ");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $summary['total'] = count($rows);
    foreach ($rows as $r) {
        if ($r['status_verifikasi'] === 'Diterima') {
            $summary['diterima']++;
        } elseif ($r['status_verifikasi'] === 'Ditolak') {
            $summary['ditolak']++;
        } else {
            $summary['menunggu']++;
        }
    }
} catch (PDOException $e) {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    setFlash('danger', 'Gagal membuat laporan PDF: ' . $e->getMessage());
    redirect('pendaftar.php');
}

// Susun keterangan filter aktif pada header PDF
$filterParts = [
    'Jurusan: ' . $jurusanLabel,
    'Status: ' . ($statusFilter !== '' ? $statusFilter : 'Semua Status'),
];
if ($q !== '') {
    $filterParts[] = 'Pencarian: "' . $q . '"';
}

// Inisialisasi dokumen PDF A4 Landscape
$pdf = new LaporanPPDBPDF('L', 'mm', 'A4');
$pdf->SetTitle('Laporan Rekapitulasi Pendaftar PPDB 2026/2027 - SMK Cendekia Teknologi Surabaya', true);
$pdf->SetAuthor('SMK Cendekia Teknologi Surabaya', true);
$pdf->SetMargins(12.0, 12.0, 12.0);
$pdf->SetAutoPageBreak(true, 18.0);
$pdf->AliasNbPages();
$pdf->filterSummary = implode('   |   ', $filterParts);
$pdf->printedAt = date('d/m/Y H:i') . ' WIB';

$pdf->AddPage();

// Render baris data pendaftar
$pdf->SetFont('Helvetica', '', 8.3);
$pdf->SetDrawColor(214, 220, 217);

if (empty($rows)) {
    $pdf->SetFillColor(249, 246, 238);
    $pdf->SetTextColor(95, 108, 104);
    $pdf->SetFont('Helvetica', 'I', 9.5);
    $pdf->Cell(
        273.0,
        14.0,
        pdfText('Tidak ada data pendaftar yang sesuai dengan kriteria filter yang dipilih.'),
        1,
        1,
        'C',
        true
    );
} else {
    $rowHeight = 7.4;
    $cols = $pdf->columns;

    foreach ($rows as $idx => $row) {
        $isZebra = ($idx % 2 === 1);
        if ($isZebra) {
            $pdf->SetFillColor(249, 246, 238); // Soft Ivory
        } else {
            $pdf->SetFillColor(255, 255, 255);
        }

        $jurusanText = (string) $row['kode_jurusan'] . ' - ' . (string) $row['nama_jurusan'];
        $tglDaftar = !empty($row['created_at'])
            ? date('d/m/Y', strtotime((string) $row['created_at']))
            : '-';

        $pdf->SetFont('Helvetica', '', 8.2);
        $pdf->SetTextColor(30, 41, 38);

        $pdf->Cell($cols[0]['width'], $rowHeight, (string) ($idx + 1), 1, 0, 'C', true);
        $pdf->Cell($cols[1]['width'], $rowHeight, pdfClip($pdf, (string) $row['no_registrasi'], $cols[1]['width'] - 2), 1, 0, 'C', true);

        $pdf->SetFont('Helvetica', 'B', 8.2);
        $pdf->Cell($cols[2]['width'], $rowHeight, pdfClip($pdf, (string) $row['nama_lengkap'], $cols[2]['width'] - 3), 1, 0, 'L', true);

        $pdf->SetFont('Helvetica', '', 8.2);
        $pdf->Cell($cols[3]['width'], $rowHeight, pdfClip($pdf, (string) $row['nisn'], $cols[3]['width'] - 2), 1, 0, 'C', true);
        $pdf->Cell($cols[4]['width'], $rowHeight, pdfClip($pdf, (string) $row['sekolah_asal'], $cols[4]['width'] - 3), 1, 0, 'L', true);
        $pdf->Cell($cols[5]['width'], $rowHeight, pdfClip($pdf, $jurusanText, $cols[5]['width'] - 3), 1, 0, 'L', true);
        $pdf->Cell($cols[6]['width'], $rowHeight, number_format((float) $row['nilai_rata_rata'], 2), 1, 0, 'R', true);

        // Pewarnaan teks kolom Status Verifikasi
        $status = (string) $row['status_verifikasi'];
        if ($status === 'Diterima') {
            $pdf->SetTextColor(18, 108, 72);
        } elseif ($status === 'Ditolak') {
            $pdf->SetTextColor(168, 38, 45);
        } else {
            $pdf->SetTextColor(168, 112, 18);
        }
        $pdf->SetFont('Helvetica', 'B', 8.2);
        $pdf->Cell($cols[7]['width'], $rowHeight, pdfText($status), 1, 0, 'C', true);

        $pdf->SetFont('Helvetica', '', 8.2);
        $pdf->SetTextColor(60, 72, 68);
        $pdf->Cell($cols[8]['width'], $rowHeight, $tglDaftar, 1, 1, 'C', true);
    }
}

// Pastikan blok ringkasan dan tanda tangan tidak terpotong di akhir halaman
if ($pdf->GetY() > 142.0) {
    $pdf->showTableHeader = false;
    $pdf->AddPage();
}

$pdf->Ln(5.5);
$blockTopY = $pdf->GetY();

// Kotak Ringkasan Rekapitulasi (sisi kiri, lebar 168mm)
$pdf->SetFillColor(249, 246, 238);
$pdf->SetDrawColor(20, 69, 61);
$pdf->SetLineWidth(0.35);
$pdf->Rect(12.0, $blockTopY, 168.0, 26.0, 'DF');

// Bilah judul kotak ringkasan
$pdf->SetFillColor(20, 69, 61);
$pdf->Rect(12.0, $blockTopY, 168.0, 6.8, 'F');
$pdf->SetXY(15.0, $blockTopY + 1.0);
$pdf->SetFont('Helvetica', 'B', 8.5);
$pdf->SetTextColor(255, 255, 255);
$pdf->Cell(162.0, 4.8, 'RINGKASAN REKAPITULASI PENDAFTAR', 0, 1, 'L');

// 4 Metrik Rekap (Total, Menunggu, Diterima, Ditolak)
$statBoxes = [
    ['label' => 'Total Pendaftar', 'val' => $summary['total'],    'rgb' => [20, 69, 61]],
    ['label' => 'Menunggu',        'val' => $summary['menunggu'], 'rgb' => [176, 120, 22]],
    ['label' => 'Diterima',        'val' => $summary['diterima'], 'rgb' => [18, 108, 72]],
    ['label' => 'Ditolak',         'val' => $summary['ditolak'],  'rgb' => [168, 38, 45]],
];

$boxX = 15.0;
$boxW = 38.5;
foreach ($statBoxes as $sb) {
    $pdf->SetXY($boxX, $blockTopY + 9.0);
    $pdf->SetFont('Helvetica', '', 7.8);
    $pdf->SetTextColor(95, 108, 104);
    $pdf->Cell($boxW, 4.5, $sb['label'], 0, 2, 'C');

    $pdf->SetFont('Helvetica', 'B', 13.5);
    $pdf->SetTextColor($sb['rgb'][0], $sb['rgb'][1], $sb['rgb'][2]);
    $pdf->Cell($boxW, 7.5, (string) $sb['val'], 0, 0, 'C');

    $boxX += $boxW + 2.5;
}

// Blok Tanda Tangan Panitia PPDB (sisi kanan)
$signX = 200.0;
$signW = 85.0;
$tanggalCetakIndo = formatTanggalIndo(date('Y-m-d'));

$pdf->SetXY($signX, $blockTopY);
$pdf->SetFont('Helvetica', '', 9);
$pdf->SetTextColor(30, 41, 38);
$pdf->Cell($signW, 5.0, pdfText('Surabaya, ' . $tanggalCetakIndo), 0, 1, 'C');

$pdf->SetX($signX);
$pdf->SetFont('Helvetica', 'B', 9);
$pdf->Cell($signW, 4.8, 'Ketua Panitia PPDB', 0, 1, 'C');

$pdf->SetX($signX);
$pdf->SetFont('Helvetica', '', 8.5);
$pdf->SetTextColor(80, 92, 88);
$pdf->Cell($signW, 4.5, 'SMK Cendekia Teknologi Surabaya', 0, 1, 'C');

$pdf->Ln(15.0);

$pdf->SetX($signX);
$pdf->SetFont('Helvetica', 'B', 9.5);
$pdf->SetTextColor(20, 69, 61);
$pdf->Cell($signW, 5.0, 'Drs. Hendra Wijaya', 0, 1, 'C');

$sigLineY = $pdf->GetY();
$pdf->SetDrawColor(196, 139, 40);
$pdf->SetLineWidth(0.35);
$pdf->Line($signX + 16.0, $sigLineY, $signX + $signW - 16.0, $sigLineY);

$pdf->SetXY($signX, $sigLineY + 1.0);
$pdf->SetFont('Helvetica', '', 8);
$pdf->SetTextColor(95, 108, 104);
$pdf->Cell($signW, 4.2, 'NIP. 19740815 200003 1 004', 0, 1, 'C');

// Bersihkan seluruh output buffer sebelum mengirim stream biner PDF
while (ob_get_level() > 0) {
    ob_end_clean();
}

$pdf->Output($outputDest, 'laporan-pendaftar-ppdb.pdf');
exit;
