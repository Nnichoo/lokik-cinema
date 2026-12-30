-- Skema database Lokik.Id untuk dibaca. Dibuat dari database/migrations; pemasangan cukup memakai: php artisan migrate
SET FOREIGN_KEY_CHECKS=0;
CREATE TABLE `detail_pemesanan` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `pemesanan_id` bigint unsigned NOT NULL,
  `jadwal_id` bigint unsigned NOT NULL,
  `kursi_id` bigint unsigned NOT NULL,
  `harga_satuan` bigint unsigned NOT NULL,
  `released_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `active_jadwal_id` bigint unsigned GENERATED ALWAYS AS (if((`released_at` is null),`jadwal_id`,NULL)) STORED,
  `active_kursi_id` bigint unsigned GENERATED ALWAYS AS (if((`released_at` is null),`kursi_id`,NULL)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `detail_pemesanan_pemesanan_id_kursi_id_unique` (`pemesanan_id`,`kursi_id`),
  UNIQUE KEY `details_only_one_active_seat` (`active_jadwal_id`,`active_kursi_id`),
  KEY `detail_pemesanan_jadwal_id_foreign` (`jadwal_id`),
  KEY `detail_pemesanan_kursi_id_foreign` (`kursi_id`),
  CONSTRAINT `detail_pemesanan_jadwal_id_foreign` FOREIGN KEY (`jadwal_id`) REFERENCES `jadwal` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `detail_pemesanan_kursi_id_foreign` FOREIGN KEY (`kursi_id`) REFERENCES `kursi` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `detail_pemesanan_pemesanan_id_foreign` FOREIGN KEY (`pemesanan_id`) REFERENCES `pemesanan` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `films` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `judul` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tahun` smallint unsigned DEFAULT NULL,
  `genre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `durasi_menit` smallint unsigned NOT NULL,
  `rating` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sinopsis` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `poster_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `poster_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `jadwal` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `film_id` bigint unsigned NOT NULL,
  `studio_id` bigint unsigned NOT NULL,
  `mulai_at` datetime NOT NULL,
  `selesai_at` datetime NOT NULL,
  `harga_dasar` bigint unsigned NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `jadwal_film_id_foreign` (`film_id`),
  KEY `jadwal_studio_id_mulai_at_selesai_at_index` (`studio_id`,`mulai_at`,`selesai_at`),
  CONSTRAINT `jadwal_film_id_foreign` FOREIGN KEY (`film_id`) REFERENCES `films` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `jadwal_studio_id_foreign` FOREIGN KEY (`studio_id`) REFERENCES `studios` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `kursi` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `studio_id` bigint unsigned NOT NULL,
  `kode` varchar(8) COLLATE utf8mb4_unicode_ci NOT NULL,
  `baris_label` varchar(2) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nomor` tinyint unsigned NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `kursi_studio_id_kode_unique` (`studio_id`,`kode`),
  CONSTRAINT `kursi_studio_id_foreign` FOREIGN KEY (`studio_id`) REFERENCES `studios` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `pemesanan` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `kode_booking` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `jadwal_id` bigint unsigned NOT NULL,
  `status` enum('PENDING','PAID','EXPIRED','CANCELLED') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'PENDING',
  `total` bigint unsigned NOT NULL,
  `expires_at` datetime NOT NULL,
  `paid_at` datetime DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `dibatalkan_oleh` enum('PELANGGAN','BIOSKOP') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dilihat_at` datetime DEFAULT NULL,
  `dipakai_at` datetime DEFAULT NULL,
  `diperiksa_oleh` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pemesanan_kode_booking_unique` (`kode_booking`),
  KEY `pemesanan_user_id_foreign` (`user_id`),
  KEY `pemesanan_jadwal_id_foreign` (`jadwal_id`),
  KEY `pemesanan_status_expires_at_index` (`status`,`expires_at`),
  KEY `pemesanan_diperiksa_oleh_foreign` (`diperiksa_oleh`),
  CONSTRAINT `pemesanan_diperiksa_oleh_foreign` FOREIGN KEY (`diperiksa_oleh`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pemesanan_jadwal_id_foreign` FOREIGN KEY (`jadwal_id`) REFERENCES `jadwal` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pemesanan_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `studios` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `bioskop` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipe` enum('REGULAR','PREMIERE','IMAX') COLLATE utf8mb4_unicode_ci NOT NULL,
  `baris` tinyint unsigned NOT NULL,
  `kolom` tinyint unsigned NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `transaksi_saldo` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `pemesanan_id` bigint unsigned DEFAULT NULL,
  `jenis` enum('TOPUP','PAYMENT','REFUND') COLLATE utf8mb4_unicode_ci NOT NULL,
  `jumlah` bigint unsigned NOT NULL,
  `saldo_setelah` bigint unsigned NOT NULL,
  `request_key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `transaksi_saldo_request_key_unique` (`request_key`),
  KEY `transaksi_saldo_pemesanan_id_foreign` (`pemesanan_id`),
  KEY `transaksi_saldo_user_id_created_at_index` (`user_id`,`created_at`),
  CONSTRAINT `transaksi_saldo_pemesanan_id_foreign` FOREIGN KEY (`pemesanan_id`) REFERENCES `pemesanan` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `transaksi_saldo_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('PELANGGAN','ADMIN','PETUGAS') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'PELANGGAN',
  `saldo` bigint unsigned NOT NULL DEFAULT '500000',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET FOREIGN_KEY_CHECKS=1;
