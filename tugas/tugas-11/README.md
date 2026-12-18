# Tugas 11 — Upload Pas Foto 3×4 Pelengkap CRUD PPDB Online SMK Cendekia Teknologi Surabaya

| Identitas | Keterangan |
| :--- | :--- |
| **Nama** | **Radhit Akriandra** |
| **NRP** | **5025251084** |
| **Studi Kasus** | Sistem PPDB Online **SMK Cendekia Teknologi Surabaya** (lanjutan dari Tugas 10) |
| **Database** | `ppdb_smk_cendekia` (kolom baru `calon_siswa.pas_foto`) |
| **Teknologi** | PHP 8+ (`$_FILES`, `finfo_file`, `getimagesize`, `PDO`), MySQL / MariaDB, HTML5 (`multipart/form-data`), JavaScript (`FileReader`), Bootstrap 5.3 |

---

## 1. Ringkasan Pengembangan

Aplikasi ini merupakan lanjutan langsung dari **Tugas 10 (CRUD 2.0 PPDB Online SMK Cendekia Teknologi Surabaya)** dengan penambahan fitur **unggah, pratinjau, tampil, perbarui, dan hapus pas foto resmi 3×4** secara aman di sisi klien maupun sisi server.

Seluruh antarmuka mempertahankan identitas visual **Deep Forest Green (`#14453D`)**, **Warm Gold (`#C48B28`)**, dan **Ivory Canvas (`#F7F6F1`)** dengan tipografi **Merriweather**, **Plus Jakarta Sans**, dan **JetBrains Mono**.

---

## 2. Alur Validasi & Keamanan Upload (`$_FILES`)

Seluruh proses unggah pas foto dipusatkan pada fungsi `uploadPasFoto()`, `deletePasFoto()`, dan `getPasFotoUrl()` di `includes/functions.php` serta skrip pratinjau `assets/js/photo-preview.js`:

1. **Pratinjau & Validasi Awal di Browser (`assets/js/photo-preview.js`)**
   - Form menggunakan atribut `enctype="multipart/form-data"` dan `<input type="file" name="pas_foto" accept="image/jpeg,image/png">`.
   - JavaScript memeriksa tipe berkas (`image/jpeg`, `image/png`) serta ukuran (`<= 2 MB`) sebelum dikirim, menampilkan nama & ukuran berkas, dan merender pratinjau langsung pada bingkai rasio **3×4** menggunakan `FileReader`.
2. **Validasi Kode Error PHP (`UPLOAD_ERR_OK`)**
   - Jika `$_FILES['pas_foto']['error'] === UPLOAD_ERR_NO_FILE`, unggahan dianggap opsional (mempertahankan foto lama pada mode edit).
   - Jika error selain `UPLOAD_ERR_OK` (mis. `UPLOAD_ERR_INI_SIZE`, `UPLOAD_ERR_PARTIAL`), unggahan ditolak dengan pesan informatif.
3. **Verifikasi Keaslian Unggahan & Batas Ukuran**
   - Memastikan berkas benar-benar hasil HTTP POST upload via `is_uploaded_file()`.
   - Membatasi ukuran berkas maksimal **2 MB** (`2 * 1024 * 1024` byte) dan tidak kosong (`> 0`).
4. **Validasi Ganda Tipe MIME & Struktur Gambar**
   - Membaca *magic bytes* asli berkas menggunakan `finfo_open(FILEINFO_MIME_TYPE)` + `finfo_file()` — hanya mengizinkan `image/jpeg` dan `image/png`.
   - Memverifikasi ulang struktur dan dimensi gambar dengan `getimagesize()` agar berkas non-gambar yang diubah ekstensinya tidak lolos.
5. **Penamaan Unik & Penyimpanan Aman**
   - Nama berkas asli dari pengguna tidak pernah dipakai langsung; server membuat nama acak unik berformat `foto_<timestamp>_<random_hex>.<ext>` menggunakan `random_bytes(8)`.
   - Berkas dipindahkan ke `uploads/foto/` menggunakan `move_uploaded_file()`.
6. **Proteksi Direktori Upload (`uploads/foto/.htaccess` & `index.html`)**
   - Menonaktifkan *directory listing* (`Options -Indexes`) dan menyediakan `index.html` fallback.
   - Mematikan eksekusi PHP (`php_flag engine off`, `RemoveHandler`) serta memblokir akses ke ekstensi skrip (`.php`, `.phtml`, `.phar`, `.cgi`, `.sh`, dsb.) melalui `<FilesMatch>` + `Require all denied`.

---

## 3. Integrasi CRUD dengan Manajemen Berkas (`unlink()`)

| Operasi | Berkas | Perilaku Pas Foto 3×4 |
| :--- | :--- | :--- |
| **Create** | `daftar.php` | Formulir `multipart/form-data` + pratinjau 3×4. Jika validasi & upload berhasil, nama berkas disimpan di kolom `calon_siswa.pas_foto`. Jika query `INSERT` gagal, berkas yang terlanjur terunggah otomatis dibersihkan via `deletePasFoto()`. |
| **Read (Daftar)** | `pendaftar.php`, `index.php` | Menampilkan thumbnail pas foto 3×4 (`object-fit: cover`) di tabel pendaftar; jika belum ada foto, menampilkan avatar monogram inisial 3×4 secara rapi. |
| **Read (Detail)** | `detail.php` | Menampilkan halaman profil lengkap calon siswa: bingkai pas foto 3×4 ukuran penuh, biodata, data akademik, kompetensi keahlian, serta status dan catatan verifikasi panitia. |
| **Update** | `edit.php` | Menampilkan pas foto saat ini. Jika pengguna tidak memilih berkas baru, foto lama dipertahankan. Jika pengguna mengunggah foto pengganti, berkas lama otomatis dihapus via `unlink()`. Tersedia juga opsi centang **"Hapus pas foto saat ini tanpa mengganti"**. |
| **Delete** | `hapus.php` | Mengambil kolom `pas_foto` terlebih dahulu sebelum menghapus baris di database (metode `POST` + token CSRF), lalu menghapus berkas fisik di `uploads/foto/` melalui `deletePasFoto()` (`basename()` + `file_exists()` + `unlink()`). |

---

## 4. Struktur Berkas

```text
tugas-11/
├── README.md                   # Dokumentasi validasi $_FILES, CRUD + unlink(), dan setup
├── migration.sql               # Migrasi idempoten penambahan kolom pas_foto dari Tugas 10
├── schema.sql                  # Skema lengkap database ppdb_smk_cendekia + seed data
├── uploads/
│   └── foto/
│       ├── .htaccess           # Proteksi Apache (disable PHP execution & directory listing)
│       └── index.html          # Fallback pencegah directory listing
├── config/
│   └── database.php            # Modul koneksi PDO (getDB())
├── includes/
│   ├── functions.php           # Helper e(), CSRF, flash, validasi, uploadPasFoto(), deletePasFoto(), getPasFotoUrl()
│   ├── header.php              # Layout header, navbar aktif, dan flash alert
│   └── footer.php              # Layout footer, validasi Bootstrap 5, & loader skrip tambahan
├── assets/
│   ├── css/
│   │   └── style.css           # Tema Forest-Gold-Ivory + styling thumbnail & bingkai pas foto 3x4
│   └── js/
│       └── photo-preview.js    # Pratinjau gambar 3x4 & validasi tipe/ukuran <= 2 MB di sisi klien
├── index.php                   # Beranda & dashboard statistik PPDB
├── daftar.php                  # Formulir pendaftaran siswa baru + upload pas foto (Create)
├── pendaftar.php               # Tabel pendaftar dengan thumbnail 3x4, cari/filter, modal hapus (Read)
├── detail.php                  # Halaman detail lengkap calon siswa & pas foto 3x4 (Read Single)
├── edit.php                    # Formulir edit data, ganti/hapus pas foto, & verifikasi (Update)
└── hapus.php                   # Handler hapus POST + CSRF + unlink() pas foto (Delete)
```

---

## 5. Cara Menjalankan & Migrasi Database

### Opsi A — Instalasi Baru (Fresh Setup)
Impor seluruh skema beserta data awal dari `schema.sql`:
```bash
mysql -u root -p < schema.sql
```

### Opsi B — Upgrade dari Database Tugas 10
Jika basis data `ppdb_smk_cendekia` dari Tugas 10 sudah tersedia, jalankan skrip migrasi idempoten untuk menambahkan kolom `pas_foto`:
```bash
mysql -u root -p < migration.sql
```

### Menjalankan Server Lokal
1. Pastikan ekstensi PHP `pdo_mysql` dan `fileinfo` aktif, serta folder `uploads/foto/` memiliki izin tulis (`chmod 755 uploads/foto`).
2. Sesuaikan variabel lingkungan `PPDB_DB_HOST`, `PPDB_DB_PORT`, `PPDB_DB_NAME`, `PPDB_DB_USER`, dan `PPDB_DB_PASS` (atau ubah nilai default di `config/database.php`) bila kredensial MySQL berbeda.
3. Jalankan server pengembangan PHP dari direktori `tugas-11/`:
   ```bash
   php -S localhost:8080
   ```
4. Buka `http://localhost:8080/index.php` di peramban.
