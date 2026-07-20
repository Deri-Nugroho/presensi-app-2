<?php
// Ambil setting koneksi database (DB_HOST, DB_NAME, DB_USER, DB_PASS)
// dari file konfigurasi khusus backend.
require_once __DIR__ . '/../konfig.php';

/**
 * Membuat database & tabel otomatis jika belum ada.
 * Dipanggil sekali per request lewat getConnection() -> ensureSchema().
 * Aman dipanggil berulang kali karena semua pakai IF NOT EXISTS.
 */
function ensureSchema(PDO $pdoTanpaDb): void
{
    // 1. Buat database jika belum ada
    $pdoTanpaDb->exec(
        'CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '`
         CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
    );
    $pdoTanpaDb->exec('USE `' . DB_NAME . '`');

    // 2. Buat tabel users jika belum ada (akun login, password PLAIN TEXT
    //    sesuai permintaan — hanya untuk pembelajaran/prototipe)
    $pdoTanpaDb->exec(
        'CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB'
    );

    // 3. Buat tabel siswa jika belum ada
    $pdoTanpaDb->exec(
        'CREATE TABLE IF NOT EXISTS siswa (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nis VARCHAR(20) NOT NULL UNIQUE,
            nama VARCHAR(100) NOT NULL,
            kelas VARCHAR(20) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB'
    );

    // 4. Buat tabel presensi jika belum ada
    $pdoTanpaDb->exec(
        'CREATE TABLE IF NOT EXISTS presensi (
            id INT AUTO_INCREMENT PRIMARY KEY,
            siswa_id INT NOT NULL,
            tanggal DATE NOT NULL,
            status ENUM("Hadir","Sakit","Izin","Alpa") NOT NULL DEFAULT "Hadir",
            keterangan VARCHAR(255) DEFAULT NULL,
            dicatat_oleh VARCHAR(50) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unik_presensi_per_hari (siswa_id, tanggal),
            FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE
        ) ENGINE=InnoDB'
    );

    // 5. Isi akun default HANYA jika tabel users masih kosong
    //    username: guru1, guru2, guru3 — password semua: 123 (plain text, tanpa hash)
    $jumlahUser = (int) $pdoTanpaDb->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($jumlahUser === 0) {
        $pdoTanpaDb->exec(
            "INSERT INTO users (username, password) VALUES
             ('guru1', '123'),
             ('guru2', '123'),
             ('guru3', '123')"
        );
    }

    // 6. Isi data contoh siswa HANYA jika tabel siswa masih kosong
    $jumlahSiswa = (int) $pdoTanpaDb->query('SELECT COUNT(*) FROM siswa')->fetchColumn();
    if ($jumlahSiswa === 0) {
        $pdoTanpaDb->exec(
            "INSERT INTO siswa (nis, nama, kelas) VALUES
             ('2324001', 'Ahmad Fauzi', 'XII RPL 1'),
             ('2324002', 'Siti Rahma', 'XII RPL 1'),
             ('2324003', 'Budi Prasetyo', 'XII RPL 1'),
             ('2324004', 'Dewi Lestari', 'XII TKJ 2'),
             ('2324005', 'Rian Hidayat', 'XII TKJ 2')"
        );
    }
}

function getConnection(): PDO
{
    try {
        // Konek dulu TANPA nama database, supaya bisa CREATE DATABASE kalau belum ada
        $dsnTanpaDb = 'mysql:host=' . DB_HOST . ';charset=utf8mb4';
        $pdoTanpaDb = new PDO($dsnTanpaDb, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        ensureSchema($pdoTanpaDb);

        return $pdoTanpaDb; // sudah otomatis USE ke database yang benar
    } catch (PDOException $e) {
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Koneksi/setup database gagal: ' . $e->getMessage()]);
        exit;
    }
}
