-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Nov 03, 2026 at 06:57 AM
-- Server version: 8.0.30
-- PHP Version: 8.3.26

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `perpustakaan`
--

-- --------------------------------------------------------

--
-- Table structure for table `buku`
--

CREATE TABLE `buku` (
  `id_buku` int NOT NULL,
  `id_kategori` int DEFAULT NULL,
  `judul` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `penulis` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `penerbit` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `tahun_terbit` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `deskripsi` text COLLATE utf8mb4_general_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `kategori`
--

CREATE TABLE `kategori` (
  `id_kategori` int NOT NULL,
  `kategori` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `peminjaman`
--

CREATE TABLE `peminjaman` (
  `id_peminjaman` int NOT NULL,
  `id_user` int DEFAULT NULL,
  `id_buku` int DEFAULT NULL,
  `tanggal_peminjaman` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `tanggal_pengembalian` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status_peminjam` enum('dipinjam','dikembalikan') COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ulasan`
--

CREATE TABLE `ulasan` (
  `id_ulasan` int NOT NULL,
  `id_user` int DEFAULT NULL,
  `id_buku` int DEFAULT NULL,
  `ulasan` text COLLATE utf8mb4_general_ci,
  `rating` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `id_user` int NOT NULL,
  `nama` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `username` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `alamat` text COLLATE utf8mb4_general_ci,
  `no_telepon` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `level` enum('admin','petugas','peminjam') COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `buku`
--
ALTER TABLE `buku`
  ADD PRIMARY KEY (`id_buku`),
  ADD KEY `id_kategori` (`id_kategori`);

--
-- Indexes for table `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id_kategori`);

--
-- Indexes for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD PRIMARY KEY (`id_peminjaman`),
  ADD KEY `id_user` (`id_user`),
  ADD KEY `id_buku` (`id_buku`);

--
-- Indexes for table `ulasan`
--
ALTER TABLE `ulasan`
  ADD PRIMARY KEY (`id_ulasan`),
  ADD KEY `id_user` (`id_user`),
  ADD KEY `id_buku` (`id_buku`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`id_user`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `buku`
--
ALTER TABLE `buku`
  MODIFY `id_buku` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id_kategori` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `peminjaman`
--
ALTER TABLE `peminjaman`
  MODIFY `id_peminjaman` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `ulasan`
--
ALTER TABLE `ulasan`
  MODIFY `id_ulasan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `id_user` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `buku`
--
ALTER TABLE `buku`
  ADD CONSTRAINT `buku_ibfk_1` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`);

--
-- Constraints for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD CONSTRAINT `peminjaman_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`),
  ADD CONSTRAINT `peminjaman_ibfk_2` FOREIGN KEY (`id_buku`) REFERENCES `buku` (`id_buku`),
  ADD CONSTRAINT `peminjaman_ibfk_3` FOREIGN KEY (`id_buku`) REFERENCES `buku` (`id_buku`);

--
-- Constraints for table `ulasan`
--
ALTER TABLE `ulasan`
  ADD CONSTRAINT `ulasan_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`),
  ADD CONSTRAINT `ulasan_ibfk_2` FOREIGN KEY (`id_buku`) REFERENCES `buku` (`id_buku`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

-- ============================================================
-- FITUR LANJUTAN PERPUSTAKAAN KECIL
-- Bagian ini juga tersedia terpisah pada migrasi_fitur_lanjutan.sql
-- ============================================================
-- Jalankan file ini SATU KALI pada database perpustakaan yang sudah ada.
-- Cocok untuk skema yang disertakan pada project perpus-comfy.
-- Backup database sebelum menjalankan migrasi.

SET NAMES utf8mb4;
-- Stok total eksemplar untuk setiap judul buku.
ALTER TABLE buku
  ADD COLUMN stok INT UNSIGNED NOT NULL DEFAULT 1 AFTER deskripsi;

-- Permintaan peminjaman anggota. Status 'disetujui' menahan satu stok sampai diproses.
CREATE TABLE reservasi_buku (
  id_reservasi INT NOT NULL AUTO_INCREMENT,
  id_user INT NOT NULL,
  id_buku INT NOT NULL,
  status ENUM('menunggu','disetujui','ditolak','dibatalkan','dipinjam','selesai') NOT NULL DEFAULT 'menunggu',
  catatan_petugas VARCHAR(500) DEFAULT NULL,
  diproses_oleh INT DEFAULT NULL,
  tanggal_reservasi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  tanggal_diproses DATETIME DEFAULT NULL,
  PRIMARY KEY (id_reservasi),
  KEY idx_reservasi_user_status (id_user, status),
  KEY idx_reservasi_buku_status (id_buku, status),
  CONSTRAINT fk_reservasi_user FOREIGN KEY (id_user) REFERENCES user (id_user) ON DELETE CASCADE,
  CONSTRAINT fk_reservasi_buku FOREIGN KEY (id_buku) REFERENCES buku (id_buku) ON DELETE RESTRICT,
  CONSTRAINT fk_reservasi_petugas FOREIGN KEY (diproses_oleh) REFERENCES user (id_user) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Buku yang disimpan anggota ke daftar favorit.
CREATE TABLE favorit_buku (
  id_favorit INT NOT NULL AUTO_INCREMENT,
  id_user INT NOT NULL,
  id_buku INT NOT NULL,
  tanggal_ditambahkan DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_favorit),
  UNIQUE KEY uq_favorit_user_buku (id_user, id_buku),
  KEY idx_favorit_buku (id_buku),
  CONSTRAINT fk_favorit_user FOREIGN KEY (id_user) REFERENCES user (id_user) ON DELETE CASCADE,
  CONSTRAINT fk_favorit_buku FOREIGN KEY (id_buku) REFERENCES buku (id_buku) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Pesan untuk anggota maupun petugas/admin.
CREATE TABLE notifikasi (
  id_notifikasi INT NOT NULL AUTO_INCREMENT,
  id_user INT NOT NULL,
  judul VARCHAR(150) NOT NULL,
  pesan TEXT NOT NULL,
  tautan VARCHAR(255) DEFAULT NULL,
  jenis ENUM('info','success','warning','danger') NOT NULL DEFAULT 'info',
  dibaca TINYINT(1) NOT NULL DEFAULT 0,
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_notifikasi),
  KEY idx_notifikasi_user_baca (id_user, dibaca, dibuat_pada),
  CONSTRAINT fk_notifikasi_user FOREIGN KEY (id_user) REFERENCES user (id_user) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Sinkronkan nama kolom status dengan yang digunakan aplikasi dan hilangkan FK duplikat.
ALTER TABLE peminjaman
  CHANGE COLUMN status_peminjam status_peminjaman ENUM('dipinjam','dikembalikan') DEFAULT NULL,
  DROP FOREIGN KEY peminjaman_ibfk_3,
  ADD COLUMN id_reservasi INT DEFAULT NULL AFTER id_peminjaman,
  ADD COLUMN tanggal_dikembalikan DATE DEFAULT NULL AFTER tanggal_pengembalian,
  ADD UNIQUE KEY uq_peminjaman_reservasi (id_reservasi),
  ADD KEY idx_peminjaman_buku_status (id_buku, status_peminjaman),
  ADD KEY idx_peminjaman_user_status (id_user, status_peminjaman),
  ADD CONSTRAINT fk_peminjaman_reservasi FOREIGN KEY (id_reservasi) REFERENCES reservasi_buku (id_reservasi) ON DELETE SET NULL;

-- FITUR PRIORITAS TINGGI: DENDA, E-BOOK, EKSEMPLAR, DAN BARCODE
-- Prasyarat: database sudah menjalankan database/migrasi_fitur_lanjutan.sql.
-- Wajib backup database sebelum menjalankan. Jalankan SATU KALI pada MySQL 8.0+.

SET NAMES utf8mb4;
SET SESSION cte_max_recursion_depth = 10000;

-- Tarif denda dan lama peminjaman dapat dikelola melalui halaman Denda.
CREATE TABLE pengaturan_perpustakaan (
  id_pengaturan TINYINT UNSIGNED NOT NULL,
  tarif_denda_per_hari DECIMAL(10,2) NOT NULL DEFAULT 1000.00,
  masa_pinjam_hari SMALLINT UNSIGNED NOT NULL DEFAULT 7,
  diperbarui_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_pengaturan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO pengaturan_perpustakaan (id_pengaturan, tarif_denda_per_hari, masa_pinjam_hari)
VALUES (1, 1000.00, 7);

-- Satu baris mewakili satu salinan fisik buku. Barcode otomatis dibuat dari aplikasi.
CREATE TABLE eksemplar_buku (
  id_eksemplar INT NOT NULL AUTO_INCREMENT,
  id_buku INT NOT NULL,
  barcode VARCHAR(40) NOT NULL,
  status ENUM('tersedia','direservasi','dipinjam','rusak','hilang') NOT NULL DEFAULT 'tersedia',
  keterangan VARCHAR(500) DEFAULT NULL,
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diperbarui_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_eksemplar),
  UNIQUE KEY uq_eksemplar_barcode (barcode),
  KEY idx_eksemplar_buku_status (id_buku, status),
  CONSTRAINT fk_eksemplar_buku FOREIGN KEY (id_buku) REFERENCES buku (id_buku) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE peminjaman
  ADD COLUMN id_eksemplar INT DEFAULT NULL AFTER id_buku,
  ADD KEY idx_peminjaman_eksemplar_status (id_eksemplar, status_peminjaman),
  ADD CONSTRAINT fk_peminjaman_eksemplar FOREIGN KEY (id_eksemplar) REFERENCES eksemplar_buku (id_eksemplar) ON DELETE SET NULL;

ALTER TABLE reservasi_buku
  ADD COLUMN id_eksemplar INT DEFAULT NULL AFTER id_buku,
  ADD KEY idx_reservasi_eksemplar_status (id_eksemplar, status),
  ADD CONSTRAINT fk_reservasi_eksemplar FOREIGN KEY (id_eksemplar) REFERENCES eksemplar_buku (id_eksemplar) ON DELETE SET NULL;

-- Pastikan minimal ada satu salinan untuk setiap peminjaman aktif dan reservasi disetujui lama.
-- Jumlah stok yang lebih besar dari kebutuhan tetap dipertahankan.
UPDATE buku b
SET b.stok = GREATEST(
  COALESCE(b.stok, 0),
  (SELECT COUNT(*) FROM peminjaman p WHERE p.id_buku = b.id_buku AND p.status_peminjaman = 'dipinjam') +
  (SELECT COUNT(*) FROM reservasi_buku r WHERE r.id_buku = b.id_buku AND r.status = 'disetujui')
);

-- Membuat barcode awal dari angka stok yang sudah ada.
INSERT INTO eksemplar_buku (id_buku, barcode, status)
WITH RECURSIVE nomor (n) AS (
  SELECT 1
  UNION ALL
  SELECT n + 1 FROM nomor WHERE n < 10000
)
SELECT b.id_buku,
       CONCAT('BK', LPAD(b.id_buku, 5, '0'), '-', LPAD(nomor.n, 4, '0')),
       'tersedia'
FROM buku b
JOIN nomor ON nomor.n <= b.stok;

-- Kaitkan peminjaman aktif yang sudah ada ke salinan fisik masing-masing.
UPDATE peminjaman p
JOIN (
  SELECT urut_pinjam.id_peminjaman, urut_eksemplar.id_eksemplar
  FROM (
    SELECT id_peminjaman, id_buku,
           ROW_NUMBER() OVER (PARTITION BY id_buku ORDER BY id_peminjaman) AS nomor_urut
    FROM peminjaman
    WHERE status_peminjaman = 'dipinjam'
  ) urut_pinjam
  JOIN (
    SELECT id_eksemplar, id_buku,
           ROW_NUMBER() OVER (PARTITION BY id_buku ORDER BY id_eksemplar) AS nomor_urut
    FROM eksemplar_buku
  ) urut_eksemplar
    ON urut_eksemplar.id_buku = urut_pinjam.id_buku
   AND urut_eksemplar.nomor_urut = urut_pinjam.nomor_urut
) pasangan ON pasangan.id_peminjaman = p.id_peminjaman
SET p.id_eksemplar = pasangan.id_eksemplar
WHERE p.id_eksemplar IS NULL;

UPDATE eksemplar_buku e
JOIN peminjaman p ON p.id_eksemplar = e.id_eksemplar
SET e.status = 'dipinjam'
WHERE p.status_peminjaman = 'dipinjam';

-- Kaitkan reservasi yang sudah disetujui ke salinan yang masih tersedia.
UPDATE reservasi_buku r
JOIN (
  SELECT urut_reservasi.id_reservasi, salinan.id_eksemplar
  FROM (
    SELECT id_reservasi, id_buku,
           ROW_NUMBER() OVER (PARTITION BY id_buku ORDER BY id_reservasi) AS nomor_urut
    FROM reservasi_buku
    WHERE status = 'disetujui'
  ) urut_reservasi
  JOIN (
    SELECT e.id_eksemplar, e.id_buku,
           ROW_NUMBER() OVER (PARTITION BY e.id_buku ORDER BY e.id_eksemplar) AS nomor_urut
    FROM eksemplar_buku e
    WHERE e.status = 'tersedia'
  ) salinan
    ON salinan.id_buku = urut_reservasi.id_buku
   AND salinan.nomor_urut = urut_reservasi.nomor_urut
) pasangan ON pasangan.id_reservasi = r.id_reservasi
SET r.id_eksemplar = pasangan.id_eksemplar
WHERE r.status = 'disetujui';

UPDATE eksemplar_buku e
JOIN reservasi_buku r ON r.id_eksemplar = e.id_eksemplar
SET e.status = 'direservasi'
WHERE r.status = 'disetujui';

-- Sinkronkan stok dengan jumlah salinan fisik yang tercatat.
UPDATE buku b
SET b.stok = (SELECT COUNT(*) FROM eksemplar_buku e WHERE e.id_buku = b.id_buku);

-- Satu denda maksimum untuk setiap transaksi peminjaman.
CREATE TABLE denda (
  id_denda INT NOT NULL AUTO_INCREMENT,
  id_peminjaman INT NOT NULL,
  id_user INT NOT NULL,
  hari_terlambat INT UNSIGNED NOT NULL,
  tarif_per_hari DECIMAL(10,2) NOT NULL,
  total_denda DECIMAL(12,2) NOT NULL,
  status ENUM('belum_bayar','lunas','dibebaskan') NOT NULL DEFAULT 'belum_bayar',
  tanggal_dibayar DATETIME DEFAULT NULL,
  diproses_oleh INT DEFAULT NULL,
  catatan VARCHAR(500) DEFAULT NULL,
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diperbarui_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_denda),
  UNIQUE KEY uq_denda_peminjaman (id_peminjaman),
  KEY idx_denda_user_status (id_user, status),
  CONSTRAINT fk_denda_peminjaman FOREIGN KEY (id_peminjaman) REFERENCES peminjaman (id_peminjaman) ON DELETE RESTRICT,
  CONSTRAINT fk_denda_user FOREIGN KEY (id_user) REFERENCES user (id_user) ON DELETE RESTRICT,
  CONSTRAINT fk_denda_petugas FOREIGN KEY (diproses_oleh) REFERENCES user (id_user) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- File PDF/EPUB disimpan di uploads/ebooks, bukan sebagai BLOB di database.
CREATE TABLE file_buku (
  id_file_buku INT NOT NULL AUTO_INCREMENT,
  id_buku INT NOT NULL,
  nama_asli VARCHAR(255) NOT NULL,
  nama_file VARCHAR(100) NOT NULL,
  format ENUM('pdf','epub') NOT NULL,
  mime_type VARCHAR(100) NOT NULL,
  ukuran_bytes BIGINT UNSIGNED NOT NULL,
  diunggah_oleh INT DEFAULT NULL,
  diunggah_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_file_buku),
  KEY idx_file_buku_buku (id_buku),
  CONSTRAINT fk_file_buku_judul FOREIGN KEY (id_buku) REFERENCES buku (id_buku) ON DELETE CASCADE,
  CONSTRAINT fk_file_buku_pengunggah FOREIGN KEY (diunggah_oleh) REFERENCES user (id_user) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
