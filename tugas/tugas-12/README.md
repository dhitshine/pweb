# Tugas 12 — Login Multi-User, RBAC & Manajemen User pada Portal PPDB Online

Portal **Penerimaan Peserta Didik Baru (PPDB) Online SMK Cendekia Teknologi Surabaya** berbasis PHP 8+, MySQL (PDO), dan Bootstrap 5 yang dikembangkan sebagai kelanjutan dari `tugas-11` dengan penambahan **autentikasi multi-level**, **Role-Based Access Control (RBAC)**, **4 dashboard khusus role**, dan **panel Manajemen User CRUD khusus Administrator**.

## Identitas Mahasiswa

| Keterangan | Detail |
| :--- | :--- |
| **Nama** | Radhit Akriandra |
| **NRP** | `5025251084` |
| **Studi Kasus** | PPDB Online SMK Cendekia Teknologi Surabaya (`ppdb_smk_cendekia`) |
| **Topik** | Autentikasi Multi-User, Session Management, RBAC, & Manajemen Akun |
| **Teknologi** | PHP 8+ (PDO, `password_hash`/`password_verify`, Sessions), MySQL/MariaDB, Bootstrap 5 |

---

## Akun Demo Pengujian (4 Role)

Seluruh akun demo sudah disiapkan pada [`schema.sql`](schema.sql) menggunakan hash `bcrypt` asli dari `password_hash(..., PASSWORD_BCRYPT)`:

| Role | Username | Email | Kata Sandi Demo | Dashboard Tujuan |
| :--- | :--- | :--- | :--- | :--- |
| **Admin** | `admin` | `admin@smkcendekia.sch.id` | `admin123` | `dashboard_admin.php` |
| **Pegawai / Staff** | `pegawai` | `pegawai@smkcendekia.sch.id` | `pegawai123` | `dashboard_pegawai.php` |
| **Pengurus** | `pengurus` | `pengurus@smkcendekia.sch.id` | `pengurus123` | `dashboard_pengurus.php` |
| **Siswa** | `siswa` | `nadia.safira@pelajar.id` | `siswa123` | `dashboard_siswa.php` |

> **Catatan:** Akun `siswa` (`id = 4`, Nadia Safira Putri) sudah terhubung langsung ke data pendaftar `PPDB-2026-0001` pada tabel `calon_siswa` sehingga `dashboard_siswa.php` langsung menampilkan kartu status pendaftaran dan catatan verifikasi nyata.

---

## Matriks Hak Akses (RBAC)

| Halaman / Fitur | Tamu (Guest) | Siswa | Pengurus | Pegawai | Admin |
| :--- | :---: | :---: | :---: | :---: | :---: |
| `index.php` (Beranda & Kuota Publik) | Ya | Ya | Ya | Ya | Ya |
| `login.php` & `logout.php` | Ya | Ya | Ya | Ya | Ya |
| `daftar.php` (Formulir Pendaftaran + Pas Foto) | Ya | Ya (auto-bind `user_id`) | 403 | Ya | Ya |
| `dashboard_siswa.php` (Status Pribadi) | Login | Ya | 403 | 403 | 403 |
| `dashboard_pengurus.php` (Rekap Eksekutif) | Login | 403 | Ya | 403 | Ya |
| `dashboard_pegawai.php` (Antrean Verifikasi) | Login | 403 | 403 | Ya | Ya |
| `dashboard_admin.php` (Panel Kendali Admin) | Login | 403 | 403 | 403 | Ya |
| `pendaftar.php` (Daftar & Filter Pendaftar) | Login | 403 | Ya (Read-Only) | Ya (Lihat + Edit) | Ya (Penuh) |
| `detail.php` (Detail Pendaftar & Pas Foto) | Login | Milik Sendiri (`user_id`) | Ya (Read-Only) | Ya | Ya |
| `edit.php` (Edit Data, Foto, & Verifikasi) | Login | 403 | 403 | Ya | Ya |
| `hapus.php` (Hapus Pendaftar + Foto) | Login | 403 | 403 | 403 | Ya (POST+CSRF) |
| `admin/users.php` (Manajemen User CRUD) | Login | 403 | 403 | 403 | Ya |

---

## Fitur Keamanan yang Diterapkan

1. **Enkripsi Kata Sandi (`bcrypt`):** Penyimpanan menggunakan `password_hash($password, PASSWORD_BCRYPT)` dan verifikasi dengan `password_verify()`.
2. **Manajemen Sesi Aman (`includes/auth_guard.php`):**
   - Pengaturan cookie sesi `httponly => true` dan `samesite => 'Lax'` (serta `secure => true` otomatis pada HTTPS).
   - `session_regenerate_id(true)` dipanggil setiap kali login berhasil untuk mencegah *session fixation*.
   - `logout.php` mengosongkan `$_SESSION`, menghapus cookie sesi, dan memanggil `session_destroy()`.
3. **Proteksi Halaman Terpusat (`auth_guard.php`):**
   - `requireLogin($basePath)` mengarahkan pengguna yang belum login ke `login.php` disertai *flash message*.
   - `requireRole($allowedRoles, $basePath)` memverifikasi role dan mengembalikan halaman **HTTP 403 Forbidden** yang rapi apabila role tidak berwenang.
   - Pemeriksaan status `status_aktif == 1` saat login sehingga akun yang dinonaktifkan tidak dapat masuk.
4. **Proteksi Diri Administrator (`admin/users.php`):**
   - Admin tidak dapat **menghapus** akunnya sendiri.
   - Admin tidak dapat **menonaktifkan** akunnya sendiri.
   - Admin tidak dapat **menurunkan role** dirinya sendiri dari `admin`.
5. **Proteksi CSRF & SQL Injection:**
   - Seluruh operasi mutasi (`login.php`, `daftar.php`, `edit.php`, `hapus.php`, dan seluruh aksi CRUD di `admin/users.php`) menggunakan metode `POST` + verifikasi token CSRF secara *timing-safe* (`hash_equals`).
   - Seluruh kueri basis data menggunakan PDO *prepared statements* (`PDO::ATTR_EMULATE_PREPARES => false`).
6. **Keamanan Unggah Pas Foto 3x4:** Validasi MIME asli (`finfo_file` + `getimagesize`), batas ukuran 2 MB, nama berkas acak, serta blokir eksekusi skrip di `uploads/foto/.htaccess`.

---

## Struktur Berkas

```text
tugas-12/
├── README.md
├── schema.sql                  # Skema tabel users, jurusan, calon_siswa + seed 4 akun demo
├── config/
│   └── database.php            # Koneksi PDO tunggal (getDB)
├── includes/
│   ├── auth_guard.php          # Secure session, requireLogin, requireRole, 403 Forbidden
│   ├── functions.php           # CSRF, flash message, role/status badge, validasi & upload pas foto
│   ├── header.php              # Navigasi multi-role adaptif (mendukung $basePath)
│   └── footer.php              # Footer & validasi form Bootstrap 5
├── assets/
│   ├── css/
│   │   └── style.css           # Tema Forest-Gold-Ivory + styling login, role badge, & 403
│   └── js/
│       └── photo-preview.js    # Preview & validasi pas foto 3x4 di sisi klien
├── uploads/
│   └── foto/
│       ├── .htaccess           # Proteksi non-eksekusi PHP & disable directory listing
│       └── index.html
├── index.php                   # Beranda publik PPDB + CTA Login / Dashboard
├── login.php                   # Halaman login multi-user + kartu kredensial demo
├── logout.php                  # Penghapusan sesi & redirect ke login
├── dashboard_admin.php         # Dashboard khusus Admin
├── dashboard_pegawai.php       # Dashboard operasional Pegawai (antrean Menunggu)
├── dashboard_pengurus.php      # Dashboard eksekutif Pengurus (read-only)
├── dashboard_siswa.php         # Dashboard mandiri Calon Siswa
├── admin/
│   └── users.php               # CRUD Manajemen User khusus Admin (+ proteksi diri)
├── daftar.php                  # Formulir pendaftaran siswa baru + upload pas foto 3x4
├── pendaftar.php               # Daftar pendaftar dengan filter & tombol aksi sesuai role
├── detail.php                  # Detail pendaftar (siswa dibatasi hanya data miliknya)
├── edit.php                    # Edit biodata, pas foto, & status verifikasi (Admin & Pegawai)
└── hapus.php                   # Hapus pendaftar + pas foto via POST + CSRF (Admin)
```

---

## Panduan Instalasi & Menjalankan Lokal

1. **Impor Skema Basis Data:**
   ```bash
   mysql -u root -p < schema.sql
   ```
   *(Atau impor `schema.sql` melalui phpMyAdmin — database `ppdb_smk_cendekia` akan dibuat otomatis beserta 4 akun demo dan 6 data pendaftar contoh.)*

2. **Konfigurasi Koneksi (Opsional):**
   Secara default `config/database.php` terhubung ke `127.0.0.1:3306`, database `ppdb_smk_cendekia`, user `root`, password kosong. Anda dapat menimpanya melalui environment variable:
   - `PPDB_DB_HOST`, `PPDB_DB_PORT`, `PPDB_DB_NAME`, `PPDB_DB_USER`, `PPDB_DB_PASS`.

3. **Jalankan Server PHP Lokal:**
   ```bash
   cd tugas-12
   php -S localhost:8080
   ```
   Lalu buka `http://localhost:8080/login.php` di peramban untuk menguji login tiap role, proteksi 403 antar-role, dan CRUD Manajemen User di `admin/users.php`.
