# Tugas 8 — Aplikasi Pendaftaran Siswa Baru (PHP & MySQL CRUD v1)

**Studi Kasus:** SMK Cendekia Teknologi Surabaya — Portal Pendaftaran Siswa Baru (PPDB v1)

## Identitas Mahasiswa
- **Nama:** Radhit Akriandra
- **NRP:** 5025251084
- **Mata Kuliah:** Pemrograman Web (PWeb)

---

## Ringkasan Proyek

Aplikasi web server-side berbasis **PHP 8+**, **MySQL / MariaDB (`PDO` / `pdo_mysql`)**, **HTML5**, dan **CSS3 kustom** untuk mengelola pendaftaran calon siswa baru di **SMK Cendekia Teknologi Surabaya**. Aplikasi ini mencakup seluruh operasi **CRUD (Create, Read, Update, Delete)** beserta validasi input dasar, prepared statements, dan output escaping.

### Fitur Utama
- **Beranda (`index.php`):** Menampilkan ringkasan total calon siswa terdaftar secara langsung dari database, kartu navigasi ke formulir pendaftaran dan daftar pendaftar, serta banner notifikasi status (`?status=sukses`, `?status=gagal`, `?status=updated`, `?status=deleted`).
- **Tambah Pendaftar (`form-daftar.php` & `proses-pendaftaran.php`):** Formulir pendaftaran calon siswa baru yang divalidasi di sisi server dan disimpan menggunakan `PDO::prepare()`.
- **Daftar Pendaftar (`list-siswa.php`):** Tabel responsif yang menampilkan seluruh data `calon_siswa`, total jumlah pendaftar, tombol **Edit**, serta tombol **Hapus** dengan dialog konfirmasi JavaScript.
- **Ubah Data (`form-edit.php` & `proses-edit.php`):** Mengambil data siswa berdasarkan `$_GET['id']`, menampilkan nilai lama pada formulir, lalu memperbarui baris terkait di database.
- **Hapus Data (`hapus.php`):** Menghapus data calon siswa berdasarkan `id` menggunakan prepared statement.

---

## Konsep Dasar PHP & Keamanan yang Diterapkan

1. **Superglobal `$_POST` dan `$_GET`:**
   - `$_POST` digunakan pada `proses-pendaftaran.php` dan `proses-edit.php` untuk menerima data formulir secara aman melalui body permintaan HTTP.
   - `$_GET` digunakan pada `index.php` (membaca parameter `?status=...` untuk notifikasi), `form-edit.php`, dan `hapus.php` (membaca `?id=...` yang divalidasi dengan `filter_input(..., FILTER_VALIDATE_INT)`).
2. **Modularisasi dengan `require_once`:**
   - Koneksi database dan fungsi bantu dipusatkan pada `config.php`, lalu dipanggil di setiap halaman menggunakan `require_once __DIR__ . '/config.php';` agar konfigurasi tidak ditulis berulang.
3. **Prepared Statements (`PDO::prepare`):**
   - Seluruh query yang melibatkan input pengguna (`INSERT`, `SELECT ... WHERE id = ?`, `UPDATE`, dan `DELETE`) menggunakan placeholder `?` serta `$stmt->execute([...])` (`PDO::ATTR_EMULATE_PREPARES => false`) untuk mencegah serangan **SQL Injection**.
4. **Output Escaping (`htmlspecialchars()`):**
   - Fungsi bantu `e()` di `config.php` membungkus `htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')` dan digunakan setiap kali menampilkan data ke HTML untuk mencegah serangan **Cross-Site Scripting (XSS)**.

---

## Struktur Folder

```text
tugas-8/
├── assets/
│   └── style.css             # Stylesheet kustom (Deep Forest Green, Warm Gold, Ivory)
├── config.php                # Koneksi MySQL (PDO UTF-8mb4) & helper e()
├── database.sql              # Skema database pendaftaran_siswa_cendekia + 5 data contoh
├── form-daftar.php           # Halaman formulir pendaftaran siswa baru (Create)
├── form-edit.php             # Halaman formulir ubah data pendaftar (Update)
├── hapus.php                 # Proses hapus data berdasarkan ID (Delete)
├── index.php                 # Halaman beranda, ringkasan statistik, & notifikasi status
├── list-siswa.php            # Halaman tabel daftar calon siswa (Read)
├── proses-edit.php           # Proses validasi & query UPDATE
├── proses-pendaftaran.php    # Proses validasi & query INSERT
└── README.md                 # Dokumentasi proyek
```

---

## Cara Menjalankan di Localhost

### 1. Impor Database MySQL
1. Jalankan layanan **MySQL / MariaDB** (melalui XAMPP, Laragon, atau service lokal).
2. Buka **phpMyAdmin** (`http://localhost/phpmyadmin`) atau terminal MySQL, lalu impor file `database.sql`.
   - Via terminal:
     ```bash
     mysql -u root -p < database.sql
     ```
   - File `database.sql` otomatis membuat database `pendaftaran_siswa_cendekia`, tabel `calon_siswa`, dan memasukkan 5 data pendaftar contoh.
3. Jika kredensial MySQL Anda berbeda dari default (`host: localhost`, `user: root`, `password: ""`), sesuaikan konfigurasi di `config.php` atau atur environment variable `DB_HOST`, `DB_USER`, `DB_PASS`, dan `DB_NAME`.

### 2. Jalankan Aplikasi Web

#### Opsi A — Menggunakan XAMPP
1. Salin folder `tugas-8` ke dalam direktori `htdocs` (misalnya `C:\xampp\htdocs\tugas-8`).
2. Aktifkan modul **Apache** dan **MySQL** di XAMPP Control Panel.
3. Buka browser dan akses:
   ```text
   http://localhost/tugas-8/
   ```

#### Opsi B — Menggunakan Laragon
1. Salin folder `tugas-8` ke dalam direktori `www` (misalnya `C:\laragon\www\tugas-8`).
2. Klik **Start All** pada Laragon.
3. Buka browser dan akses:
   ```text
   http://localhost/tugas-8/
   ```
   (atau `http://tugas-8.test` jika fitur auto virtual hosts aktif).

#### Opsi C — Menggunakan PHP Built-in Server
1. Pastikan PHP 8+ dan ekstensi `pdo_mysql` terpasang di sistem Anda.
2. Masuk ke folder `tugas-8` melalui terminal, lalu jalankan:
   ```bash
   php -S localhost:8000
   ```
3. Buka browser dan akses:
   ```text
   http://localhost:8000/
   ```
