<?php
/**
 * GET    /api/siswa.php        -> daftar semua siswa
 * POST   /api/siswa.php        -> tambah siswa
 * DELETE /api/siswa.php?id=1   -> hapus siswa
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

requireAuth();
$pdo = getConnection();
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $stmt = $pdo->query('SELECT * FROM siswa ORDER BY kelas, nama');
        jsonResponse(true, $stmt->fetchAll());
        break;

    case 'POST':
        $body = getRequestBody();
        $nis = trim($body['nis'] ?? '');
        $nama = trim($body['nama'] ?? '');
        $kelas = trim($body['kelas'] ?? '');

        if ($nis === '' || $nama === '' || $kelas === '') {
            jsonResponse(false, null, 'Semua field wajib diisi.', 400);
        }

        try {
            $stmt = $pdo->prepare('INSERT INTO siswa (nis, nama, kelas) VALUES (?, ?, ?)');
            $stmt->execute([$nis, $nama, $kelas]);
            jsonResponse(true, ['id' => $pdo->lastInsertId()], 'Siswa berhasil ditambahkan.', 201);
        } catch (PDOException $e) {
            jsonResponse(false, null, 'NIS sudah terdaftar.', 409);
        }
        break;

    case 'DELETE':
        $id = $_GET['id'] ?? null;
        if (!$id) {
            jsonResponse(false, null, 'ID wajib disertakan.', 400);
        }
        $stmt = $pdo->prepare('DELETE FROM siswa WHERE id = ?');
        $stmt->execute([$id]);
        jsonResponse(true, null, 'Siswa berhasil dihapus.');
        break;

    default:
        jsonResponse(false, null, 'Metode tidak diizinkan.', 405);
}
