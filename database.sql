-- ==========================================================
-- PAWHOME — DATABASE SCHEMA & SEED DATA (MySQL / MariaDB)
-- Proyek Pemrograman Web Dasar
-- ==========================================================

CREATE DATABASE IF NOT EXISTS `pawhome_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `pawhome_db`;

-- Nonaktifkan sementara cek foreign key agar aman saat import ulang
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `applications`;
DROP TABLE IF EXISTS `rescue_reports`;
DROP TABLE IF EXISTS `fosters`;
DROP TABLE IF EXISTS `pets`;
DROP TABLE IF EXISTS `admins`;
SET FOREIGN_KEY_CHECKS = 1;

-- ==========================================================
-- 1. TABEL ADMIN
--    Akun default: username = admin | password = admin123
-- ==========================================================
CREATE TABLE `admins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `nama_lengkap` VARCHAR(100) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `admins` (`username`, `password`, `nama_lengkap`) VALUES
('admin', SHA2('admin123', 256), 'Admin PawHome Semarang');

-- ==========================================================
-- 2. TABEL HEWAN (KATALOG ANABUL)
-- ==========================================================
CREATE TABLE `pets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `species` ENUM('Kucing', 'Anjing') NOT NULL DEFAULT 'Kucing',
  `breed` VARCHAR(100) NOT NULL,
  `age` VARCHAR(50) NOT NULL,
  `gender` ENUM('Jantan', 'Betina') NOT NULL DEFAULT 'Betina',
  `vaccinated` TINYINT(1) NOT NULL DEFAULT 0,
  `sterilized` TINYINT(1) NOT NULL DEFAULT 0,
  `tags` VARCHAR(255) NOT NULL DEFAULT '',
  `bio` TEXT NOT NULL,
  `img` VARCHAR(255) NOT NULL,
  `status` ENUM('Tersedia', 'Diadopsi') NOT NULL DEFAULT 'Tersedia',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `pets` (`name`, `species`, `breed`, `age`, `gender`, `vaccinated`, `sterilized`, `tags`, `bio`, `img`, `status`) VALUES
(
  'Mochi', 'Kucing', 'Domestik Calico', '8 Bulan', 'Betina', 1, 1,
  'TukangTidur,Manja,CocokDiKos',
  'Mochi suka tidur di dekat jendela sore hari dan sangat tenang saat diajak tinggal di kamar kos.',
  'https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?auto=format&fit=crop&w=700&q=80',
  'Tersedia'
),
(
  'Bobo', 'Anjing', 'Mix Golden', '1 Tahun', 'Jantan', 1, 0,
  'Aktif,RamahAnak,Penurut',
  'Bobo ceria, cepat belajar perintah dasar, dan paling senang diajak jalan pagi di taman.',
  'https://images.unsplash.com/photo-1552053831-71594a27632d?auto=format&fit=crop&w=700&q=80',
  'Tersedia'
),
(
  'Oyen', 'Kucing', 'Domestik Oren', '1.5 Tahun', 'Jantan', 1, 1,
  'Kalem,DoyanMakan,AntiGalak',
  'Berbeda dari stereotip kucing oren, Oyen justru super kalem, ramah ke tamu, dan suka dielus dagunya.',
  'https://images.unsplash.com/photo-1574158622682-e40e69881006?auto=format&fit=crop&w=700&q=80',
  'Tersedia'
),
(
  'Luna', 'Kucing', 'British Shorthair Mix', '10 Bulan', 'Betina', 1, 0,
  'Kalem,CocokDiKos,Bersih',
  'Luna berbulu lembut, terbiasa menggunakan litter box, dan senang menemani saat bekerja di depan laptop.',
  'https://images.unsplash.com/photo-1519052537078-e6302a4968d4?auto=format&fit=crop&w=700&q=80',
  'Tersedia'
),
(
  'Milo', 'Anjing', 'Poodle Mix', '9 Bulan', 'Jantan', 1, 1,
  'Cerdas,Playful,Indoor',
  'Milo berukuran kecil, bulunya tidak mudah rontok, dan sangat antusias bermain lempar bola kecil.',
  'https://images.unsplash.com/photo-1583511655857-d19b40a7a54e?auto=format&fit=crop&w=700&q=80',
  'Tersedia'
),
(
  'Coco', 'Anjing', 'Corgi Mix', '1.2 Tahun', 'Betina', 0, 0,
  'Ceria,Ramah,Penjaga',
  'Coco punya energi positif yang menular, akrab dengan anjing lain, dan siap menjadi teman setia keluarga.',
  'https://images.unsplash.com/photo-1548199973-03cce0bbc87b?auto=format&fit=crop&w=700&q=80',
  'Tersedia'
);

-- ==========================================================
-- 3. TABEL PENGAJUAN ADOPSI
-- ==========================================================
CREATE TABLE `applications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pet_id` INT UNSIGNED NULL,
  `pet_name` VARCHAR(100) NOT NULL,
  `adopter` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(30) NOT NULL,
  `residence` VARCHAR(100) NOT NULL,
  `reason` TEXT NULL,
  `status` ENUM('Menunggu', 'Disetujui', 'Ditolak') NOT NULL DEFAULT 'Menunggu',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_applications_pet` (`pet_id`),
  CONSTRAINT `fk_applications_pet`
    FOREIGN KEY (`pet_id`) REFERENCES `pets` (`id`)
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `applications` (`pet_id`, `pet_name`, `adopter`, `phone`, `residence`, `reason`, `status`) VALUES
(1, 'Mochi', 'Siti Rahma', '081234567890', 'Kos Pet-Friendly', 'Ingin punya teman yang tenang di kamar kos.', 'Menunggu');

-- ==========================================================
-- 4. TABEL LAPORAN RESCUE
-- ==========================================================
CREATE TABLE `rescue_reports` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reporter` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(30) NOT NULL,
  `species` ENUM('Kucing', 'Anjing') NOT NULL DEFAULT 'Kucing',
  `condition_label` VARCHAR(100) NOT NULL,
  `location` VARCHAR(255) NOT NULL,
  `notes` TEXT NOT NULL,
  `status` ENUM('Menunggu', 'Tim Meluncur', 'Selesai') NOT NULL DEFAULT 'Menunggu',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `rescue_reports` (`reporter`, `phone`, `species`, `condition_label`, `location`, `notes`, `status`, `created_at`) VALUES
('Bagas', '085611223344', 'Kucing', 'Anak Hewan Sendirian', 'Jl. Prof. Soedarto, Tembalang', 'Anak kucing usia sekitar 2 bulan berteduh dekat halte.', 'Tim Meluncur', NOW() - INTERVAL 25 MINUTE),
('Rina', '082199887766', 'Anjing', 'Terlantar / Butuh Rumah', 'Taman Indonesia Kaya, Semarang', 'Anjing lokal jinak, tampak lapar namun tidak agresif.', 'Menunggu', NOW() - INTERVAL 1 HOUR);

-- ==========================================================
-- 5. TABEL PENDAFTARAN FOSTER SEMENTARA
-- ==========================================================
CREATE TABLE `fosters` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(30) NOT NULL,
  `area` VARCHAR(150) NOT NULL,
  `status` ENUM('Menunggu', 'Aktif') NOT NULL DEFAULT 'Menunggu',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `fosters` (`name`, `phone`, `area`, `status`) VALUES
('Dinda Lestari', '081344556677', 'Banyumanik, Semarang', 'Aktif');