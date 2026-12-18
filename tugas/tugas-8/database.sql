-- Database Schema & Sample Data
-- SMK Cendekia Teknologi Surabaya — Aplikasi Pendaftaran Siswa Baru (CRUD v1)

CREATE DATABASE IF NOT EXISTS `pendaftaran_siswa_cendekia`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE `pendaftaran_siswa_cendekia`;

CREATE TABLE IF NOT EXISTS `calon_siswa` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(100) NOT NULL,
  `alamat` TEXT NOT NULL,
  `jenis_kelamin` VARCHAR(20) NOT NULL,
  `agama` VARCHAR(30) NOT NULL,
  `sekolah_asal` VARCHAR(100) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `calon_siswa` (`nama`, `alamat`, `jenis_kelamin`, `agama`, `sekolah_asal`) VALUES
  ('Bagas Pratama Putra', 'Jl. Dharmahusada Indah Timur No. 18, Mulyorejo, Surabaya', 'Laki-laki', 'Islam', 'SMPN 19 Surabaya'),
  ('Nadia Kusuma Wardani', 'Perum Taman Pinang Indah Blok C4 No. 11, Sidoarjo', 'Perempuan', 'Islam', 'SMPN 2 Sidoarjo'),
  ('Kevin Andreas Wijaya', 'Jl. Raya Darmo Permai Selatan No. 42, Dukuh Pakis, Surabaya', 'Laki-laki', 'Kristen', 'SMP Kristen Petra 2 Surabaya'),
  ('Aulia Rahmawati', 'Jl. Dr. Wahidin Sudirohusodo No. 75, Kebomas, Gresik', 'Perempuan', 'Islam', 'SMPN 1 Gresik'),
  ('Made Arya Mahendra', 'Jl. Ahmad Yani No. 104, Gedangan, Sidoarjo', 'Laki-laki', 'Hindu', 'SMPN 1 Gedangan Sidoarjo');
