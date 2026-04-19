-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Anamakine: 127.0.0.1
-- Üretim Zamanı: 16 Nis 2026, 01:57:26
-- Sunucu sürümü: 10.4.32-MariaDB
-- PHP Sürümü: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Veritabanı: `bungalov_db`
--

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `admin`
--

CREATE TABLE `admin` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `admin`
--

INSERT INTO `admin` (`id`, `username`, `password`) VALUES
(1, 'admin', '$2y$10$bs5x.a3Rw5mFPAjf./0KyO0jsFyQRPA55JJ0wiAK6h3P/MBetktqK');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `bungalows`
--

CREATE TABLE `bungalows` (
  `id` int(11) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `capacity` int(11) DEFAULT NULL,
  `bedroom_count` int(11) DEFAULT NULL,
  `bathroom_count` int(11) DEFAULT NULL,
  `area` int(11) DEFAULT NULL,
  `is_featured` tinyint(1) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `bungalows`
--

INSERT INTO `bungalows` (`id`, `category_id`, `title`, `description`, `price`, `image_url`, `capacity`, `bedroom_count`, `bathroom_count`, `area`, `is_featured`, `is_active`, `created_at`) VALUES
(1, 1, 'Orman Manzaralı Jakuzili Bungalov', 'Doğanın kalbinde, kuş sesleriyle uyanacağınız harika bir deneyim.', 4500.00, 'https://images.unsplash.com/photo-1587061949409-02df41d5e562?q=80&w=800', 2, 1, 1, 45, 1, 1, '2026-04-15 14:33:28'),
(2, 2, 'Özel Isıtmalı Havuzlu Lüks Villa', 'Tamamen izole, korunaklı ve yerden ısıtmalı premium villa.', 8500.00, 'https://images.unsplash.com/photo-1499793983690-e29da59ef1c2?q=80&w=800', 4, 2, 2, 120, 1, 1, '2026-04-15 14:33:28'),
(3, 3, 'Şömineli Kış Evi', 'Karlı kış günlerinde şömine başında sıcak şarabınızı yudumlayın.', 6000.00, 'https://images.unsplash.com/photo-1510798831971-661eb04b3739?q=80&w=800', 3, 1, 1, 65, 0, 1, '2026-04-15 14:33:28'),
(4, 1, 'deneme', 'orman/deneme\r\ngenis/ferah\r\ndeneme/deneme', 20000.00, 'uploads/bungalows/73f5afede9c84ac2f948963762ed26d2.jpg', 1, 1, 1, 200, 0, 1, '2026-04-15 15:17:50');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `icon` varchar(50) DEFAULT NULL,
  `sort_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `categories`
--

INSERT INTO `categories` (`id`, `name`, `icon`, `sort_order`, `is_active`) VALUES
(1, 'Deluxe Bungalov', 'fas fa-home', 1, 1),
(2, 'Havuzlu Villa', 'fas fa-swimming-pool', 2, 1),
(3, 'Dağ Evi', 'fas fa-mountain', 3, 1);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `hero_slides`
--

CREATE TABLE `hero_slides` (
  `id` int(11) NOT NULL,
  `image_url` varchar(255) NOT NULL,
  `page_slug` varchar(50) DEFAULT 'index',
  `sort_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `hero_slides`
--

INSERT INTO `hero_slides` (`id`, `image_url`, `page_slug`, `sort_order`, `is_active`) VALUES
(1, 'https://images.unsplash.com/photo-1499793983690-e29da59ef1c2?w=1600&q=80', 'index', 1, 1),
(2, 'https://images.unsplash.com/photo-1510798831971-661eb04b3739?w=1600&q=80', 'index', 2, 1);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `listings`
--

CREATE TABLE `listings` (
  `id` int(11) NOT NULL,
  `type` enum('villa','bungalov') NOT NULL,
  `name` varchar(255) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `status` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `reservations`
--

CREATE TABLE `reservations` (
  `id` int(11) NOT NULL,
  `bungalow_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `check_in` date NOT NULL,
  `check_out` date NOT NULL,
  `adults` int(11) NOT NULL DEFAULT 1,
  `children` int(11) NOT NULL DEFAULT 0,
  `name` varchar(150) NOT NULL,
  `phone` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `note` text DEFAULT NULL,
  `total_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` enum('pending','approved','rejected','completed') DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `reservations`
--

INSERT INTO `reservations` (`id`, `bungalow_id`, `user_id`, `check_in`, `check_out`, `adults`, `children`, `name`, `phone`, `email`, `note`, `total_price`, `status`, `created_at`) VALUES
(1, 4, NULL, '2026-04-17', '2026-04-18', 2, 0, 'furkan demirkıran', '05427631235', 'coder66644@gmail.com', '', 20000.00, 'approved', '2026-04-15 23:25:03');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `reviews`
--

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` int(1) NOT NULL DEFAULT 5,
  `comment` text NOT NULL,
  `is_approved` tinyint(1) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `reviews`
--

INSERT INTO `reviews` (`id`, `user_id`, `rating`, `comment`, `is_approved`, `created_at`) VALUES
(1, 2, 5, 'cok iyi ghizmet', 1, '2026-04-15 23:05:13'),
(2, 2, 5, 'harika', 1, '2026-04-15 23:11:13');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `whatsapp` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `settings`
--

INSERT INTO `settings` (`id`, `title`, `whatsapp`) VALUES
(1, 'Lüks Bungalov & Villa', '905000000000');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `site_settings`
--

CREATE TABLE `site_settings` (
  `setting_key` varchar(50) NOT NULL,
  `setting_value` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `site_settings`
--

INSERT INTO `site_settings` (`setting_key`, `setting_value`) VALUES
('contact_address', 'Doğa Vadisi, İzmir, Türkiye'),
('contact_email', 'info@ossiqnluxury.com'),
('contact_phone', '+90 542 763 12 35'),
('experience_years', '8'),
('facebook_url', 'https://facebook.com/'),
('footer_text', ''),
('instagram_url', 'https://instagram.com/ossiqnstwo'),
('site_description', 'Sınırları zorlayan lüks konaklama deneyimi.'),
('site_title', 'Ossiqn bungalov'),
('twitter_url', 'https://twitter.com/ossiqn'),
('whatsapp_number', '905427631235');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `is_active`, `created_at`) VALUES
(1, 'ossiqn', 'ossiqn@gmail.com', '$2y$10$wWpLNZUqoyD4y.8PBvKBYuDa.22M8eHQscxcT2JeI9s1huiELUooa', 1, '2026-04-15 23:00:50'),
(2, 'ossiqn', 'coder66644@gmail.com', '$2y$10$NmdnTQbFvoXdwoqLChTChusOpEZJa12J4thsum8915rkvJjs.pCJ.', 1, '2026-04-15 23:04:58');

--
-- Dökümü yapılmış tablolar için indeksler
--

--
-- Tablo için indeksler `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `bungalows`
--
ALTER TABLE `bungalows`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`);

--
-- Tablo için indeksler `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `hero_slides`
--
ALTER TABLE `hero_slides`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `listings`
--
ALTER TABLE `listings`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `reservations`
--
ALTER TABLE `reservations`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Tablo için indeksler `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `site_settings`
--
ALTER TABLE `site_settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Tablo için indeksler `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Dökümü yapılmış tablolar için AUTO_INCREMENT değeri
--

--
-- Tablo için AUTO_INCREMENT değeri `admin`
--
ALTER TABLE `admin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Tablo için AUTO_INCREMENT değeri `bungalows`
--
ALTER TABLE `bungalows`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Tablo için AUTO_INCREMENT değeri `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Tablo için AUTO_INCREMENT değeri `hero_slides`
--
ALTER TABLE `hero_slides`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Tablo için AUTO_INCREMENT değeri `listings`
--
ALTER TABLE `listings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Tablo için AUTO_INCREMENT değeri `reservations`
--
ALTER TABLE `reservations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Tablo için AUTO_INCREMENT değeri `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Tablo için AUTO_INCREMENT değeri `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Tablo için AUTO_INCREMENT değeri `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Dökümü yapılmış tablolar için kısıtlamalar
--

--
-- Tablo kısıtlamaları `bungalows`
--
ALTER TABLE `bungalows`
  ADD CONSTRAINT `bungalows_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL;

--
-- Tablo kısıtlamaları `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
