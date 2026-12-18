# Tugas 13 (Pertemuan 14) — Laporan PDF Dinamis dengan Library FPDF

Aplikasi **PPDB Online SMK Cendekia Teknologi Surabaya** versi lengkap (kelanjutan dari Tugas 12) yang dilengkapi generator dokumen **PDF dinamis berbasis MySQL + Library FPDF** untuk mencetak **Laporan Rekapitulasi Pendaftar (A4 Landscape)** serta **Bukti Pendaftaran Peserta Didik Baru (A4 Portrait dengan Pas Foto 3×4)**.

| Keterangan | Isi |
| :--- | :--- |
| **Nama** | Radhit Akriandra |
| **NRP** | 5025251084 |
| **Mata Kuliah** | Pemrograman Web (Pertemuan 14 / Tugas 13) |
| **Studi Kasus** | PPDB Online SMK Cendekia Teknologi Surabaya (`ppdb_smk_cendekia`) |
| **Teknologi** | PHP 8+, MySQL/MariaDB (PDO), **FPDF 1.86** (lokal), Bootstrap 5.3, HTML5/CSS3 |

---

## 1. Fitur Utama Ekspor PDF (FPDF)

Seluruh dokumen PDF menggunakan identitas visual institusional **SMK Cendekia Teknologi Surabaya** dengan palet **Deep Forest Green** (`RGB 20, 69, 61`), **Warm Gold** (`RGB 196, 139, 40`), dan aksen **Ivory** (`RGB 247, 246, 241`).

### A. Laporan Rekapitulasi Pendaftar (`laporan_pendaftar.php` — A4 Landscape)
- **Subclass FPDF:** `LaporanPPDBPDF extends FPDF`
- **Header Berulang (`Header()`):** Kop surat SMK Cendekia Teknologi Surabaya, garis pemisah ganda, judul laporan, ringkasan filter aktif, serta header kolom tabel yang otomatis tercetak ulang di setiap halaman baru.
- **Footer (`Footer()`):** Timestamp cetak (`WIB`) dan penomoran halaman otomatis `Halaman X dari {nb}` via `AliasNbPages()`.
- **Filter Dinamis dari MySQL:** Mendukung parameter URL `?jurusan_id=...&status=...&q=...` menggunakan PDO *prepared statement*.
- **Isi Laporan:** Tabel 9 kolom (`No`, `No. Registrasi`, `Nama Lengkap`, `NISN`, `Sekolah Asal`, `Jurusan`, `Nilai`, `Status`, `Tgl Daftar`), ringkasan rekapitulasi (Total, Menunggu, Diterima, Ditolak), dan blok tanda tangan Ketua Panitia PPDB.
- **Hak Akses:** Dilindungi `requireRole(['admin', 'pegawai', 'pengurus'])`.

### B. Bukti Pendaftaran Individu (`bukti_pendaftaran.php` — A4 Portrait)
- **Subclass FPDF:** `BuktiPendaftaranPDF extends FPDF`
- **Header & Footer:** Kop surat resmi, pita aksen Forest-Gold, judul dokumen bukti pendaftaran, dan footer halaman.
- **Kartu Ringkasan & Pas Foto 3×4:** Menampilkan kotak nomor registrasi, badge status verifikasi berwarna semantik, serta penyisipan **Pas Foto 3×4** (30×40 mm) menggunakan `$pdf->Image()` (jika foto belum diunggah atau bukan JPG/PNG valid, otomatis digambar kotak placeholder 3×4 yang rapi).
- **Biodata Lengkap:** 15 baris biodata & akademik (termasuk catatan verifikasi dan alamat multi-baris via `MultiCell()`), kotak petunjuk daftar ulang, serta blok tanda tangan Calon Peserta Didik dan Ketua Panitia PPDB.
- **Hak Akses:** Dilindungi `requireRole(['admin', 'pegawai', 'pengurus', 'siswa'])` dengan proteksi kepemilikan sehingga role `siswa` hanya dapat mencetak bukti pendaftaran miliknya sendiri.

### C. Mode Output Preview & Download
Kedua endpoint PDF mendukung parameter `mode`:
- `?mode=preview` *(default)* → `$pdf->Output('I', $fileName)` (pratinjau langsung di tab browser).
- `?mode=download` → `$pdf->Output('D', $fileName)` (langsung mengunduh berkas `.pdf`).

---

## 2. Ringkasan Method FPDF yang Digunakan

| Method FPDF | Kegunaan dalam Aplikasi |
| :--- | :--- |
| `AliasNbPages()` | Mendaftarkan placeholder `{nb}` agar total halaman tercetak akurat di `Footer()`. |
| `AddPage($orientation, $size)` | Menambahkan halaman baru (`'L'` untuk A4 Landscape, `'P'` untuk A4 Portrait). |
| `SetMargins()` / `SetAutoPageBreak()` | Mengatur margin cetak dan pemecahan halaman otomatis agar tabel tidak menabrak footer. |
| `SetFont()` / `SetTextColor()` | Mengatur keluarga huruf (`Helvetica`, `Courier`), gaya (`B`, `I`, `BU`), ukuran, dan warna teks. |
| `SetFillColor()` / `SetDrawColor()` | Mengatur warna latar zebra/header tabel dan warna garis batas (*border*). |
| `Rect()` / `Line()` | Menggambar pita kop surat, garis pemisah ganda, panel ringkasan, dan bingkai pas foto. |
| `Cell()` | Mencetak sel teks satu baris (judul, kolom tabel, nomor halaman, tanda tangan). |
| `MultiCell()` | Mencetak teks panjang otomatis *word-wrap* (alamat lengkap, catatan verifikasi, petunjuk). |
| `Image()` | Menyisipkan berkas gambar JPG/PNG pas foto 3×4 ke posisi `(x, y)` berukuran `30 × 40 mm`. |
| `Output($dest, $name)` | Mengirim stream biner PDF ke browser (`'I'` inline preview, `'D'` force download) tanpa output HTML sebelumnya (`ob_start()`/`ob_end_clean()`). |

---

## 3. Matriks Hak Akses (RBAC)

| Role | Dashboard | Pendaftar & Filter | Daftar / Edit | Hapus | Manajemen User | Laporan PDF (Landscape) | Bukti PDF (Portrait) |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **Admin** | `dashboard_admin.php` | Ya | Ya | Ya | Ya (`admin/users.php`) | Ya | Semua siswa |
| **Pegawai** | `dashboard_pegawai.php` | Ya | Ya | Tidak | Tidak | Ya | Semua siswa |
| **Pengurus** | `dashboard_pengurus.php` | Ya (Read-Only) | Tidak | Tidak | Tidak | Ya | Semua siswa |
| **Siswa** | `dashboard_siswa.php` | Tidak | Daftar sendiri | Tidak | Tidak | Tidak | Hanya milik sendiri |

---

## 4. Akun Demo Multi-User

Semua password pada `schema.sql` di-hash menggunakan `password_hash(..., PASSWORD_BCRYPT)`:

| Role | Username | Email | Password Demo |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin` | `admin@smkcendekia.sch.id` | `admin123` |
| **Pegawai** | `pegawai` | `pegawai@smkcendekia.sch.id` | `pegawai123` |
| **Pengurus** | `pengurus` | `pengurus@smkcendekia.sch.id` | `pengurus123` |
| **Siswa** | `siswa` | `siswa@smkcendekia.sch.id` | `siswa123` |

---

## 5. Struktur Proyek

```text
tugas-13/
├── README.md
├── schema.sql
├── config/
│   └── database.php
├── fpdf/
│   ├── fpdf.php
│   └── font/
├── includes/
│   ├── auth_guard.php
│   ├── functions.php
│   ├── header.php
│   └── footer.php
├── assets/
│   ├── css/style.css
│   └── js/photo-preview.js
├── uploads/
│   └── foto/
│       ├── .htaccess
│       └── index.html
├── admin/
│   └── users.php
├── index.php
├── login.php
├── logout.php
├── dashboard_admin.php
├── dashboard_pegawai.php
├── dashboard_pengurus.php
├── dashboard_siswa.php
├── daftar.php
├── pendaftar.php
├── detail.php
├── edit.php
├── hapus.php
├── laporan_pendaftar.php      # Generator PDF Laporan Rekap Pendaftar (A4 Landscape)
└── bukti_pendaftaran.php      # Generator PDF Bukti Pendaftaran + Pas Foto (A4 Portrait)
```

---

## 6. Cara Menjalankan di Localhost

1. **Siapkan Database MySQL / MariaDB:**
   Impor `schema.sql` melalui phpMyAdmin atau MySQL CLI:
   ```bash
   mysql -u root -p < schema.sql
   ```
2. **Sesuaikan Konfigurasi Koneksi:**
   Periksa kredensial database pada `config/database.php` (default: host `127.0.0.1`, database `ppdb_smk_cendekia`, user `root`, password kosong).
3. **Jalankan Server PHP Lokal:**
   ```bash
   php -S localhost:8000
   ```
4. **Uji Fitur PDF:**
   - Buka `http://localhost:8000/login.php` dan masuk menggunakan salah satu akun demo.
   - Uji **Preview Laporan PDF** dan **Unduh Laporan PDF** pada halaman `pendaftar.php` (termasuk kombinasi filter jurusan & status).
   - Uji **Cetak Bukti PDF** dan **Unduh Bukti PDF** pada halaman `detail.php`, `pendaftar.php`, atau `dashboard_siswa.php`.
