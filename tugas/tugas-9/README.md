# Tugas 9 — Pemilihan Database Backend (RDBMS vs NoSQL) & Desain PPDB Online SMK Cendekia Teknologi Surabaya

| Identitas | Keterangan |
| :--- | :--- |
| **Nama** | **Radhit Akriandra** |
| **NRP** | **5025251084** |
| **Studi Kasus** | Sistem PPDB Online **SMK Cendekia Teknologi Surabaya** |
| **Database** | MySQL / MariaDB (`ppdb_smk_cendekia`) dengan PHP PDO |

---

## 1. Tujuan Pembelajaran

1. Memahami perbedaan fundamental antara sistem basis data relasional (**RDBMS — MySQL**) dan basis data non-relasional (**NoSQL — MongoDB**).
2. Menganalisis studi kasus **PPDB Online SMK Cendekia Teknologi Surabaya** untuk menentukan arsitektur basis data yang paling tepat.
3. Merancang spesifikasi produk (`SPESIFIKASI.md`), diagram entitas-relasi (ERD), skema SQL (`schema.sql`), serta modul koneksi PHP PDO (`config/database.php`).

---

## 2. Analisis Perbandingan: RDBMS (MySQL) vs NoSQL (MongoDB)

Pemilihan teknologi basis data di sisi backend berpengaruh langsung terhadap konsistensi data, kecepatan pengembangan, kemudahan pelaporan, dan biaya pemeliharaan jangka panjang.

### 2.1 Tabel Perbandingan Teknis

| Aspek | RDBMS — MySQL / MariaDB | NoSQL — MongoDB |
| :--- | :--- | :--- |
| **Model Data** | Relasional berbasis tabel (baris dan kolom) yang saling terhubung melalui Primary Key dan Foreign Key. | Berbasis dokumen (*Document Store*) menggunakan format BSON (representasi biner dari JSON) yang dikelompokkan dalam *collection*. |
| **Skema (*Schema*)** | *Strict / Fixed Schema* — struktur tabel, tipe data, panjang kolom, dan constraint didefinisikan terlebih dahulu lewat DDL (`CREATE TABLE`). | *Dynamic / Schema-less* — setiap dokumen dalam satu *collection* dapat memiliki atribut berbeda tanpa migrasi tabel. |
| **Relasi & JOIN** | Mendukung `INNER JOIN`, `LEFT JOIN`, agregasi kompleks, dan integritas referensial (`FOREIGN KEY`) secara bawaan dan efisien. | Tidak mengutamakan JOIN; relasi umumnya diselesaikan lewat *embedding* dokumen atau operator `$lookup` yang lebih mahal untuk relasi berlapis. |
| **Kepatuhan ACID** | Penuh (*Atomicity, Consistency, Isolation, Durability*) pada engine InnoDB untuk transaksi lintas tabel. | Mendukung transaksi multi-dokumen sejak versi 4.0, namun dirancang terutama untuk operasi atomik pada satu dokumen. |
| **Skalabilitas** | Umumnya *vertical scaling* (peningkatan CPU/RAM/storage), didukung replikasi baca (*read replicas*) dan partisi. | Dirancang untuk *horizontal scaling* (*sharding*) lintas banyak node server secara native. |
| **Bahasa Kueri** | SQL deklaratif standar industri yang konsisten untuk CRUD, agregasi, dan pelaporan. | MongoDB Query Language (MQL) berbasis objek JSON dan *Aggregation Pipeline*. |
| **Kelebihan Utama** | Integritas data tinggi, pencegahan duplikasi lewat normalisasi, sangat matang untuk sistem transaksional dan pelaporan terstruktur. | Fleksibel untuk data semi-terstruktur, iterasi skema cepat, cocok untuk katalog produk heterogen, log, atau analitik berskala sangat besar. |
| **Kekurangan Utama** | Perubahan skema pada tabel raksasa memerlukan migrasi terencana; kurang cocok untuk payload JSON yang selalu berubah bentuk. | Risiko inkonsistensi dan duplikasi data jika desain *embedding* tidak disiplin; penegakan relasi ketat harus ditangani di kode aplikasi. |

---

### 2.2 Perbandingan Pemodelan Data Pendaftar PPDB (SQL vs MongoDB JSON)

Berikut adalah representasi data pendaftar yang sama (**Nadia Safira Putri**) pada kedua paradigma:

#### A. Representasi Relasional (MySQL — Ternormalisasi dalam 3 Tabel)

```sql
-- Tabel `jurusan`
INSERT INTO jurusan (id, kode_jurusan, nama_jurusan, kuota)
VALUES (1, 'RPL', 'Rekayasa Perangkat Lunak', 72);

-- Tabel `users`
INSERT INTO users (id, nama_lengkap, username, email, password, role)
VALUES (4, 'Nadia Safira Putri', 'siswa', 'nadia.safira@pelajar.id', '<bcrypt_hash>', 'siswa');

-- Tabel `calon_siswa` (merujuk `jurusan.id` dan `users.id` lewat Foreign Key)
INSERT INTO calon_siswa (
  no_registrasi, user_id, nama_lengkap, nisn, jenis_kelamin,
  tempat_lahir, tanggal_lahir, agama, alamat, no_hp, email,
  sekolah_asal, nilai_rata_rata, jurusan_id, status_verifikasi, catatan_verifikasi
) VALUES (
  'PPDB-2026-0001', 4, 'Nadia Safira Putri', '0094817261', 'Perempuan',
  'Surabaya', '2010-03-14', 'Islam', 'Jl. Dharmahusada Indah Barat No. 28, Mulyorejo, Surabaya',
  '081234560101', 'nadia.safira@pelajar.id', 'SMP Negeri 19 Surabaya', 91.40, 1,
  'Diterima', 'Berkas rapor semester 1-5 lengkap dan memenuhi standar nilai RPL.'
);
```

#### B. Representasi Dokumen (MongoDB — Collection `calon_siswa`)

```json
{
  "_id": "665f1a9c2e8b4d001f3a1001",
  "no_registrasi": "PPDB-2026-0001",
  "akun": {
    "user_id": "665f1a9c2e8b4d001f3a0004",
    "username": "siswa",
    "role": "siswa"
  },
  "biodata": {
    "nama_lengkap": "Nadia Safira Putri",
    "nisn": "0094817261",
    "jenis_kelamin": "Perempuan",
    "tempat_lahir": "Surabaya",
    "tanggal_lahir": "2010-03-14",
    "agama": "Islam",
    "alamat": "Jl. Dharmahusada Indah Barat No. 28, Mulyorejo, Surabaya",
    "no_hp": "081234560101",
    "email": "nadia.safira@pelajar.id"
  },
  "akademik": {
    "sekolah_asal": "SMP Negeri 19 Surabaya",
    "nilai_rata_rata": 91.4
  },
  "jurusan": {
    "kode_jurusan": "RPL",
    "nama_jurusan": "Rekayasa Perangkat Lunak",
    "kuota": 72
  },
  "verifikasi": {
    "status": "Diterima",
    "catatan": "Berkas rapor semester 1-5 lengkap dan memenuhi standar nilai RPL."
  },
  "created_at": "2026-06-01T08:15:00Z",
  "updated_at": "2026-06-02T10:30:00Z"
}
```

Perhatikan bahwa pada model dokumen MongoDB di atas, apabila pihak sekolah mengubah nama atau kuota jurusan `RPL`, seluruh dokumen pendaftar yang menyimpan salinan objek `jurusan` harus diperbarui satu per satu (atau dipisah lalu digabungkan dengan `$lookup`). Sebaliknya, pada MySQL cukup memperbarui **satu baris** pada tabel `jurusan`.

---

### 2.3 Justifikasi Pemilihan MySQL untuk PPDB Online SMK Cendekia Teknologi

Untuk studi kasus **PPDB Online SMK Cendekia Teknologi Surabaya**, **MySQL (RDBMS)** dipilih karena alasan berikut:

1. **Struktur Data Stabil dan Terstandar:** Atribut biodata siswa, NISN, sekolah asal, nilai rapor, jurusan, dan status verifikasi bersifat tetap mengikuti standar administrasi pendidikan.
2. **Integritas Referensial & Validasi Unik di Tingkat Database:** Constraint `UNIQUE` pada `nisn` dan `no_registrasi` serta `FOREIGN KEY` ke tabel `jurusan` dan `users` menjamin tidak ada pendaftar ganda atau merujuk jurusan yang tidak valid.
3. **Transaksi ACID untuk Kuota & Verifikasi:** Perubahan status penerimaan siswa dan perhitungan sisa kuota jurusan membutuhkan konsistensi data yang ketat.
4. **Kemudahan Pelaporan & Rekapitulasi:** Kueri `JOIN`, `GROUP BY`, dan agregasi statistik per jurusan sangat ringkas di SQL dan langsung mendukung kebutuhan rekapitulasi panitia maupun ekspor laporan PDF.
5. **Ekosistem PHP Native & Hosting Sekolah:** MySQL/MariaDB bersama PHP PDO tersedia secara luas di lingkungan lokal (XAMPP/Laragon/Linux) maupun server hosting sekolah dengan konfigurasi minimal.

---

## 3. Entity Relationship Diagram (ERD)

```text
+---------------------------+              +---------------------------+
|           users           |              |          jurusan          |
+---------------------------+              +---------------------------+
| PK id                     |              | PK id                     |
|    nama_lengkap           |              | UQ kode_jurusan           |
| UQ username               |              |    nama_jurusan           |
| UQ email                  |              |    kuota                  |
|    password (bcrypt)      |              |    deskripsi              |
|    role                   |              +-------------+-------------+
|    status_aktif           |                            | 1
|    created_at             |                            |
+-------------+-------------+                            |
              | 1 (opsional)                             | (wajib)
              | 0..*                                     | 0..*
+-------------v------------------------------------------v-------------+
|                             calon_siswa                              |
+----------------------------------------------------------------------+
| PK id                   | tempat_lahir         | sekolah_asal        |
| UQ no_registrasi        | tanggal_lahir        | nilai_rata_rata     |
| FK user_id (NULL)       | agama                | FK jurusan_id       |
|    nama_lengkap         | alamat               | status_verifikasi   |
| UQ nisn                 | no_hp                | catatan_verifikasi  |
|    jenis_kelamin        | email                | created_at/updated  |
+----------------------------------------------------------------------+
```

Detail lengkap mengenai aktor, modul fungsional, kamus data, peta rute, dan strategi keamanan dapat dibaca pada [SPESIFIKASI.md](./SPESIFIKASI.md).

---

## 4. Kredensial Seed Pengguna (`users`)

Seluruh kata sandi pada [schema.sql](./schema.sql) telah di-hash menggunakan `password_hash(..., PASSWORD_BCRYPT)`:

| Username | Email | Peran (`role`) | Password Pengembangan |
| :--- | :--- | :--- | :--- |
| `admin` | `admin@smkcendekia.sch.id` | `admin` | `AdminCendekia2026!` |
| `pegawai` | `pegawai@smkcendekia.sch.id` | `pegawai` | `PegawaiCendekia2026!` |
| `pengurus` | `pengurus@smkcendekia.sch.id` | `pengurus` | `PengurusCendekia2026!` |
| `siswa` | `nadia.safira@pelajar.id` | `siswa` | `SiswaCendekia2026!` |

---

## 5. Struktur Berkas

```text
tugas-9/
├── README.md           # Analisis RDBMS vs NoSQL, ERD, dan panduan setup
├── SPESIFIKASI.md      # PRD & spesifikasi teknis PPDB SMK Cendekia Teknologi
├── schema.sql          # DDL MySQL & seed data awal (ppdb_smk_cendekia)
└── config/
    └── database.php    # Modul koneksi PDO & skrip uji koneksi mandiri
```

---

## 6. Panduan Instalasi & Uji Koneksi

1. **Impor Skema Database** melalui MySQL CLI atau phpMyAdmin:
   ```bash
   mysql -u root -p < schema.sql
   ```
   Perintah ini otomatis membuat database `ppdb_smk_cendekia`, tiga tabel (`users`, `jurusan`, `calon_siswa`), 4 kompetensi keahlian (`RPL`, `TKJ`, `DKV`, `SIJA`), 4 akun pengguna, dan 6 data pendaftar contoh.

2. **Sesuaikan Konfigurasi Koneksi (Opsional):**
   Secara default `config/database.php` membaca `127.0.0.1:3306`, user `root`, password kosong, atau dapat diatur lewat variabel lingkungan:
   - `PPDB_DB_HOST`
   - `PPDB_DB_PORT`
   - `PPDB_DB_NAME`
   - `PPDB_DB_USER`
   - `PPDB_DB_PASS`

3. **Uji Koneksi melalui CLI atau Browser:**
   ```bash
   php config/database.php
   ```
   Atau jalankan server lokal PHP:
   ```bash
   php -S localhost:8080
   ```
   Lalu buka `http://localhost:8080/config/database.php` untuk melihat status koneksi beserta jumlah baris pada setiap tabel.
