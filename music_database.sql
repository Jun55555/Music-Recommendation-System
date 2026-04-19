-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 19, 2026 at 07:35 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `music_database`
--

-- --------------------------------------------------------

--
-- Table structure for table `artists`
--

CREATE TABLE `artists` (
  `id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `artists`
--

INSERT INTO `artists` (`id`, `name`) VALUES
(1, 'rejay'),
(2, 'test1'),
(3, 'honey'),
(4, 'Jack'),
(5, 'Adam'),
(6, 'Ram'),
(7, 'Sita'),
(8, 'Taylor'),
(9, 'Mick'),
(10, 'Bee'),
(11, 'Ramesh'),
(12, 'Gita'),
(13, 'Betty'),
(14, 'Mickey'),
(15, 'Geek'),
(16, 'James'),
(17, 'John');

-- --------------------------------------------------------

--
-- Table structure for table `genres`
--

CREATE TABLE `genres` (
  `id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `genres`
--

INSERT INTO `genres` (`id`, `name`) VALUES
(1, 'sad'),
(2, 'Happy'),
(3, 'Pop');

-- --------------------------------------------------------

--
-- Table structure for table `likes`
--

CREATE TABLE `likes` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(11) NOT NULL,
  `song_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `likes`
--

INSERT INTO `likes` (`id`, `user_id`, `song_id`, `created_at`) VALUES
(168, 21, 18, '2026-02-11 08:10:42'),
(169, 21, 19, '2026-02-11 08:11:02'),
(175, 22, 8, '2026-02-11 09:25:47'),
(176, 15, 14, '2026-02-20 10:20:20'),
(177, 16, 8, '2026-04-15 13:39:54');

-- --------------------------------------------------------

--
-- Table structure for table `playlists`
--

CREATE TABLE `playlists` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `name` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `playlists`
--

INSERT INTO `playlists` (`id`, `user_id`, `name`) VALUES
(8, 2, 'my'),
(11, 22, 'billu_playlist'),
(12, 15, 'gajunPlaylist'),
(13, 16, 'Admin_playlist');

-- --------------------------------------------------------

--
-- Table structure for table `playlist_items`
--

CREATE TABLE `playlist_items` (
  `id` int(11) NOT NULL,
  `playlist_id` int(11) DEFAULT NULL,
  `song_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `playlist_items`
--

INSERT INTO `playlist_items` (`id`, `playlist_id`, `song_id`) VALUES
(11, 11, 14),
(12, 11, 7),
(13, 12, 12),
(14, 13, 8);

-- --------------------------------------------------------

--
-- Table structure for table `ratings`
--

CREATE TABLE `ratings` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `song_id` int(11) DEFAULT NULL,
  `rating` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ratings`
--

INSERT INTO `ratings` (`id`, `user_id`, `song_id`, `rating`) VALUES
(1, 2, 2, 5),
(2, 2, 5, 5),
(3, 2, 4, 4),
(4, 2, 3, 3),
(5, 8, 4, 5),
(6, 8, 3, 5),
(7, 8, 3, 5),
(8, 11, 21, 2),
(9, 11, 9, 5),
(10, 15, 21, 1),
(11, 20, 20, 5),
(12, 22, 20, 5),
(13, 22, 21, 5);

-- --------------------------------------------------------

--
-- Table structure for table `songs`
--

CREATE TABLE `songs` (
  `id` int(11) NOT NULL,
  `title` varchar(200) DEFAULT NULL,
  `song_file` varchar(255) DEFAULT NULL,
  `cover_file` varchar(255) DEFAULT NULL,
  `artist_id` int(11) DEFAULT NULL,
  `genre_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `songs`
--

INSERT INTO `songs` (`id`, `title`, `song_file`, `cover_file`, `artist_id`, `genre_id`) VALUES
(7, 'Happy 1', 'background-music-happy-333014.mp3', '', 4, 2),
(8, 'Happy 2', 'happy-444082.mp3', '', 5, 2),
(9, 'Happy 3', 'happy-background-music-442792.mp3', '', 5, 2),
(10, 'Happy 4', 'happy-kids-background-music-364459.mp3', '', 6, 2),
(11, 'Happy 5', 'happy-kids-music-447243.mp3', '', 7, 2),
(12, 'Sad 1', 'sad-documentary-music-background-384728.mp3', '', 8, 1),
(13, 'Sad 2', 'sad-dramatic-music-414118.mp3', '', 9, 1),
(14, 'Sad 3', 'sad-dramatic-piano-sad-alone-drama-262415.mp3', '', 10, 1),
(15, 'Sad 4', 'sad-sad-piano-music-311697.mp3', '', 11, 1),
(16, 'Sad 5', 'sad-sorrowful-piano-music-330768.mp3', '', 12, 1),
(17, 'Pop 1', 'eona-emotional-ambient-pop-351436.mp3', '', 13, 3),
(18, 'Pop 2', 'fun-pop-background-music-419356.mp3', '', 14, 3),
(19, 'Pop 3', 'pop-upbeat-music-425328.mp3', '', 15, 3),
(20, 'Pop 4', 'smilewave-pop-summer-443398.mp3', '', 16, 3),
(21, 'Pop 5', 'upbeat-pop-music-423118.mp3', '', 17, 3);

-- --------------------------------------------------------

--
-- Table structure for table `song_interactions`
--

CREATE TABLE `song_interactions` (
  `user_id` int(11) NOT NULL,
  `song_id` int(11) NOT NULL,
  `play_count` int(11) DEFAULT 0,
  `disliked` tinyint(1) DEFAULT 0,
  `liked` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `song_interactions`
--

INSERT INTO `song_interactions` (`user_id`, `song_id`, `play_count`, `disliked`, `liked`) VALUES
(2, 7, 1, 1, 0),
(2, 8, 0, 1, 0),
(2, 9, 1, 1, 0),
(2, 10, 0, 1, 0),
(2, 11, 1, 1, 0),
(2, 12, 1, 0, 1),
(2, 13, 0, 0, 1),
(2, 14, 2, 0, 1),
(2, 15, 0, 0, 1),
(2, 16, 28, 0, 0),
(2, 17, 1, 0, 1),
(2, 18, 0, 0, 1),
(2, 19, 0, 0, 1),
(2, 20, 0, 0, 1),
(2, 21, 30, 0, 1),
(6, 7, 6, 0, 0),
(6, 8, 8, 0, 0),
(6, 9, 1, 0, 0),
(6, 10, 3, 0, 0),
(6, 11, 6, 0, 0),
(6, 12, 6, 0, 0),
(6, 13, 4, 0, 0),
(6, 14, 6, 0, 0),
(6, 15, 9, 0, 0),
(6, 17, 0, 0, 1),
(6, 18, 0, 0, 1),
(6, 19, 0, 0, 1),
(6, 20, 0, 0, 1),
(6, 21, 11, 0, 1),
(7, 7, 0, 1, 0),
(7, 8, 0, 1, 0),
(7, 9, 0, 1, 0),
(7, 10, 0, 1, 0),
(7, 11, 0, 1, 0),
(7, 16, 1, 0, 0),
(7, 21, 2, 0, 1),
(8, 7, 1, 0, 1),
(8, 8, 5, 0, 1),
(8, 9, 0, 0, 1),
(8, 10, 0, 0, 1),
(8, 11, 2, 0, 1),
(8, 12, 0, 0, 1),
(8, 13, 0, 0, 1),
(8, 14, 2, 0, 1),
(8, 15, 3, 0, 1),
(8, 16, 2, 0, 0),
(8, 17, 0, 0, 1),
(8, 18, 1, 0, 1),
(8, 19, 0, 0, 1),
(8, 20, 2, 0, 1),
(8, 21, 7, 1, 0),
(11, 9, 3, 0, 0),
(11, 18, 1, 0, 0),
(11, 20, 1, 0, 0),
(11, 21, 93, 0, 0),
(15, 12, 2, 0, 0),
(15, 14, 0, 0, 1),
(15, 18, 1, 0, 0),
(15, 20, 1, 0, 0),
(15, 21, 7, 0, 1),
(16, 8, 2, 0, 1),
(20, 7, 0, 1, 0),
(20, 8, 0, 0, 0),
(20, 9, 1, 0, 0),
(20, 10, 1, 0, 0),
(20, 13, 1, 0, 0),
(20, 14, 2, 0, 0),
(20, 18, 0, 1, 0),
(20, 19, 0, 0, 0),
(20, 20, 1, 0, 0),
(20, 21, 0, 1, 0),
(21, 7, 1, 0, 0),
(21, 17, 2, 0, 0),
(21, 18, 0, 0, 1),
(21, 19, 0, 0, 1),
(22, 7, 1, 0, 0),
(22, 8, 5, 0, 1),
(22, 11, 2, 0, 1),
(22, 14, 5, 0, 0),
(22, 18, 2, 0, 1),
(22, 19, 0, 0, 0),
(22, 20, 3, 0, 0),
(22, 21, 1, 0, 1);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(100) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` enum('user','admin','superadmin') DEFAULT 'user',
  `first_name` varchar(100) DEFAULT NULL,
  `middle_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `first_name`, `middle_name`, `last_name`) VALUES
(14, 'raman1', 'raman1@gmail.com', '$2y$10$TXVYwMudwspjqas2hcenY.GXQsHRVPUmmfbumMuCbccvdf5iKMm9C', 'user', 'Raman', '', 'Kc'),
(15, 'gajun', 'gajun@gmail.com', '$2y$10$ujfxM5Re.gJd9Lnv/gh3suf12zU..R9NFoAybakv/pU0buLqYDtzG', 'user', 'Gajun', '', 'Thapa'),
(16, 'admin', 'admin@music.com', '$2y$10$UdOOKXvSRz4VmOXG2fcG/.kG/9LZd6k8KS.IFuBN.XTzhAI.tdiCq', 'superadmin', NULL, NULL, NULL),
(20, 'Tilak', 'tilak@gmail.com', '$2y$10$PFYEqB9U/0FoqaKWrbOdCuxj5xDRY0FWh.xwVO6Om1arKNpZSTpqu', 'user', 'Tilak', '', 'Tamang'),
(21, 'Hari', 'hari@gmail.com', '$2y$10$vAhi7HCPcq1Y1YS3ypSVrum3Ko./dDHFst9Onpu0R8kTjs3jVr8Du', 'user', 'Hari', '', 'Kc'),
(22, 'billu', 'billu@gmail.com', '$2y$10$1R3DjOKqh11fFDaqs8udlepj6Cl1NZJbBQ4eq/8FwOwUsjaJmtZW.', 'user', 'Billu', '', 'Kc');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `artists`
--
ALTER TABLE `artists`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `genres`
--
ALTER TABLE `genres`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `likes`
--
ALTER TABLE `likes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_song_unique` (`user_id`,`song_id`),
  ADD KEY `song_id` (`song_id`);

--
-- Indexes for table `playlists`
--
ALTER TABLE `playlists`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `playlist_items`
--
ALTER TABLE `playlist_items`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `ratings`
--
ALTER TABLE `ratings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `songs`
--
ALTER TABLE `songs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `artist_id` (`artist_id`),
  ADD KEY `genre_id` (`genre_id`);

--
-- Indexes for table `song_interactions`
--
ALTER TABLE `song_interactions`
  ADD PRIMARY KEY (`user_id`,`song_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `artists`
--
ALTER TABLE `artists`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `genres`
--
ALTER TABLE `genres`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `likes`
--
ALTER TABLE `likes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=178;

--
-- AUTO_INCREMENT for table `playlists`
--
ALTER TABLE `playlists`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `playlist_items`
--
ALTER TABLE `playlist_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `ratings`
--
ALTER TABLE `ratings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `songs`
--
ALTER TABLE `songs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `likes`
--
ALTER TABLE `likes`
  ADD CONSTRAINT `likes_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `likes_ibfk_2` FOREIGN KEY (`song_id`) REFERENCES `songs` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `songs`
--
ALTER TABLE `songs`
  ADD CONSTRAINT `songs_ibfk_1` FOREIGN KEY (`artist_id`) REFERENCES `artists` (`id`),
  ADD CONSTRAINT `songs_ibfk_2` FOREIGN KEY (`genre_id`) REFERENCES `genres` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
