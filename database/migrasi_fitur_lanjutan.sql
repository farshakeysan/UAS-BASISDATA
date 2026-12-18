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

