-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 16 Jul 2025 pada 07.40
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `cloningan_gdrive`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `activities`
--

CREATE TABLE `activities` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `activity_type` varchar(50) NOT NULL,
  `description` text NOT NULL,
  `item_id` int(11) DEFAULT NULL,
  `item_type` varchar(10) DEFAULT NULL,
  `activity_timestamp` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `files`
--

CREATE TABLE `files` (
  `id` int(11) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_size` bigint(20) NOT NULL,
  `file_type` varchar(50) NOT NULL,
  `folder_id` int(11) DEFAULT NULL,
  `uploaded_at` datetime DEFAULT current_timestamp(),
  `user_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `files`
--

INSERT INTO `files` (`id`, `file_name`, `file_path`, `file_size`, `file_type`, `folder_id`, `uploaded_at`, `user_id`, `created_at`) VALUES
(6, 'LAPORAN_PELAKSANAAN_STUDI_INDEPENDEN BARU (1) (1).docx', 'uploads/LAPORAN_PELAKSANAAN_STUDI_INDEPENDEN BARU (1) (1).docx', 3259515, 'docx', NULL, '2025-07-13 09:09:07', NULL, '2025-07-16 02:50:33'),
(12, 'image 8.png', 'uploads/image 8.png', 133734, 'png', NULL, '2025-07-13 09:33:07', NULL, '2025-07-16 02:50:33'),
(15, 'hololive id.png', 'uploads/hololive id.png', 1040896, 'png', NULL, '2025-07-13 10:12:50', NULL, '2025-07-16 02:50:33'),
(25, 'Frame 38.png', 'uploads/Frame 38.png', 30801, 'png', NULL, '2025-07-13 11:51:02', NULL, '2025-07-16 02:50:33'),
(30, 'IDM_6.4x_Crack_v20.2.zip', 'uploads/IDM_6.4x_Crack_v20.2.zip', 62556, 'zip', NULL, '2025-07-14 10:35:36', NULL, '2025-07-16 02:50:33'),
(31, 'LAPORAN_PELAKSANAAN_STUDI_INDEPENDEN BARU (1) (1)_1.docx', 'uploads/LAPORAN_PELAKSANAAN_STUDI_INDEPENDEN BARU (1) (1)_1.docx', 3259515, 'docx', NULL, '2025-07-14 11:26:03', NULL, '2025-07-16 02:50:33'),
(33, 'FileRecoverySetup.exe', 'uploads/FileRecoverySetup.exe', 2371125, 'exe', NULL, '2025-07-14 16:23:02', NULL, '2025-07-16 02:50:33'),
(34, 'portofoliobarudafino1 (1).sql', 'uploads/portofoliobarudafino1 (1).sql', 34359183, 'sql', NULL, '2025-07-14 16:23:52', NULL, '2025-07-16 02:50:33'),
(42, 'image 10.png', 'uploads/image 10.png', 284610, 'png', NULL, '2025-07-15 08:55:20', NULL, '2025-07-16 02:50:33'),
(43, 'rename.php', 'uploads/rename.php', 8888, 'php', NULL, '2025-07-15 09:14:21', NULL, '2025-07-16 02:50:33'),
(45, 'Screenshot_3.png', 'uploads/Screenshot_3.png', 46452, 'png', NULL, '2025-07-15 09:23:53', NULL, '2025-07-16 02:50:33'),
(51, 'LAPORAN_PELAKSANAAN_STUDI_INDEPENDEN BARU (1).pdf', 'uploads/LAPORAN_PELAKSANAAN_STUDI_INDEPENDEN BARU (1).pdf', 1879796, 'pdf', NULL, '2025-07-15 10:44:05', NULL, '2025-07-16 02:50:33'),
(52, 'image 8.png', 'uploads/vika/image 8.png', 133734, 'png', 22, '2025-07-15 13:24:35', NULL, '2025-07-16 02:50:33'),
(53, 'engineering-powerpoint-template-2024-12-06-19-19-38-utc.zip', 'uploads/engineering-powerpoint-template-2024-12-06-19-19-38-utc.zip', 495464, 'zip', NULL, '2025-07-15 13:28:56', NULL, '2025-07-16 02:50:33'),
(54, 'Untitled design.png', 'uploads/Untitled design.png', 628104, 'png', NULL, '2025-07-15 13:28:56', NULL, '2025-07-16 02:50:33'),
(55, 'concept-website-setup-landing-page.zip', 'uploads/concept-website-setup-landing-page.zip', 989949, 'zip', NULL, '2025-07-15 13:28:56', NULL, '2025-07-16 02:50:33'),
(56, 'LAPORAN_PELAKSANAAN_STUDI_INDEPENDEN BARU (1) (1) (1).docx', 'uploads/LAPORAN_PELAKSANAAN_STUDI_INDEPENDEN BARU (1) (1) (1).docx', 3259515, 'docx', NULL, '2025-07-16 10:51:31', NULL, '2025-07-16 02:51:31');

-- --------------------------------------------------------

--
-- Struktur dari tabel `folders`
--

CREATE TABLE `folders` (
  `id` int(11) NOT NULL,
  `folder_name` varchar(255) NOT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `user_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `folders`
--

INSERT INTO `folders` (`id`, `folder_name`, `parent_id`, `created_at`, `updated_at`, `user_id`) VALUES
(22, 'vika', NULL, '2025-07-15 13:24:11', '2025-07-15 05:24:11', NULL),
(23, 'dafino', NULL, '2025-07-16 11:14:01', '2025-07-16 03:14:01', NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `login_history`
--

CREATE TABLE `login_history` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `login_time` datetime DEFAULT current_timestamp(),
  `ip_address` varchar(45) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `profile_picture` varchar(255) DEFAULT NULL,
  `role` varchar(50) NOT NULL DEFAULT 'User',
  `last_login_ip` varchar(45) DEFAULT NULL,
  `last_login_time` datetime DEFAULT NULL,
  `full_name` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `created_at`, `profile_picture`, `role`, `last_login_ip`, `last_login_time`, `full_name`) VALUES
(1, 'dafinok1n910x', 'dafinoharyonida@gmail.com', '$2y$10$s2.ODe8PUI8lMLTZfUfDiux7rK5A5o1aGPY.kfY8sOSIam7ZRt7sm', '2025-07-15 06:06:19', 'uploads/profile_pictures/profile_68770f96c6696.png', 'User', NULL, NULL, 'dafinok1n910x');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `activities`
--
ALTER TABLE `activities`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `files`
--
ALTER TABLE `files`
  ADD PRIMARY KEY (`id`),
  ADD KEY `folder_id` (`folder_id`),
  ADD KEY `fk_files_user` (`user_id`);

--
-- Indeks untuk tabel `folders`
--
ALTER TABLE `folders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `parent_id` (`parent_id`),
  ADD KEY `fk_folders_user` (`user_id`);

--
-- Indeks untuk tabel `login_history`
--
ALTER TABLE `login_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `activities`
--
ALTER TABLE `activities`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `files`
--
ALTER TABLE `files`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=57;

--
-- AUTO_INCREMENT untuk tabel `folders`
--
ALTER TABLE `folders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT untuk tabel `login_history`
--
ALTER TABLE `login_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `activities`
--
ALTER TABLE `activities`
  ADD CONSTRAINT `activities_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `files`
--
ALTER TABLE `files`
  ADD CONSTRAINT `files_ibfk_1` FOREIGN KEY (`folder_id`) REFERENCES `folders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_files_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `folders`
--
ALTER TABLE `folders`
  ADD CONSTRAINT `fk_folders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `folders_ibfk_1` FOREIGN KEY (`parent_id`) REFERENCES `folders` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `login_history`
--
ALTER TABLE `login_history`
  ADD CONSTRAINT `login_history_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
