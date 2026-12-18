# Spesifikasi Sistem & PRD — PPDB Online SMK Cendekia Teknologi Surabaya

| Informasi Dokumen | Keterangan |
| :--- | :--- |
| **Nama Produk** | Portal PPDB Online SMK Cendekia Teknologi Surabaya |
| **Versi Dokumen** | 1.0 (Fondasi Basis Data & Arsitektur Backend) |
| **Penulis** | **Radhit Akriandra** |
| **NRP** | **5025251084** |
| **Basis Data** | MySQL / MariaDB (`ppdb_smk_cendekia`) via PHP PDO |

---

## 1. Visi & Latar Belakang Produk

**SMK Cendekia Teknologi Surabaya** menerima ratusan pendaftar setiap tahun ajaran baru untuk empat kompetensi keahlian unggulan: **RPL**, **TKJ**, **DKV**, dan **SIJA**. Pencatatan manual berbasis formulir kertas dan spreadsheet terpisah menimbulkan beberapa masalah operasional:

1. Duplikasi data pendaftar karena tidak ada validasi otomatis terhadap **NISN** dan nomor registrasi.
2. Keterlambatan pemantauan kuota jurusan secara real-time saat pendaftaran berlangsung.
3. Kesulitan melacak riwayat verifikasi berkas oleh panitia PPDB dan mencetak bukti pendaftaran resmi.

Portal **PPDB Online SMK Cendekia Teknologi Surabaya** dirancang sebagai sistem terpusat berbasis web (PHP + MySQL) yang menjamin integritas data pendaftar, transparansi kuota, pemisahan hak akses multi-role, serta kesiapan perluasan fitur hingga unggah pas foto, autentikasi RBAC, dan ekspor laporan PDF.

---

## 2. Aktor & Matriks Hak Akses

Sistem dirancang mendukung empat peran utama (`users.role`) agar selaras dengan tahapan pengembangan lanjutan:

| Peran (`role`) | Deskripsi Aktor | Hak Akses Utama |
| :--- | :--- | :--- |
| **`admin`** | Administrator Sistem / Ketua Panitia PPDB | Akses penuh: kelola akun pengguna, kelola kuota jurusan, CRUD seluruh pendaftar, verifikasi status, dan cetak laporan rekap. |
| **`pegawai`** | Staf Tata Usaha / Verifikator Berkas | Melihat seluruh pendaftar, memperbarui biodata jika ada koreksi, mengubah status verifikasi (`Menunggu`, `Diterima`, `Ditolak`), dan menulis catatan verifikasi. |
| **`pengurus`** | Kepala Sekolah / Wakil Kepala Bidang Kesiswaan | Akses baca dan analitik: memantau statistik pendaftar per jurusan, keterisian kuota, serta mengunduh laporan hasil seleksi. |
| **`siswa`** | Calon Peserta Didik Baru | Mengisi formulir pendaftaran mandiri, melihat nomor registrasi, memperbarui berkas/foto (tahap lanjutan), dan memantau status verifikasi miliknya. |

---

## 3. Modul Fungsional

### Modul 1 — Dashboard & Informasi Kuota (`index.php`)
- Menampilkan ringkasan metrik PPDB secara langsung dari basis data: total pendaftar, jumlah status `Menunggu`, `Diterima`, dan `Ditolak`.
- Menampilkan kartu informasi 4 jurusan (RPL, TKJ, DKV, SIJA) lengkap dengan deskripsi, kuota maksimal, jumlah pendaftar saat ini, serta persentase keterisian kuota.

### Modul 2 — Pendaftaran Calon Siswa (`daftar.php`)
- Menghasilkan `no_registrasi` unik otomatis berformat `PPDB-YYYY-XXXX`.
- Mengambil daftar jurusan aktif secara dinamis dari tabel `jurusan`.
- Memvalidasi kelengkapan biodata, format NISN (10 digit numerik), rentang nilai rata-rata (`0.00`–`100.00`), format email, dan nomor HP di sisi klien maupun server.
- Menolak pendaftaran ganda berdasarkan keunikan `nisn`.

### Modul 3 — Manajemen & Pencarian Pendaftar (`pendaftar.php`)
- Menampilkan tabel pendaftar responsif hasil `JOIN` antara `calon_siswa` dan `jurusan`.
- Menyediakan pencarian berdasarkan kata kunci (`nama_lengkap`, `no_registrasi`, `nisn`, `sekolah_asal`).
- Menyediakan filter kombinasi berdasarkan `jurusan_id` dan `status_verifikasi`.

### Modul 4 — Pembaruan Data & Verifikasi (`edit.php`)
- Memungkinkan panitia mengoreksi data pendaftar serta mengubah `status_verifikasi` (`Menunggu`, `Diterima`, `Ditolak`) beserta `catatan_verifikasi`.
- Mencatat waktu pembaruan terakhir secara otomatis melalui kolom `updated_at`.

### Modul 5 — Penghapusan Data Aman (`hapus.php`)
- Menghapus data pendaftar hanya melalui permintaan `POST` yang dilengkapi token CSRF valid dan konfirmasi eksplisit di antarmuka pengguna.

### Roadmap Ekstensi (Kompatibilitas Skema)
Skema `ppdb_smk_cendekia` telah disiapkan agar mudah dikembangkan pada pertemuan berikutnya tanpa merombak tabel inti:
- **Tahap Unggah Berkas:** Penambahan kolom `foto` pada `calon_siswa` untuk pas foto pendaftar.
- **Tahap Multi-User RBAC:** Tabel `users` dan kolom `calon_siswa.user_id` sudah tersedia untuk autentikasi sesi dan pembatasan akses berbasis peran.
- **Tahap Pelaporan PDF:** Struktur relasional `calon_siswa` + `jurusan` siap digunakan langsung untuk pembuatan kartu peserta dan laporan rekapitulasi berbasis FPDF.

---

## 4. Desain Basis Data (ERD & Kamus Tabel)

### Diagram Entitas-Relasi (ERD)

```text
+----------------------------------+          +--------------------------------------+
|              users               |          |               jurusan                |
+----------------------------------+          +--------------------------------------+
| PK  id                INT        |          | PK  id                INT            |
|     nama_lengkap      VARCHAR100 |          | UQ  kode_jurusan      VARCHAR10      |
| UQ  username          VARCHAR50  |          |     nama_jurusan      VARCHAR100     |
| UQ  email             VARCHAR120 |          |     kuota             INT            |
|     password          VARCHAR255 |          |     deskripsi         TEXT           |
|     role              ENUM       |          +-------------------+------------------+
|     status_aktif      TINYINT(1) |                              |
|     created_at        TIMESTAMP  |                              | 1
+----------------+-----------------+                              |
                 | 1                                              |
                 | (opsional / ON DELETE SET NULL)                | (wajib / ON DELETE RESTRICT)
                 | 0..*                                           | 0..*
+----------------v------------------------------------------------v------------------+
|                                    calon_siswa                                     |
+------------------------------------------------------------------------------------+
| PK  id                  INT               |     no_hp               VARCHAR20      |
| UQ  no_registrasi       VARCHAR30         |     email               VARCHAR120     |
| FK  user_id             INT (NULL)        |     sekolah_asal        VARCHAR120     |
|     nama_lengkap        VARCHAR120        |     nilai_rata_rata     DECIMAL(5,2)   |
| UQ  nisn                VARCHAR20         | FK  jurusan_id          INT (NOT NULL) |
|     jenis_kelamin       ENUM              |     status_verifikasi   ENUM           |
|     tempat_lahir        VARCHAR60         |     catatan_verifikasi  TEXT (NULL)    |
|     tanggal_lahir       DATE              |     created_at          TIMESTAMP      |
|     agama               VARCHAR30         |     updated_at          TIMESTAMP      |
|     alamat              TEXT              |                                        |
+------------------------------------------------------------------------------------+
```

### Kamus Data

#### a. Tabel `users`
| Kolom | Tipe Data | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `INT` | `PRIMARY KEY, AUTO_INCREMENT` | ID unik pengguna |
| `nama_lengkap` | `VARCHAR(100)` | `NOT NULL` | Nama lengkap pemilik akun |
| `username` | `VARCHAR(50)` | `NOT NULL, UNIQUE` | Nama login unik |
| `email` | `VARCHAR(120)` | `NOT NULL, UNIQUE` | Alamat email aktif |
| `password` | `VARCHAR(255)` | `NOT NULL` | Hash bcrypt dari `password_hash()` |
| `role` | `ENUM('admin','pegawai','pengurus','siswa')` | `NOT NULL, DEFAULT 'siswa'` | Peran otorisasi |
| `status_aktif` | `TINYINT(1)` | `NOT NULL, DEFAULT 1` | `1` aktif, `0` nonaktif |
| `created_at` | `TIMESTAMP` | `DEFAULT CURRENT_TIMESTAMP` | Waktu pembuatan akun |

#### b. Tabel `jurusan`
| Kolom | Tipe Data | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `INT` | `PRIMARY KEY, AUTO_INCREMENT` | ID unik jurusan |
| `kode_jurusan` | `VARCHAR(10)` | `NOT NULL, UNIQUE` | Kode singkat (`RPL`, `TKJ`, `DKV`, `SIJA`) |
| `nama_jurusan` | `VARCHAR(100)` | `NOT NULL` | Nama resmi kompetensi keahlian |
| `kuota` | `INT` | `NOT NULL, DEFAULT 36` | Kapasitas maksimum siswa diterima |
| `deskripsi` | `TEXT` | `NULL` | Ringkasan profil kompetensi |

#### c. Tabel `calon_siswa`
| Kolom | Tipe Data | Constraint | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `INT` | `PRIMARY KEY, AUTO_INCREMENT` | ID unik pendaftar |
| `no_registrasi` | `VARCHAR(30)` | `NOT NULL, UNIQUE` | Nomor pendaftaran otomatis (`PPDB-2026-0001`) |
| `user_id` | `INT` | `NULL, FK -> users.id (SET NULL)` | Tautan opsional ke akun siswa |
| `nama_lengkap` | `VARCHAR(120)` | `NOT NULL` | Nama sesuai ijazah/rapor |
| `nisn` | `VARCHAR(20)` | `NOT NULL, UNIQUE` | Nomor Induk Siswa Nasional |
| `jenis_kelamin` | `ENUM('Laki-laki','Perempuan')` | `NOT NULL` | Jenis kelamin |
| `tempat_lahir` | `VARCHAR(60)` | `NOT NULL` | Kota/kabupaten tempat lahir |
| `tanggal_lahir` | `DATE` | `NOT NULL` | Tanggal lahir (`YYYY-MM-DD`) |
| `agama` | `VARCHAR(30)` | `NOT NULL` | Agama yang dianut |
| `alamat` | `TEXT` | `NOT NULL` | Alamat domisili lengkap |
| `no_hp` | `VARCHAR(20)` | `NOT NULL` | Nomor telepon/WhatsApp aktif |
| `email` | `VARCHAR(120)` | `NOT NULL` | Email pendaftar/wali |
| `sekolah_asal` | `VARCHAR(120)` | `NOT NULL` | Nama SMP/MTs asal |
| `nilai_rata_rata` | `DECIMAL(5,2)` | `NOT NULL` | Rata-rata nilai rapor (0.00–100.00) |
| `jurusan_id` | `INT` | `NOT NULL, FK -> jurusan.id (RESTRICT)` | Jurusan pilihan |
| `status_verifikasi` | `ENUM('Menunggu','Diterima','Ditolak')` | `NOT NULL, DEFAULT 'Menunggu'` | Status seleksi administrasi |
| `catatan_verifikasi` | `TEXT` | `NULL` | Catatan dari verifikator |
| `created_at` | `TIMESTAMP` | `DEFAULT CURRENT_TIMESTAMP` | Waktu pendaftaran masuk |
| `updated_at` | `TIMESTAMP` | `ON UPDATE CURRENT_TIMESTAMP` | Waktu terakhir diubah |

---

## 5. Peta Rute / Endpoint Aplikasi

| Rute | Metode | Fungsi |
| :--- | :--- | :--- |
| `/index.php` | `GET` | Beranda PPDB, ringkasan statistik, dan status kuota per jurusan |
| `/daftar.php` | `GET`, `POST` | Formulir pendaftaran calon siswa baru dan penyimpanan data |
| `/pendaftar.php` | `GET` | Daftar seluruh pendaftar dengan pencarian (`q`), filter `jurusan_id`, dan `status` |
| `/edit.php?id={id}` | `GET`, `POST` | Formulir edit data calon siswa dan pembaruan status verifikasi |
| `/hapus.php` | `POST` | Penghapusan data pendaftar berdasarkan `id` dengan verifikasi token CSRF |
| `/config/database.php` | `GET` / CLI | Modul koneksi PDO dan diagnostik keterhubungan basis data |

---

## 6. Rencana Keamanan Sistem

1. **Pencegahan SQL Injection:** Seluruh kueri menggunakan PHP **PDO Prepared Statements** dengan `PDO::ATTR_EMULATE_PREPARES => false` sehingga parameter dipisahkan secara ketat dari struktur SQL.
2. **Pencegahan XSS (Cross-Site Scripting):** Seluruh keluaran dinamis pada HTML di-escape menggunakan fungsi helper berbasis `htmlspecialchars($str, ENT_QUOTES, 'UTF-8')`.
3. **Pencegahan CSRF (Cross-Site Request Forgery):** Setiap formulir mutasi data (`daftar.php`, `edit.php`, `hapus.php`) wajib menyertakan token CSRF per-sesi yang diverifikasi menggunakan `hash_equals()`.
4. **Keamanan Kredensial:** Kata sandi pada tabel `users` disimpan menggunakan algoritma **bcrypt** (`password_hash(..., PASSWORD_BCRYPT)`), tidak pernah dalam bentuk teks biasa.
5. **Integritas Referensial:** Penggunaan `FOREIGN KEY` dengan aturan `ON DELETE RESTRICT` pada `jurusan_id` mencegah terhapusnya jurusan yang masih memiliki pendaftar aktif.
