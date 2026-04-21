-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 03, 2025 at 03:37 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `baby_monitoring`
--

-- --------------------------------------------------------

--
-- Table structure for table `bayi`
--

CREATE TABLE `bayi` (
  `id` int(11) NOT NULL,
  `nama_bayi` varchar(100) NOT NULL,
  `tanggal_lahir` date NOT NULL,
  `jenis_kelamin` enum('L','P') NOT NULL,
  `nama_ibu` varchar(100) NOT NULL,
  `nama_ayah` varchar(100) DEFAULT NULL,
  `alamat` text NOT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bayi`
--

INSERT INTO `bayi` (`id`, `nama_bayi`, `tanggal_lahir`, `jenis_kelamin`, `nama_ibu`, `nama_ayah`, `alamat`, `no_hp`, `created_at`) VALUES
(9, 'Aurum Alive', '2025-10-03', 'P', 'Jumilah', 'Tarjo', 'Lamongan', '08975910060', '2025-12-03 13:14:10'),
(10, 'Briana Arabella', '2025-09-28', 'P', 'Elsa Lady', 'Arfah Muzaky', 'Lamongan', '081515683419', '2025-12-03 14:00:49');

-- --------------------------------------------------------

--
-- Table structure for table `data_bayi`
--

CREATE TABLE `data_bayi` (
  `id` int(11) NOT NULL,
  `bayi_id` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `berat_badan` decimal(5,2) NOT NULL,
  `tinggi_badan` decimal(5,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `data_bayi`
--

INSERT INTO `data_bayi` (`id`, `bayi_id`, `tanggal`, `berat_badan`, `tinggi_badan`, `created_at`) VALUES
(8, 9, '2025-11-03', 1.88, 54.00, '2025-12-03 13:15:43'),
(9, 9, '2025-12-03', 2.36, 54.00, '2025-12-03 13:16:38'),
(10, 9, '2025-12-03', 2.29, 54.00, '2025-12-03 13:20:36'),
(11, 10, '2025-10-28', 3.63, 50.00, '2025-12-03 14:04:24');

-- --------------------------------------------------------

--
-- Table structure for table `imunisasi`
--

CREATE TABLE `imunisasi` (
  `id` int(11) NOT NULL,
  `bayi_id` int(11) NOT NULL,
  `jenis_imunisasi` varchar(100) NOT NULL,
  `tanggal_imunisasi` date NOT NULL,
  `petugas` varchar(100) DEFAULT 'Kader',
  `keterangan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `imunisasi`
--

INSERT INTO `imunisasi` (`id`, `bayi_id`, `jenis_imunisasi`, `tanggal_imunisasi`, `petugas`, `keterangan`, `created_at`) VALUES
(8, 9, 'BCG', '2025-11-03', 'Kader', NULL, '2025-12-03 13:15:43'),
(9, 9, 'DPT-HB-Hib 1', '2025-12-03', 'Kader', NULL, '2025-12-03 13:16:38'),
(10, 9, 'DPT-HB-Hib 2', '2025-12-03', 'Kader', NULL, '2025-12-03 13:20:36'),
(11, 10, 'BCG', '2025-10-28', 'Kader', NULL, '2025-12-03 14:04:24');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` varchar(100) DEFAULT NULL,
  `posisi` varchar(50) DEFAULT 'Kader Posyandu',
  `foto_profil` varchar(255) DEFAULT 'default_avatar.png',
  `no_hp` varchar(20) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `nama_lengkap`, `posisi`, `foto_profil`, `no_hp`, `alamat`, `created_at`) VALUES
(2, 'admin', '$2y$10$yKQIMNnsJr8zOKla7If.X.FDi0/1T2g2HibNF9xWBYyZuC2AyIXK2', 'Jumini', 'Ketua Kader', 'profile_69303bab0fdfa.png', '081234567890', 'Sendang', '2025-12-03 13:08:39');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bayi`
--
ALTER TABLE `bayi`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `data_bayi`
--
ALTER TABLE `data_bayi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `bayi_id` (`bayi_id`);

--
-- Indexes for table `imunisasi`
--
ALTER TABLE `imunisasi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `bayi_id` (`bayi_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bayi`
--
ALTER TABLE `bayi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `data_bayi`
--
ALTER TABLE `data_bayi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `imunisasi`
--
ALTER TABLE `imunisasi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `data_bayi`
--
ALTER TABLE `data_bayi`
  ADD CONSTRAINT `data_bayi_ibfk_1` FOREIGN KEY (`bayi_id`) REFERENCES `bayi` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `imunisasi`
--
ALTER TABLE `imunisasi`
  ADD CONSTRAINT `imunisasi_ibfk_1` FOREIGN KEY (`bayi_id`) REFERENCES `bayi` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
