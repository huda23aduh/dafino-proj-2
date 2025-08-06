-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 29 Jul 2025 pada 13.42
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
  `activity_timestamp` timestamp NOT NULL DEFAULT current_timestamp(),
  `timestamp` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `activities`
--

INSERT INTO `activities` (`id`, `user_id`, `activity_type`, `description`, `item_id`, `item_type`, `activity_timestamp`, `timestamp`) VALUES
(1, 1, 'upload_file', 'Uploaded file \"image 11.png\"', 57, 'file', '2025-07-16 05:43:43', '2025-07-16 14:42:43'),
(2, 1, 'upload_file', 'Uploaded file \"gta-san-andreas-pc_202204_archive.torrent\"', 58, 'file', '2025-07-16 05:44:09', '2025-07-16 14:42:43'),
(3, 1, 'upload_file', 'Uploaded file \"the-king-of-fighters-13-steam-edition.torrent\"', 59, 'file', '2025-07-16 05:44:09', '2025-07-16 14:42:43'),
(4, 1, 'create_folder', 'Created folder \"Baru\"', 24, 'folder', '2025-07-16 05:46:27', '2025-07-16 14:42:43'),
(5, 1, 'upload_file', 'Uploaded file \"cloningan_gdrive (1).sql\"', 60, 'file', '2025-07-16 05:46:39', '2025-07-16 14:42:43'),
(6, 1, 'upload_file', 'Uploaded file \"PuranFileRecoverySetup.exe\"', 61, 'file', '2025-07-16 06:01:12', '2025-07-16 14:42:43'),
(7, 1, 'add_email', 'Menambahkan email tambahan: dafinomochammad@gmail.com', NULL, NULL, '2025-07-16 06:43:19', '2025-07-16 14:43:19'),
(8, 1, 'delete_email', 'Menghapus email tambahan dengan ID: 1', NULL, NULL, '2025-07-16 07:32:42', '2025-07-16 15:32:42'),
(9, 1, 'change_password', 'Mengubah password akun.', NULL, NULL, '2025-07-17 01:12:44', '2025-07-17 09:12:44'),
(10, 1, 'upload_file', 'Uploaded file \"script.js\"', NULL, NULL, '2025-07-17 01:29:23', '2025-07-17 09:29:23'),
(11, 1, 'upload_file', 'Uploaded file \"Salinan 14 -PEDOMAN MBKM SIB EDISI 2 TAHUN 2024_removed.pdf\"', NULL, NULL, '2025-07-17 01:29:50', '2025-07-17 09:29:50'),
(12, 1, 'upload_file', 'Uploaded file \"LAPORAN_PELAKSANAAN_STUDI_INDEPENDEN BARU (1) (1)_1.docx\"', NULL, NULL, '2025-07-17 01:55:52', '2025-07-17 09:55:52'),
(13, 1, 'delete_file', 'Deleted file \"LAPORAN_PELAKSANAAN_STUDI_INDEPENDEN BARU (1) (1)_1.docx\"', NULL, NULL, '2025-07-17 01:55:58', '2025-07-17 09:55:58'),
(14, 1, 'upload_file', 'Uploaded file \"cloningan_gdrive.sql\"', NULL, NULL, '2025-07-17 01:56:51', '2025-07-17 09:56:51'),
(15, 1, 'upload_file', 'Uploaded file \"cloningan_gdrive (1).sql\"', NULL, NULL, '2025-07-17 01:56:51', '2025-07-17 09:56:51'),
(16, 1, 'create_folder', 'Created folder \"dafino bary\"', NULL, NULL, '2025-07-17 01:57:20', '2025-07-17 09:57:20'),
(17, 1, 'upload_file', 'Uploaded file \"screencapture-skmiartspace-app2-skmi-my-id-2025-07-09-10_03_51.png\"', NULL, NULL, '2025-07-17 01:57:28', '2025-07-17 09:57:28'),
(18, 1, 'update_profile', 'Updated profile information.', NULL, NULL, '2025-07-17 02:06:35', '2025-07-17 10:06:35'),
(19, 1, 'add_email', 'Added additional email: mochamad.22160@mhs.unesa.ac.id', NULL, NULL, '2025-07-17 02:07:38', '2025-07-17 10:07:38'),
(20, 1, 'delete_email', 'Deleted additional email with ID: 2', NULL, NULL, '2025-07-17 02:07:46', '2025-07-17 10:07:46'),
(21, 1, 'add_email', 'Added additional email: mochamad.22160@mhs.unesa.ac.id', NULL, NULL, '2025-07-17 02:25:27', '2025-07-17 10:25:27'),
(22, 1, 'delete_email', 'Deleted additional email with ID: 3', NULL, NULL, '2025-07-17 02:25:35', '2025-07-17 10:25:35'),
(23, 1, 'create_folder', 'Created folder \"vika\"', NULL, NULL, '2025-07-17 02:26:00', '2025-07-17 10:26:00'),
(24, 1, 'upload_file', 'Uploaded file \"LAPORAN_PELAKSANAAN_STUDI_INDEPENDEN BARU (1) (1)_1.docx\"', NULL, NULL, '2025-07-17 02:47:58', '2025-07-17 10:47:58'),
(25, 1, 'upload_file', 'Uploaded file \"0fimtgafvw461-removebg-preview.png\"', NULL, NULL, '2025-07-17 02:48:34', '2025-07-17 10:48:34'),
(26, 1, 'upload_file', 'Uploaded file \"ant-design_code-filled.png\"', NULL, NULL, '2025-07-17 02:49:07', '2025-07-17 10:49:07'),
(27, 1, 'upload_file', 'Uploaded file \"winrar-x64-701.exe\"', NULL, NULL, '2025-07-17 02:49:30', '2025-07-17 10:49:30'),
(28, 1, 'upload_file', 'Uploaded file \"11 It Has To Be This Way (Platinum Mix).mp3\"', NULL, NULL, '2025-07-17 03:11:37', '2025-07-17 11:11:37'),
(29, 1, 'upload_file', 'Uploaded file \"Aldnoah Zero - No Differences (320 kbps).mp3\"', NULL, NULL, '2025-07-17 03:12:24', '2025-07-17 11:12:24'),
(30, 1, 'rename_file', 'Renamed file \"Aldnoah Zero - No Differences (320 kbps).mp3\" to \"Aldnoah Zero - No Differences.mp3\"', NULL, NULL, '2025-07-17 05:23:26', '2025-07-17 13:23:26'),
(31, 1, 'upload_file', 'Uploaded file \"image_8cc476.png\"', NULL, NULL, '2025-07-17 05:48:21', '2025-07-17 13:48:21'),
(32, 1, 'update_profile', 'Updated profile information.', NULL, NULL, '2025-07-17 06:13:50', '2025-07-17 14:13:50'),
(33, 1, 'archive', 'Archived 0fimtgafvw461-removebg-preview.png, 11 It Has To Be This Way (Platinum Mix).mp3, Aldnoah Zero - No Differences.mp3 to archive_20250717_100324.tar (Format: tar)', NULL, NULL, '2025-07-17 08:03:24', '2025-07-17 16:03:24'),
(34, 1, 'archive', 'Archived cloningan_gdrive (1).sql, cloningan_gdrive.sql, image_8cc476.png to archive_20250717_100442.tar.gz (Format: gz)', NULL, NULL, '2025-07-17 08:04:42', '2025-07-17 16:04:42'),
(35, 1, 'upload_file', 'Uploaded file \"2.png\"', NULL, NULL, '2025-07-18 02:22:16', '2025-07-18 10:22:16'),
(36, 1, 'update_profile', 'Updated profile information.', NULL, NULL, '2025-07-18 02:23:19', '2025-07-18 10:23:19'),
(37, 1, 'update_profile', 'Updated profile information.', NULL, NULL, '2025-07-18 02:23:33', '2025-07-18 10:23:33'),
(38, 1, 'change_password', 'Changed account password.', NULL, NULL, '2025-07-18 02:23:50', '2025-07-18 10:23:50'),
(39, 1, 'archive', 'Archived 0fimtgafvw461-removebg-preview.png, 11 It Has To Be This Way (Platinum Mix).mp3, 2.png to archive_20250718_042409.tar (Format: tar)', NULL, NULL, '2025-07-18 02:24:09', '2025-07-18 10:24:09'),
(40, 1, 'rename_file', 'Renamed file \"archive_20250717_100324.tar\" to \"file bagus.tar\"', NULL, NULL, '2025-07-18 02:24:21', '2025-07-18 10:24:21'),
(41, 1, 'upload_file', 'Uploaded file \"3.png\"', NULL, NULL, '2025-07-18 02:25:13', '2025-07-18 10:25:13'),
(42, 1, 'create_folder', 'Created folder \"nofsal\"', NULL, NULL, '2025-07-18 02:25:28', '2025-07-18 10:25:28'),
(43, 1, 'upload_file', 'Uploaded file \"01 Rules of Nature (Platinum Mix).mp3\"', NULL, NULL, '2025-07-18 02:25:39', '2025-07-18 10:25:39'),
(44, 1, 'delete_file', 'Deleted file \"2.png\"', NULL, NULL, '2025-07-19 01:08:33', '2025-07-19 09:08:33'),
(45, 1, 'upload_file', 'Uploaded file \"Screenshot_3.png\"', NULL, NULL, '2025-07-23 05:40:37', '2025-07-23 13:40:37'),
(46, 1, 'delete_folder', 'Deleted folder: nofsal', NULL, NULL, '2025-07-23 05:50:09', '2025-07-23 13:50:09'),
(47, 1, 'create_folder', 'Created folder \"dafino\"', NULL, NULL, '2025-07-23 05:51:24', '2025-07-23 13:51:24'),
(48, 1, 'upload_file', 'Uploaded file \"127_0_0_1.sql\"', NULL, NULL, '2025-07-23 05:59:48', '2025-07-23 13:59:48'),
(49, 1, 'add_email', 'Added additional email: mochamad.22160@mhs.unesa.ac.id', NULL, NULL, '2025-07-23 06:04:50', '2025-07-23 14:04:50'),
(50, 1, 'delete_email', 'Deleted additional email with ID: 4', NULL, NULL, '2025-07-23 06:04:57', '2025-07-23 14:04:57'),
(51, 1, 'create_folder', 'Created folder \"ibu\"', NULL, NULL, '2025-07-23 08:04:10', '2025-07-23 16:04:10'),
(52, 1, 'delete_folder', 'Deleted folder: dafino bary', NULL, NULL, '2025-07-23 08:04:30', '2025-07-23 16:04:30'),
(53, 1, 'upload_file', 'Uploaded file \"image 11.png\"', NULL, NULL, '2025-07-23 08:55:11', '2025-07-23 16:55:11'),
(54, 1, 'add_email', 'Added additional email: mochamad.22160@mhs.unesa.ac.id', NULL, NULL, '2025-07-23 12:01:02', '2025-07-23 20:01:02'),
(55, 1, 'delete_email', 'Deleted additional email with ID: 5', NULL, NULL, '2025-07-23 12:01:14', '2025-07-23 20:01:14'),
(56, 1, 'upload_file', 'Uploaded file \"cloningan_gdrive (3).sql\"', NULL, NULL, '2025-07-23 12:15:22', '2025-07-23 20:15:22'),
(57, 1, 'upload_file', 'Uploaded file \"Konten Blog SKMI ArtSpace.zip\"', NULL, NULL, '2025-07-23 12:15:30', '2025-07-23 20:15:30'),
(58, 1, 'upload_file', 'Uploaded file \"LAPORAN_PELAKSANAAN_STUDI_INDEPENDEN BARU (1).pdf\"', NULL, NULL, '2025-07-24 01:36:55', '2025-07-24 09:36:55'),
(59, 1, 'view', 'Viewed file: 0fimtgafvw461-removebg-preview.png', NULL, NULL, '2025-07-24 02:26:02', '2025-07-24 10:26:02'),
(60, 1, 'view', 'Viewed file: 11 It Has To Be This Way (Platinum Mix).mp3', NULL, NULL, '2025-07-24 02:26:15', '2025-07-24 10:26:15'),
(61, 1, 'upload_file', 'Uploaded file \"1-16. Mass Destruction.mp3\"', NULL, NULL, '2025-07-24 03:24:44', '2025-07-24 11:24:44'),
(78, 1, 'rename_file', 'Renamed file \"0fimtgafvw461-removebg-preview.png\" to \"0fimtgafvw461-removebg-preview2.png\"', NULL, NULL, '2025-07-24 06:17:14', '2025-07-24 14:17:14'),
(83, 1, 'upload_file', 'Uploaded file \"IDM_6.4x_Crack_v20.2.zip\"', NULL, NULL, '2025-07-25 00:58:19', '2025-07-25 08:58:19'),
(85, 3, 'update_profile', 'Updated profile information.', NULL, NULL, '2025-07-25 01:42:44', '2025-07-25 09:42:44'),
(86, 3, 'rename_file', 'Renamed file \"Aldnoah Zero - No Differences.mp3\" to \"Aldnoah Zero .mp3\"', NULL, NULL, '2025-07-25 02:01:20', '2025-07-25 10:01:20'),
(87, 3, 'update_profile', 'Updated profile information.', NULL, NULL, '2025-07-25 02:01:54', '2025-07-25 10:01:54'),
(88, 3, 'upload_file', 'Uploaded file \"2.png\"', NULL, NULL, '2025-07-25 07:38:28', '2025-07-25 15:38:28'),
(89, 1, 'create_folder', 'Created folder \"dafino bary\"', NULL, NULL, '2025-07-26 07:49:03', '2025-07-26 15:49:03'),
(90, 1, 'create_folder', 'Created folder \"vika\"', NULL, NULL, '2025-07-26 07:49:09', '2025-07-26 15:49:09'),
(91, 1, 'upload_file', 'Uploaded file \"image 11.png\"', NULL, NULL, '2025-07-26 07:49:27', '2025-07-26 15:49:27'),
(92, 1, 'rename_folder', 'Renamed folder \"dafino bary\" to \"dafino baru 123\"', NULL, NULL, '2025-07-26 10:40:33', '2025-07-26 18:40:33'),
(93, 1, 'rename_folder', 'Renamed folder \"dafino baru 123\" to \"dafino baru 123\"', NULL, NULL, '2025-07-26 10:40:33', '2025-07-26 18:40:33'),
(94, 1, 'rename_folder', 'Renamed folder \"dafino baru 123\" to \"dafino baru 123\"', NULL, NULL, '2025-07-26 10:40:33', '2025-07-26 18:40:33'),
(95, 1, 'rename_folder', 'Renamed folder \"dafino baru 123\" to \"dafino baru 123\"', NULL, NULL, '2025-07-26 10:40:33', '2025-07-26 18:40:33'),
(96, 1, 'upload_file', 'Uploaded file \"Info DEI.png\"', NULL, NULL, '2025-07-26 10:40:48', '2025-07-26 18:40:48'),
(97, 1, 'rename_file', 'Renamed file \"LAPORAN_PELAKSANAAN_STUDI_INDEPENDEN BARU (1) (1)_1.docx\" to \"LAPORAN_PELAKSANAAN_STUDI_INDEPENDEN BARU Buka saja_1.docx\"', NULL, NULL, '2025-07-26 10:41:10', '2025-07-26 18:41:10'),
(98, 1, 'rename_file', 'Renamed file \"0fimtgafvw461-removebg-preview2.png\" to \"shenwo.png\"', NULL, NULL, '2025-07-26 11:51:38', '2025-07-26 19:51:38'),
(99, 1, 'rename_file', 'Renamed file \"Screenshot_3.png\" to \"Desain baru.png\"', NULL, NULL, '2025-07-26 11:52:02', '2025-07-26 19:52:02'),
(100, 1, 'rename_file', 'Renamed file \"1-16. Mass Destruction 123.mp3\" to \"1-16. Mass Destruction Persona 3.mp3\"', NULL, NULL, '2025-07-26 11:52:45', '2025-07-26 19:52:45'),
(101, 1, 'rename_file', 'Renamed file \"cloningan_gdrive (3).sql\" to \"cloningan_gdrive coba coba.sql\"', NULL, NULL, '2025-07-26 11:53:04', '2025-07-26 19:53:04'),
(102, 1, 'delete_file', 'Deleted file: cloningan_gdrive coba coba.sql', NULL, NULL, '2025-07-26 11:53:40', '2025-07-26 19:53:40'),
(103, 1, 'update_profile', 'Updated profile information.', NULL, NULL, '2025-07-26 11:56:34', '2025-07-26 19:56:34'),
(104, 1, 'change_password', 'Changed account password.', NULL, NULL, '2025-07-26 11:57:46', '2025-07-26 19:57:46'),
(105, 1, 'add_email', 'Added additional email: mochamad.22160@mhs.unesa.ac.id', NULL, NULL, '2025-07-26 11:58:03', '2025-07-26 19:58:03'),
(106, 1, 'delete_email', 'Deleted additional email with ID: 6', NULL, NULL, '2025-07-26 11:58:08', '2025-07-26 19:58:08');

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
(65, 'cloningan_gdrive.sql', 'uploads/cloningan_gdrive.sql', 7493, 'sql', NULL, '2025-07-17 09:56:51', 1, '2025-07-17 01:56:51'),
(66, 'cloningan_gdrive (1).sql', 'uploads/cloningan_gdrive (1).sql', 9184, 'sql', NULL, '2025-07-17 09:56:51', 1, '2025-07-17 01:56:51'),
(68, 'LAPORAN_PELAKSANAAN_STUDI_INDEPENDEN BARU Buka saja_1.docx', 'uploads/LAPORAN_PELAKSANAAN_STUDI_INDEPENDEN BARU Buka saja_1.docx', 3259515, 'docx', NULL, '2025-07-17 10:47:58', 1, '2025-07-17 02:47:58'),
(69, 'shenwo.png', 'uploads/shenwo.png', 121448, 'png', NULL, '2025-07-17 10:48:34', 1, '2025-07-17 02:48:34'),
(70, 'ant-design_code-filled.png', 'uploads/ant-design_code-filled.png', 484, 'png', NULL, '2025-07-17 10:49:07', 1, '2025-07-17 02:49:07'),
(71, 'winrar-x64-701.exe', 'uploads/winrar-x64-701.exe', 3948120, 'exe', NULL, '2025-07-17 10:49:30', 1, '2025-07-17 02:49:30'),
(72, '11 It Has To Be This Way (Platinum Mix).mp3', 'uploads/11 It Has To Be This Way (Platinum Mix).mp3', 7122670, 'mp3', NULL, '2025-07-17 11:11:37', 1, '2025-07-17 03:11:37'),
(73, 'Aldnoah Zero .mp3', 'uploads/Aldnoah Zero .mp3', 11085462, 'mp3', NULL, '2025-07-17 11:12:24', 1, '2025-07-17 03:12:24'),
(74, 'image_8cc476.png', 'uploads/image_8cc476.png', 11561, 'png', NULL, '2025-07-17 13:48:21', 1, '2025-07-17 05:48:21'),
(75, 'file bagus.tar', 'uploads/file bagus.tar', 18333184, 'tar', NULL, '2025-07-17 16:03:24', NULL, '2025-07-17 08:03:24'),
(76, 'archive_20250717_100442.tar.gz', 'uploads/archive_20250717_100442.tar.gz', 7329, 'tar.gz', NULL, '2025-07-17 16:04:42', NULL, '2025-07-17 08:04:42'),
(78, 'archive_20250718_042409.tar', 'uploads/archive_20250718_042409.tar', 9320960, 'tar', NULL, '2025-07-18 10:24:09', NULL, '2025-07-18 02:24:09'),
(81, 'Desain baru.png', 'uploads/Desain baru.png', 483264, 'png', NULL, '2025-07-23 13:40:37', 1, '2025-07-23 05:40:37'),
(82, '127_0_0_1.sql', 'uploads/127_0_0_1.sql', 30370, 'sql', NULL, '2025-07-23 13:59:48', 1, '2025-07-23 05:59:48'),
(83, 'image 11.png', 'uploads/dafino/image 11.png', 138912, 'png', 28, '2025-07-23 16:55:11', 1, '2025-07-23 08:55:11'),
(85, 'Konten Blog SKMI ArtSpace.zip', 'uploads/Konten Blog SKMI ArtSpace.zip', 4274995, 'zip', NULL, '2025-07-23 20:15:30', 1, '2025-07-23 12:15:30'),
(86, 'LAPORAN_PELAKSANAAN_STUDI_INDEPENDEN BARU (1).pdf', 'uploads/LAPORAN_PELAKSANAAN_STUDI_INDEPENDEN BARU (1).pdf', 1879796, 'pdf', NULL, '2025-07-24 09:36:55', 1, '2025-07-24 01:36:55'),
(87, '1-16. Mass Destruction Persona 3.mp3', 'uploads/1-16. Mass Destruction Persona 3.mp3', 7447455, 'mp3', NULL, '2025-07-24 11:24:44', 1, '2025-07-24 03:24:44'),
(89, 'IDM_6.4x_Crack_v20.2.zip', 'uploads/ibu/IDM_6.4x_Crack_v20.2.zip', 62556, 'zip', 29, '2025-07-25 08:58:19', 1, '2025-07-25 00:58:19'),
(90, '2.png', 'uploads/2.png', 1382903, 'png', NULL, '2025-07-25 15:38:28', 3, '2025-07-25 07:38:28'),
(91, 'image 11.png', 'uploads/vika/image 11.png', 138912, 'png', 31, '2025-07-26 15:49:27', 1, '2025-07-26 07:49:27'),
(92, 'Info DEI.png', 'uploads/dafino baru 123/Info DEI.png', 98380, 'png', 30, '2025-07-26 18:40:48', 1, '2025-07-26 10:40:48');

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
(28, 'dafino', NULL, '2025-07-23 13:51:24', '2025-07-23 05:51:24', NULL),
(29, 'ibu', NULL, '2025-07-23 16:04:10', '2025-07-23 08:04:10', NULL),
(30, 'dafino baru 123', NULL, '2025-07-26 15:49:03', '2025-07-26 10:40:33', NULL),
(31, 'vika', NULL, '2025-07-26 15:49:09', '2025-07-26 07:49:09', NULL);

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

--
-- Dumping data untuk tabel `login_history`
--

INSERT INTO `login_history` (`id`, `user_id`, `login_time`, `ip_address`) VALUES
(1, 1, '2025-07-24 03:51:55', '::1'),
(2, 1, '2025-07-24 04:38:49', '::1'),
(4, 1, '2025-07-25 02:52:56', '::1'),
(6, 3, '2025-07-25 03:40:59', '::1'),
(7, 1, '2025-07-25 08:18:33', '::1'),
(8, 1, '2025-07-26 01:07:33', '::1'),
(9, 1, '2025-07-26 02:50:52', '::1'),
(10, 1, '2025-07-26 12:39:45', '::1'),
(11, 1, '2025-07-26 13:51:10', '::1');

-- --------------------------------------------------------

--
-- Struktur dari tabel `shared_links`
--

CREATE TABLE `shared_links` (
  `id` int(11) NOT NULL,
  `original_file` varchar(255) NOT NULL,
  `short_code` varchar(10) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `shared_links`
--

INSERT INTO `shared_links` (`id`, `original_file`, `short_code`, `created_at`) VALUES
(1, 'uploads/archive_20250718_042409.tar', 'I22xWC', '2025-07-23 02:46:51'),
(2, 'uploads/ant-design_code-filled.png', 'FidbVM', '2025-07-23 05:59:01'),
(3, 'uploads/0fimtgafvw461-removebg-preview.png', 'vwX35s', '2025-07-23 07:44:03'),
(4, 'uploads/11 It Has To Be This Way (Platinum Mix).mp3', 'no6NB8', '2025-07-23 07:44:08'),
(5, 'uploads/cloningan_gdrive.sql', 't0MY7G', '2025-07-23 07:57:27'),
(6, 'uploads/LAPORAN_PELAKSANAAN_STUDI_INDEPENDEN BARU (1) (1)_1.docx', 'P8p27D', '2025-07-23 08:04:35'),
(7, 'uploads/1-16. Mass Destruction.mp3', 'B4SUyv', '2025-07-24 05:31:43'),
(8, 'uploads/winrar-x64-701.exe', 'FXshkD', '2025-07-25 08:41:38'),
(9, 'uploads/archive_20250717_100442.tar.gz', 'IuUtRT', '2025-07-26 11:53:43');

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
  `full_name` varchar(255) NOT NULL,
  `phone_number` varchar(20) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `account_status` varchar(50) DEFAULT 'Active',
  `last_active` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `last_login` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `created_at`, `profile_picture`, `role`, `last_login_ip`, `last_login_time`, `full_name`, `phone_number`, `date_of_birth`, `account_status`, `last_active`, `last_login`) VALUES
(1, 'dafinok1n910x', 'dafinoharyonida@gmail.com', '$2y$10$pKJHXzPjMcLeI1OmeZZFMeSd3NQKEiEGwQHd0/oi3dxm.9UzoY8XS', '2025-07-15 06:06:19', 'uploads/profile_pictures/profile_6884c27242e39.png', 'User', '::1', '2025-07-26 13:51:10', 'dafinok1n910x baru', '782012894', '2025-07-23', 'Active', '2025-07-26 11:57:46', NULL),
(3, 'dafinok1n910z', 'dafinomochammad@gmail.com', '$2y$10$CuEBtApGUX3ipcMJVyuRCOl3npFtMezn8jAaA65PekwbQ8juVcYAK', '2025-07-25 01:40:44', 'uploads/profile_pictures/profile_6882e592cb7d4.png', 'User', '::1', '2025-07-25 03:40:59', 'dafinok1n910z baru', '082332988490', '2025-07-25', 'Active', '2025-07-25 02:01:54', NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `user_emails`
--

CREATE TABLE `user_emails` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `is_verified` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
  ADD KEY `fk_user_id` (`user_id`);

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
-- Indeks untuk tabel `shared_links`
--
ALTER TABLE `shared_links`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `short_code` (`short_code`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indeks untuk tabel `user_emails`
--
ALTER TABLE `user_emails`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `activities`
--
ALTER TABLE `activities`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=107;

--
-- AUTO_INCREMENT untuk tabel `files`
--
ALTER TABLE `files`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=93;

--
-- AUTO_INCREMENT untuk tabel `folders`
--
ALTER TABLE `folders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT untuk tabel `login_history`
--
ALTER TABLE `login_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT untuk tabel `shared_links`
--
ALTER TABLE `shared_links`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `user_emails`
--
ALTER TABLE `user_emails`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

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
  ADD CONSTRAINT `fk_files_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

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

--
-- Ketidakleluasaan untuk tabel `user_emails`
--
ALTER TABLE `user_emails`
  ADD CONSTRAINT `user_emails_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
