-- =========================================================
-- Database: presensi_siswa
-- Aplikasi Presensi Siswa Harian
-- Akun login disimpan di tabel `users` (guru1/guru2/guru3, password 123,
-- PLAIN TEXT tanpa hash — sesuai permintaan, hanya untuk pembelajaran).
--
-- CATATAN: file ini hanya referensi struktur. Backend sudah otomatis
-- membuat database & tabel ini sendiri (lihat ensureSchema() di
-- backend/config/database.php), jadi import manual TIDAK WAJIB.
-- =========================================================

CREATE DATABASE IF NOT EXISTS presensi_siswa CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE presensi_siswa;

-- Akun login (username & password PLAIN TEXT, tanpa hash)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO users (username, password) VALUES
('guru1', '123'),
('guru2', '123'),
('guru3', '123');

-- Data siswa per kelas
CREATE TABLE IF NOT EXISTS siswa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nis VARCHAR(20) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    kelas VARCHAR(20) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Catatan presensi harian
CREATE TABLE IF NOT EXISTS presensi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    siswa_id INT NOT NULL,
    tanggal DATE NOT NULL,
    status ENUM('Hadir','Sakit','Izin','Alpa') NOT NULL DEFAULT 'Hadir',
    keterangan VARCHAR(255) DEFAULT NULL,
    dicatat_oleh VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unik_presensi_per_hari (siswa_id, tanggal),
    FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Data contoh siswa
INSERT INTO siswa (nis, nama, kelas) VALUES
('2324001', 'Ahmad Fauzi', 'XII RPL 1'),
('2324002', 'Siti Rahma', 'XII RPL 1'),
('2324003', 'Budi Prasetyo', 'XII RPL 1'),
('2324004', 'Dewi Lestari', 'XII TKJ 2'),
('2324005', 'Rian Hidayat', 'XII TKJ 2');
