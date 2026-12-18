-- ============================================================================
-- Skema Database: PPDB Online SMK Cendekia Teknologi Surabaya
--                 (Multi-User Login, RBAC, & Manajemen User)
-- Database      : ppdb_smk_cendekia
-- Penulis       : Radhit Akriandra (5025251084)
-- Engine        : MySQL / MariaDB (InnoDB, utf8mb4)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `ppdb_smk_cendekia`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `ppdb_smk_cendekia`;

-- Hapus tabel secara terurut jika ingin inisialisasi ulang bersih
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `calon_siswa`;
DROP TABLE IF EXISTS `jurusan`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. Tabel `users`
-- Menyimpan akun pengguna sistem (multi-role: admin, pegawai, pengurus, siswa)
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_lengkap` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `email` VARCHAR(120) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL COMMENT 'Hash bcrypt via password_hash()',
  `role` ENUM('admin', 'pegawai', 'pengurus', 'siswa') NOT NULL DEFAULT 'siswa',
  `status_aktif` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_users_role` (`role`),
  INDEX `idx_users_status` (`status_aktif`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Tabel `jurusan`
-- Menyimpan kompetensi keahlian dan kuota penerimaan siswa baru
-- ----------------------------------------------------------------------------
CREATE TABLE `jurusan` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `kode_jurusan` VARCHAR(10) NOT NULL UNIQUE,
  `nama_jurusan` VARCHAR(100) NOT NULL,
  `kuota` INT NOT NULL DEFAULT 36,
  `deskripsi` TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Tabel `calon_siswa`
-- Menyimpan data pendaftaran calon peserta didik baru, pas foto 3x4, & status
-- ----------------------------------------------------------------------------
CREATE TABLE `calon_siswa` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `no_registrasi` VARCHAR(30) NOT NULL UNIQUE,
  `user_id` INT NULL,
  `nama_lengkap` VARCHAR(120) NOT NULL,
  `nisn` VARCHAR(20) NOT NULL UNIQUE,
  `jenis_kelamin` ENUM('Laki-laki', 'Perempuan') NOT NULL,
  `tempat_lahir` VARCHAR(60) NOT NULL,
  `tanggal_lahir` DATE NOT NULL,
  `agama` VARCHAR(30) NOT NULL,
  `alamat` TEXT NOT NULL,
  `no_hp` VARCHAR(20) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `sekolah_asal` VARCHAR(120) NOT NULL,
  `nilai_rata_rata` DECIMAL(5,2) NOT NULL,
  `pas_foto` VARCHAR(255) NULL COMMENT 'Nama berkas pas foto 3x4 di uploads/foto/',
  `jurusan_id` INT NOT NULL,
  `status_verifikasi` ENUM('Menunggu', 'Diterima', 'Ditolak') NOT NULL DEFAULT 'Menunggu',
  `catatan_verifikasi` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_calon_siswa_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL
    ON UPDATE CASCADE,
  CONSTRAINT `fk_calon_siswa_jurusan`
    FOREIGN KEY (`jurusan_id`) REFERENCES `jurusan` (`id`)
    ON DELETE RESTRICT
    ON UPDATE CASCADE,
  INDEX `idx_calon_siswa_status` (`status_verifikasi`),
  INDEX `idx_calon_siswa_jurusan` (`jurusan_id`),
  INDEX `idx_calon_siswa_nama` (`nama_lengkap`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SEED DATA AWAL
-- ============================================================================

-- 1. Seed `jurusan` (4 Kompetensi Keahlian SMK Cendekia Teknologi Surabaya)
INSERT INTO `jurusan` (`kode_jurusan`, `nama_jurusan`, `kuota`, `deskripsi`) VALUES
  ('RPL', 'Rekayasa Perangkat Lunak', 72, 'Fokus pada perancangan arsitektur aplikasi web, mobile, basis data relasional, serta rekayasa kualitas perangkat lunak.'),
  ('TKJ', 'Teknik Komputer dan Jaringan', 72, 'Mempelajari administrasi server Linux, routing & switching, keamanan jaringan, serta infrastruktur cloud dasar.'),
  ('DKV', 'Desain Komunikasi Visual', 36, 'Mengembangkan kompetensi desain grafis, ilustrasi digital, fotografi komersial, UI/UX dasar, dan produksi multimedia.'),
  ('SIJA', 'Sistem Informatika Jaringan dan Aplikasi', 36, 'Program 4 tahun yang mengintegrasikan komputasi awan, Internet of Things (IoT), keamanan siber, dan pengembangan SaaS.');

-- 2. Seed `users` (Password menggunakan bcrypt asli dari password_hash PHP)
-- Kredensial demo untuk pengujian 4 role:
--   admin    / admin123
--   pegawai  / pegawai123
--   pengurus / pengurus123
--   siswa    / siswa123
INSERT INTO `users` (`nama_lengkap`, `username`, `email`, `password`, `role`, `status_aktif`) VALUES
  ('Drs. Hendra Wijaya', 'admin', 'admin@smkcendekia.sch.id', '$2y$12$Vma6gWjgCfv5hgEPederVeQ6qox3PA/rjb2.B6ISh65Z9dfVH4jBW', 'admin', 1),
  ('Rina Kusuma, S.Kom.', 'pegawai', 'pegawai@smkcendekia.sch.id', '$2y$12$EZ96L1hDIRuy3zqXHY/SBe8FqLyp1XABGsymHz.nEZriUTxrYF0iS', 'pegawai', 1),
  ('Bambang Prasetyo, M.Pd.', 'pengurus', 'pengurus@smkcendekia.sch.id', '$2y$12$2ZEjJ4fieh3eTwie/.FS1uN6Ch/q3ClWFVv5CsnVAjhL9CmrdOW6O', 'pengurus', 1),
  ('Nadia Safira Putri', 'siswa', 'nadia.safira@pelajar.id', '$2y$12$ZOV5LmS60wTub9T/0hcv0.InKESr2sDnpmCvnGQcbjyhlP.vaksky', 'siswa', 1);

-- 3. Seed `calon_siswa` (6 data pendaftar contoh; baris pertama terhubung ke user `siswa` id=4)
INSERT INTO `calon_siswa` (
  `no_registrasi`, `user_id`, `nama_lengkap`, `nisn`, `jenis_kelamin`,
  `tempat_lahir`, `tanggal_lahir`, `agama`, `alamat`, `no_hp`, `email`,
  `sekolah_asal`, `nilai_rata_rata`, `pas_foto`, `jurusan_id`, `status_verifikasi`, `catatan_verifikasi`
) VALUES
  (
    'PPDB-2026-0001', 4, 'Nadia Safira Putri', '0094817261', 'Perempuan',
    'Surabaya', '2010-03-14', 'Islam', 'Jl. Dharmahusada Indah Barat No. 28, Mulyorejo, Surabaya',
    '081234560101', 'nadia.safira@pelajar.id', 'SMP Negeri 19 Surabaya', 91.40, NULL, 1,
    'Diterima', 'Berkas rapor semester 1-5 lengkap dan memenuhi standar nilai RPL.'
  ),
  (
    'PPDB-2026-0002', NULL, 'Dimas Arya Pratama', '0095128394', 'Laki-laki',
    'Sidoarjo', '2010-07-22', 'Islam', 'Perum Taman Pinang Indah Blok C4 No. 11, Sidoarjo',
    '085648920202', 'dimas.arya@pelajar.id', 'SMP Negeri 1 Sidoarjo', 88.75, NULL, 2,
    'Diterima', 'Lolos verifikasi administrasi dan nilai matematika/IPA sangat baik.'
  ),
  (
    'PPDB-2026-0003', NULL, 'Clarissa Evelyn Tanoto', '0096239415', 'Perempuan',
    'Surabaya', '2010-11-05', 'Kristen', 'Jl. Raya Darmo Permai Selatan No. 52, Sukomanunggal, Surabaya',
    '081330110303', 'clarissa.tanoto@pelajar.id', 'SMP Kristen Petra 2 Surabaya', 93.20, NULL, 3,
    'Menunggu', 'Menunggu verifikasi portofolio karya visual oleh panitia DKV.'
  ),
  (
    'PPDB-2026-0004', NULL, 'Fajar Nugroho Santoso', '0097341528', 'Laki-laki',
    'Gresik', '2010-01-19', 'Islam', 'Jl. Kalimantan No. 14, Gresik Kota Baru, Gresik',
    '082141550404', 'fajar.nugroho@pelajar.id', 'SMP Negeri 1 Gresik', 89.50, NULL, 4,
    'Diterima', 'Diterima pada program 4 tahun SIJA berdasarkan prestasi olimpiade TIK.'
  ),
  (
    'PPDB-2026-0005', NULL, 'Bagas Mahendra Wijaya', '0098452637', 'Laki-laki',
    'Surabaya', '2010-09-30', 'Hindu', 'Jl. Ketintang Baru IV No. 9, Gayungan, Surabaya',
    '087852660505', 'bagas.mahendra@pelajar.id', 'SMP Negeri 22 Surabaya', 84.10, NULL, 1,
    'Menunggu', 'Sedang dalam antrean pengecekan kesesuaian NISN di Dapodik.'
  ),
  (
    'PPDB-2026-0006', NULL, 'Salsa Aulia Rahmadani', '0099563749', 'Perempuan',
    'Mojokerto', '2010-05-12', 'Islam', 'Jl. Majapahit No. 103, Kranggan, Mojokerto',
    '085733770606', 'salsa.aulia@pelajar.id', 'MTs Negeri 1 Kota Mojokerto', 71.80, NULL, 2,
    'Ditolak', 'Nilai rata-rata rapor belum memenuhi ambang batas minimum gelombang 1 (75.00).'
  );
