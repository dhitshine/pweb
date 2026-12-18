# Tugas 10 — CRUD 2.0 Portal PPDB Online SMK Cendekia Teknologi Surabaya

| Identitas | Keterangan |
| :--- | :--- |
| **Nama** | **Radhit Akriandra** |
| **NRP** | **5025251084** |
| **Studi Kasus** | Sistem PPDB Online **SMK Cendekia Teknologi Surabaya** |
| **Teknologi** | PHP 8+, MySQL / MariaDB (`PDO`), Bootstrap 5.3, HTML5 & CSS3 |

---

## 1. Ringkasan Aplikasi

Aplikasi ini merupakan implementasi **CRUD 2.0** untuk pengelolaan Penerimaan Peserta Didik Baru (**PPDB Online SMK Cendekia Teknologi Surabaya**) yang melanjutkan rancangan basis data `ppdb_smk_cendekia` dari Tugas 9.

Antarmuka dibangun menggunakan **Bootstrap 5.3** dengan sistem desain khusus bertema **Deep Forest Green (`#14453D`)**, **Warm Gold (`#C48B28`)**, dan **Ivory Canvas (`#F7F6F1`)**, serta pasangan tipografi **Merriweather** (heading), **Plus Jakarta Sans** (body), dan **JetBrains Mono** (nomor registrasi, NISN, kode jurusan).

---

## 2. Fitur Utama CRUD 2.0

1. **Beranda & Dashboard Statistik (`index.php`)**
   - Menampilkan ringkasan metrik real-time: total pendaftar, status `Menunggu`, `Diterima`, dan `Ditolak`.
   - Menampilkan informasi 4 kompetensi keahlian (`RPL`, `TKJ`, `DKV`, `SIJA`) beserta progress bar keterisian kuota.
   - Menampilkan tabel 5 pendaftar terbaru.

2. **Create — Pendaftaran Calon Siswa (`daftar.php`)**
   - Pembuatan nomor registrasi otomatis berformat `PPDB-YYYY-XXXX`.
   - Pilihan jurusan dinamis yang diambil langsung dari tabel `jurusan`.
   - Validasi input di sisi klien (HTML5 + Bootstrap 5) dan di sisi server (format NISN 10 digit unik, rentang nilai rata-rata `0.00`–`100.00`, format email & nomor HP, serta tanggal lahir valid).

3. **Read — Daftar Pendaftar dengan Pencarian & Filter (`pendaftar.php`)**
   - Tabel responsif hasil `INNER JOIN` antara `calon_siswa` dan `jurusan`.
   - Pencarian berdasarkan nama lengkap, nomor registrasi, NISN, atau sekolah asal.
   - Filter kombinasi berdasarkan jurusan dan status verifikasi beserta lencana ringkasan hasil tampilan.

4. **Update — Edit Data & Verifikasi Panitia (`edit.php`)**
   - Koreksi biodata, sekolah asal, nilai rata-rata, dan pilihan jurusan.
   - Panel khusus panitia untuk memperbarui `status_verifikasi` (`Menunggu`, `Diterima`, `Ditolak`) dan `catatan_verifikasi`.

5. **Delete — Penghapusan Aman (`hapus.php`)**
   - Modal konfirmasi Bootstrap 5 di halaman daftar pendaftar sebelum eksekusi.
   - Permintaan penghapusan hanya diterima melalui metode `POST` yang dilengkapi token CSRF valid.

---

## 3. Penerapan Keamanan

| Lapisan Keamanan | Implementasi |
| :--- | :--- |
| **Anti SQL Injection** | Seluruh kueri menggunakan **PDO Prepared Statements** dengan `PDO::ATTR_EMULATE_PREPARES => false`. |
| **Anti XSS** | Seluruh data dinamis di-escape menggunakan fungsi helper `e()` berbasis `htmlspecialchars(..., ENT_QUOTES \| ENT_SUBSTITUTE, 'UTF-8')`. |
| **Anti CSRF** | Token CSRF per sesi dihasilkan lewat `random_bytes(32)` dan diverifikasi dengan `hash_equals()` pada `daftar.php`, `edit.php`, dan `hapus.php`. |
| **POST-Only Mutation** | Penghapusan data menolak metode `GET` untuk mencegah penghapusan tak sengaja melalui tautan langsung. |
| **Notifikasi Sesi** | Pola **PRG (Post-Redirect-Get)** dengan flash message mencegah duplikasi pengiriman form saat halaman dimuat ulang. |

---

## 4. Struktur Berkas

```text
tugas-10/
├── README.md               # Dokumentasi fitur CRUD 2.0, keamanan, dan panduan setup
├── schema.sql              # DDL MySQL & seed data (ppdb_smk_cendekia)
├── config/
│   └── database.php        # Modul koneksi PDO (getDB())
├── includes/
│   ├── functions.php       # Helper e(), CSRF, flash message, nomor registrasi, validasi
│   ├── header.php          # Layout header, navbar aktif, dan flash alert
│   └── footer.php          # Layout footer dan skrip validasi Bootstrap 5
├── assets/
│   └── css/
│       └── style.css       # Token warna Forest-Gold-Ivory & kustomisasi komponen
├── index.php               # Beranda & dashboard statistik PPDB
├── daftar.php              # Formulir pendaftaran calon siswa (Create)
├── pendaftar.php           # Tabel pendaftar + cari/filter + modal hapus (Read)
├── edit.php                # Formulir edit data & status verifikasi (Update)
└── hapus.php               # Handler hapus POST + CSRF (Delete)
```

---

## 5. Cara Menjalankan di Lokal

1. **Impor Database `ppdb_smk_cendekia`:**
   ```bash
   mysql -u root -p < schema.sql
   ```

2. **Konfigurasi Koneksi (jika diperlukan):**
   Secara default aplikasi terhubung ke `127.0.0.1:3306` dengan user `root` dan password kosong. Anda dapat menyesuaikan variabel lingkungan `PPDB_DB_HOST`, `PPDB_DB_PORT`, `PPDB_DB_NAME`, `PPDB_DB_USER`, dan `PPDB_DB_PASS`, atau mengubah nilai default di `config/database.php`.

3. **Jalankan Server PHP Lokal:**
   ```bash
   php -S localhost:8080
   ```

4. **Akses di Browser:**
   Buka `http://localhost:8080/index.php`.
