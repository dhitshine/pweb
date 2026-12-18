-- ============================================================================
-- Migrasi Database: Penambahan Kolom Pas Foto 3x4 (Tugas 10 -> Tugas 11)
-- Database : ppdb_smk_cendekia
-- Penulis  : Radhit Akriandra (5025251084)
-- Engine   : MySQL 8+ / MariaDB 10+ (InnoDB, utf8mb4)
-- ============================================================================
--
-- Pernyataan DDL langsung (jika tabel belum memiliki kolom `pas_foto`):
--   ALTER TABLE calon_siswa
--     ADD COLUMN pas_foto VARCHAR(255) NULL AFTER nilai_rata_rata;
--
-- Skrip di bawah bersifat idempoten: aman dijalankan berulang kali tanpa
-- memunculkan galat "Duplicate column name 'pas_foto'".
-- ============================================================================

USE `ppdb_smk_cendekia`;

SET @col_exists := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'calon_siswa'
    AND COLUMN_NAME = 'pas_foto'
);

SET @ddl := IF(
  @col_exists = 0,
  'ALTER TABLE `calon_siswa` ADD COLUMN `pas_foto` VARCHAR(255) NULL AFTER `nilai_rata_rata`',
  'SELECT ''Kolom pas_foto sudah tersedia pada tabel calon_siswa.'' AS info'
);

PREPARE stmt_add_pas_foto FROM @ddl;
EXECUTE stmt_add_pas_foto;
DEALLOCATE PREPARE stmt_add_pas_foto;
