-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Server version:               8.0.30 - MySQL Community Server - GPL
-- Server OS:                    Win64
-- HeidiSQL Version:             12.1.0.6537
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


-- Dumping database structure for nayutahu_db
CREATE DATABASE IF NOT EXISTS `nayutahu_db` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;
USE `nayutahu_db`;

-- Dumping structure for table nayutahu_db.admin
CREATE TABLE IF NOT EXISTS `admin` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table nayutahu_db.admin: ~0 rows (approximately)
INSERT INTO `admin` (`id`, `username`, `password`, `created_at`) VALUES
	(1, 'admin', '$2y$10$ihiNSGJkJE6YNnMsX6v5bufreT3uOoSbVzwp7dEzjdG/.5cHQPAmS', '2025-12-22 09:05:07');

-- Dumping structure for table nayutahu_db.hero_slides
CREATE TABLE IF NOT EXISTS `hero_slides` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `gambar` varchar(255) NOT NULL COMMENT 'Nama file di folder uploads/',
  `alt_text` varchar(255) NOT NULL DEFAULT '',
  `urutan` tinyint unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table nayutahu_db.hero_slides: ~4 rows (approximately)
INSERT INTO `hero_slides` (`id`, `gambar`, `alt_text`, `urutan`, `created_at`) VALUES
	(1, 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=1180&q=80', 'Olahan Tahu', 1, '2026-05-04 07:32:42'),
	(2, 'https://images.unsplash.com/photo-1563379091339-03246963d9d6?auto=format&fit=crop&w=1180&q=80', 'Olahan Tahu Variasi', 2, '2026-05-04 07:32:42'),
	(3, 'https://images.unsplash.com/photo-1546833999-b9f581a1996d?auto=format&fit=crop&w=1180&q=80', 'Tahu Goreng', 3, '2026-05-04 07:32:42'),
	(4, 'https://images.unsplash.com/photo-1594041680534-e8c8cdebd659?auto=format&fit=crop&w=1180&q=80', 'Olahan Tahu Kreatif', 4, '2026-05-04 07:32:42');

-- Dumping structure for table nayutahu_db.marketing_settings
CREATE TABLE IF NOT EXISTS `marketing_settings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(50) NOT NULL,
  `setting_value` longtext NOT NULL,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table nayutahu_db.marketing_settings: ~0 rows (approximately)
INSERT INTO `marketing_settings` (`id`, `setting_key`, `setting_value`, `updated_at`) VALUES
	(1, 'marketing_data', '{\r\n  "hero": {\r\n    "eyebrow": "Produk Unggulan Minggu Ini",\r\n    "title": "Tahu <span class=\\"mkt-highlight\\">Segar</span> Setiap Hari,<br>Langsung dari Dapur",\r\n    "subtitle": "Dibuat dari kedelai pilihan, tanpa pengawet. Rasa autentik yang sudah dipercaya ribuan pelanggan.",\r\n    "badge": "Halal & Segar",\r\n    "ctaText": "Pesan via WhatsApp",\r\n    "ctaPhone": "6281234567890",\r\n    "ctaMessage": "Halo, saya ingin pesan produk N.Ayu Tahu Varian",\r\n    "image": ""\r\n  },\r\n  "promos": [\r\n    {\r\n      "id": 1,\r\n      "name": "Tahu Crispy Original",\r\n      "desc": "Renyah di luar, lembut di dalam. Cocok buat camilan seharian.",\r\n      "priceOld": 19000,\r\n      "priceNew": 15000,\r\n      "badgeText": "HEMAT 20%",\r\n      "badgeColor": "",\r\n      "emoji": "🟡",\r\n      "bgClass": "bg-coral",\r\n      "image": "",\r\n      "featured": false,\r\n      "waMessage": "Halo, saya mau pesan Tahu Crispy Original"\r\n    },\r\n    {\r\n      "id": 2,\r\n      "name": "Tahu Isi Sayuran",\r\n      "desc": "Diisi sayuran segar pilihan, dimasak dengan bumbu rahasia turun-temurun.",\r\n      "priceOld": 0,\r\n      "priceNew": 20000,\r\n      "badgeText": "TERLARIS",\r\n      "badgeColor": "mkt-badge-green",\r\n      "emoji": "🟢",\r\n      "bgClass": "bg-green",\r\n      "image": "",\r\n      "featured": true,\r\n      "waMessage": "Halo, saya mau pesan Tahu Isi Sayuran"\r\n    },\r\n    {\r\n      "id": 3,\r\n      "name": "Tahu Katsu Sambal Matah",\r\n      "desc": "Crispy khas Jepang, disajikan dengan sambal matah Bali yang segar.",\r\n      "priceOld": 0,\r\n      "priceNew": 25000,\r\n      "badgeText": "BARU",\r\n      "badgeColor": "mkt-badge-amber",\r\n      "emoji": "🟠",\r\n      "bgClass": "bg-amber",\r\n      "image": "",\r\n      "featured": false,\r\n      "waMessage": "Halo, saya mau pesan Tahu Katsu Sambal Matah"\r\n    }\r\n  ],\r\n  "proof": {\r\n    "eyebrow": "Sudah Terpercaya",\r\n    "title": "Dipercaya Ribuan Pelanggan Setia",\r\n    "desc": "N.Ayu Tahu Varian hadir sejak 2018, melayani pelanggan dari seluruh Kota Medan.",\r\n    "stats": [\r\n      {"num": "2.5K+", "label": "Pelanggan"},\r\n      {"num": "6+", "label": "Varian"},\r\n      {"num": "4.9", "label": "Rating"}\r\n    ],\r\n    "reviews": [\r\n      {"stars": 5, "text": "Tahu crispy-nya enak banget, anak-anak suka!", "name": "Ibu Sari, Medan Baru"},\r\n      {"stars": 5, "text": "Sudah langganan 3 tahun, kualitasnya konsisten.", "name": "Pak Budi, Sunggal"}\r\n    ]\r\n  },\r\n  "banners": [\r\n    {\r\n      "type": "green",\r\n      "title": "Gratis Ongkir Area Medan",\r\n      "sub": "Min. pembelian Rp 50.000. Hubungi kami via WhatsApp untuk konfirmasi.",\r\n      "ctaText": "Chat WhatsApp",\r\n      "ctaPhone": "6281234567890",\r\n      "ctaMessage": "Halo, saya mau tanya soal gratis ongkir",\r\n      "icon": "📦"\r\n    },\r\n    {\r\n      "type": "blue",\r\n      "title": "Paket Hemat Mingguan",\r\n      "sub": "Langganan mingguan dan dapatkan diskon khusus hingga 15% untuk semua varian.",\r\n      "ctaText": "Lihat Paket",\r\n      "ctaPhone": "6281234567890",\r\n      "ctaMessage": "Halo, saya tertarik dengan Paket Hemat Mingguan",\r\n      "icon": "🎁"\r\n    }\r\n  ]\r\n}', '2026-04-09 01:26:38');

-- Dumping structure for table nayutahu_db.pengaturan
CREATE TABLE IF NOT EXISTS `pengaturan` (
  `id` int NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(60) NOT NULL,
  `setting_value` longtext,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table nayutahu_db.pengaturan: ~4 rows (approximately)
INSERT INTO `pengaturan` (`id`, `setting_key`, `setting_value`, `updated_at`) VALUES
	(1, 'wa_number', '6281234567890', '2026-04-10 09:28:53'),
	(2, 'toko_nama', 'N.Ayu Tahu', '2026-04-10 09:28:53'),
	(3, 'hero_slides', '[{"id":"slide_69f854f19f19e","gambar":"uploads\\/img_69f854f19ef087.74292969.jpeg","alt":"Hero Image","urutan":1},{"id":"slide_69f854fede269","gambar":"uploads\\/img_69f854feddfc90.07874690.jpeg","alt":"Hero Image","urutan":2},{"id":"slide_69f85507bc8fd","gambar":"uploads\\/img_69f85507bc6853.31620977.jpeg","alt":"Hero Image","urutan":3},{"id":"slide_69f8551362628","gambar":"uploads\\/img_69f855135e9b62.44100891.jpeg","alt":"Hero Image","urutan":4}]', '2026-05-04 08:13:07'),
	(11, 'about_image', 'img_69f855ce3f0ad1.42980882.jpeg', '2026-05-04 08:16:14'),
	(14, 'master_password', 'admin123', '2026-05-14 14:34:12'),
	(21, 'stock_enabled', '0', '2026-05-12 09:58:53');

-- Dumping structure for table nayutahu_db.pesanan
CREATE TABLE IF NOT EXISTS `pesanan` (
  `id` int NOT NULL AUTO_INCREMENT,
  `kode` varchar(32) NOT NULL,
  `nama` varchar(150) NOT NULL,
  `hp` varchar(30) NOT NULL,
  `alamat` text,
  `catatan` text,
  `items` json NOT NULL,
  `subtotal` bigint NOT NULL DEFAULT '0',
  `diskon` bigint NOT NULL DEFAULT '0',
  `total` bigint NOT NULL DEFAULT '0',
  `metode_bayar` varchar(60) DEFAULT '',
  `metode_kirim` varchar(60) DEFAULT '',
  `kode_promo` varchar(50) DEFAULT '',
  `bukti_bayar` varchar(255) DEFAULT NULL,
  `status` enum('pending','dikonfirmasi','ditolak') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode` (`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table nayutahu_db.pesanan: ~0 rows (approximately)

-- Dumping structure for table nayutahu_db.produk
CREATE TABLE IF NOT EXISTS `produk` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  `deskripsi` text,
  `harga` decimal(10,2) NOT NULL,
  `gambar` varchar(255) DEFAULT 'default_product.jpg',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `stok` int NOT NULL DEFAULT '-1' COMMENT '-1=tidak diatur',
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table nayutahu_db.produk: ~3 rows (approximately)
INSERT INTO `produk` (`id`, `nama`, `deskripsi`, `harga`, `gambar`, `created_at`, `stok`, `updated_at`) VALUES
	(15, 'Tahu Varian Ayam Suwir mercon', 'Tahu varian ayam suwir mercon dengan ayam segar dan cabai segar.', 3000.00, 'img_69f8577e0e4de4.35453400.jpeg', '2026-04-10 09:27:14', -1, '2026-05-12 09:58:30'),
	(16, 'Tahu Varian Tetelan Daging sapi', 'Tahu yang diisi dengan tetelan daging sapi, dimasak dengan bumbu rahasia.', 3000.00, 'img_69f8585b5d7dc2.55823192.jpeg', '2026-04-10 09:27:14', -1, '2026-05-12 09:58:30'),
	(17, 'Tahu Varian Ampela Rawit', 'Tahu varian ampela rawit dengan bumbu khas dan citarasa yang ountentik.', 30000.00, 'img_69f859132f71d1.27471530.jpeg', '2026-04-10 09:27:14', -1, '2026-05-12 09:58:30');

-- Dumping structure for table nayutahu_db.promo
CREATE TABLE IF NOT EXISTS `promo` (
  `id` int NOT NULL AUTO_INCREMENT,
  `judul` varchar(200) NOT NULL,
  `label` varchar(60) DEFAULT '',
  `persen_diskon` tinyint NOT NULL DEFAULT '0',
  `kode_diskon` varchar(30) DEFAULT '',
  `berlaku_hingga` datetime DEFAULT NULL,
  `deskripsi` text,
  `deskripsi_pendek` varchar(300) DEFAULT '',
  `aktif` tinyint(1) NOT NULL DEFAULT '1',
  `gambar` varchar(500) DEFAULT '',
  `gambar_strip` varchar(500) DEFAULT '',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `disc_scope` varchar(10) NOT NULL DEFAULT 'all' COMMENT 'all = semua produk, select = produk pilihan',
  `disc_products` text COMMENT 'Comma-separated product IDs jika disc_scope = select',
  `persen_diskon_kode` int NOT NULL DEFAULT '0',
  `min_qty` int NOT NULL DEFAULT '0',
  `min_variant` int NOT NULL DEFAULT '0',
  `min_amount` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `idx_aktif` (`aktif`),
  KEY `idx_kode` (`kode_diskon`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table nayutahu_db.promo: ~1 rows (approximately)
INSERT INTO `promo` (`id`, `judul`, `label`, `persen_diskon`, `kode_diskon`, `berlaku_hingga`, `deskripsi`, `deskripsi_pendek`, `aktif`, `gambar`, `gambar_strip`, `created_at`, `updated_at`, `disc_scope`, `disc_products`, `persen_diskon_kode`, `min_qty`, `min_variant`, `min_amount`) VALUES
	(10, 'eedad', 'Penawaran Spesial', 5, '50AKHIR', '2026-05-22 16:20:00', 'adsd', 'ada', 1, '', '', '2026-05-05 09:21:11', '2026-05-05 09:21:11', 'select', '15', 2, 3, 2, 0);

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
