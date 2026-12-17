-- =========================================================================
-- DATABASE DAFTAR MENU DIGITAL - PECEL LELE 3 PUTRA
-- Kompatibel dengan InfinityFree (phpMyAdmin) dan XAMPP/Laragon (MySQL/MariaDB)
--
-- CARA IMPOR DI INFINITYFREE:
-- 1. Buat database dulu di menu "MySQL Databases" pada Control Panel InfinityFree.
-- 2. Buka phpMyAdmin pada database tersebut.
-- 3. Klik tab "Import", pilih file database.sql ini, lalu klik "Go" / "Import".
-- (File ini sengaja TIDAK memakai CREATE DATABASE agar tidak ditolak InfinityFree)
-- =========================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET NAMES utf8mb4;

-- -------------------------------------------------------------------------
-- 1. Tabel Akun Admin / Penjual
-- Login awal: username = admin | password = admin123
-- (Password akan otomatis ditingkatkan ke bcrypt oleh PHP saat login pertama)
-- -------------------------------------------------------------------------
DROP TABLE IF EXISTS `menu`;
DROP TABLE IF EXISTS `kategori`;
DROP TABLE IF EXISTS `info_warung`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `nama_lengkap` VARCHAR(100) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`username`, `password_hash`, `nama_lengkap`) VALUES
('admin', 'sha256:240be518fabd2724ddb6f04eeb1da5967448d7e831c08c8fa822809f74c720a9', 'Pengelola Pecel Lele 3 Putra');

-- -------------------------------------------------------------------------
-- 2. Tabel Informasi Warung
-- -------------------------------------------------------------------------
CREATE TABLE `info_warung` (
  `id` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `nama` VARCHAR(100) NOT NULL,
  `slogan` VARCHAR(200) NOT NULL,
  `jam_buka` VARCHAR(100) NOT NULL,
  `area_singkat` VARCHAR(100) NOT NULL,
  `alamat` TEXT NOT NULL,
  `cara_pesan` TEXT NOT NULL,
  `kontak_pesanan` VARCHAR(50) NOT NULL DEFAULT '',
  `link_google_maps` TEXT NOT NULL,
  `metode_bayar` VARCHAR(150) NOT NULL DEFAULT 'Tunai, QRIS',
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `info_warung` (
  `id`, `nama`, `slogan`, `jam_buka`, `area_singkat`, `alamat`,
  `cara_pesan`, `kontak_pesanan`, `link_google_maps`, `metode_bayar`
) VALUES (
  1,
  'Pecel Lele 3 Putra',
  'Pecel Ayam, Pecel Lele, Mie & Aneka Minuman',
  '17.00 – 00.00 WIB',
  'Labuhan Ratu, Kedaton',
  'Jl. Dakwah No.8, Labuhan Ratu, Kec. Kedaton, Kota Bandar Lampung',
  'Silakan pilih menu di bawah, lalu sampaikan pesanan langsung kepada penjual.',
  '0821 7634 4537',
  'https://www.google.com/maps/search/?api=1&query=Pecel+Lele+3+Putra+Jl.+Dakwah+No.8+Labuhan+Ratu+Kedaton+Bandar+Lampung',
  'Tunai, QRIS'
);

-- -------------------------------------------------------------------------
-- 3. Tabel Kategori Menu
-- -------------------------------------------------------------------------
CREATE TABLE `kategori` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(50) NOT NULL,
  `nama` VARCHAR(100) NOT NULL,
  `urutan` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `kategori` (`id`, `slug`, `nama`, `urutan`) VALUES
(1, 'makanan', 'Makanan', 1),
(2, 'minuman', 'Minuman', 2);

-- -------------------------------------------------------------------------
-- 4. Tabel Daftar Menu
-- Format kolom varian_text:
--   - Harga sama semua varian : Goreng, Bakar
--   - Harga berbeda tiap varian: Kopi Hitam:5000, Kopi Susu:6000
--   - Tanpa varian            : (kosongkan)
-- -------------------------------------------------------------------------
CREATE TABLE `menu` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kategori_id` INT UNSIGNED NOT NULL,
  `nama` VARCHAR(120) NOT NULL,
  `deskripsi` TEXT NOT NULL,
  `harga` INT UNSIGNED NOT NULL DEFAULT 0,
  `varian_text` VARCHAR(255) NOT NULL DEFAULT '',
  `gambar` VARCHAR(255) NOT NULL DEFAULT '',
  `tersedia` TINYINT(1) NOT NULL DEFAULT 1,
  `terlaris` TINYINT(1) NOT NULL DEFAULT 0,
  `urutan` INT NOT NULL DEFAULT 0,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_kategori_id` (`kategori_id`),
  CONSTRAINT `fk_menu_kategori`
    FOREIGN KEY (`kategori_id`) REFERENCES `kategori` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `menu` (
  `kategori_id`, `nama`, `deskripsi`, `harga`, `varian_text`, `gambar`, `tersedia`, `terlaris`, `urutan`
) VALUES
(1, 'Pecel Ayam', 'Ayam bumbu gurih disajikan dengan nasi, sambal, dan lalapan segar.', 21000, 'Goreng, Bakar', 'images/ayam.jpg', 1, 1, 1),
(1, 'Pecel Lele', 'Lele segar digoreng garing atau dibakar, lengkap dengan nasi, sambal, dan lalapan.', 18000, 'Goreng, Bakar', 'images/lele.jpg', 1, 1, 2),
(1, 'Mie Goreng / Rebus', 'Mie instan hangat dimasak sesuai selera, pilihan goreng atau kuah rebus.', 10000, 'Goreng, Rebus', 'images/mie.jpg', 1, 0, 3),
(2, 'Kopi Hitam / Kopi Susu', 'Pilihan kopi hitam seduh hangat atau kopi susu manis.', 5000, 'Kopi Hitam:5000, Kopi Susu:6000', 'images/kopi.jpg', 1, 0, 1),
(2, 'Teh Panas / Dingin', 'Teh manis segar dengan pilihan disajikan panas atau dingin.', 5000, 'Panas, Dingin', 'images/es-teh.jpg', 1, 1, 2),
(2, 'Nutrisari', 'Minuman segar rasa buah Nutrisari.', 6000, 'Dingin, Panas', 'images/nutrisari.jpg', 1, 0, 3),
(2, 'Extra Joss Susu', 'Perpaduan segar Extra Joss dengan susu kental manis dingin.', 6000, '', 'images/extrajoss-susu.jpg', 1, 0, 4),
(2, 'Jeruk Peras', 'Perasan jeruk murni segar, tersedia pilihan dingin atau hangat.', 7000, 'Dingin, Hangat', 'images/es-jeruk.jpg', 1, 0, 5);
