<?php
/**
 * GET  /api/presensi.php?tanggal=2026-07-16  -> daftar siswa + status presensi tanggal itu
 * POST /api/presensi.php                     -> simpan/update presensi (bulk per hari)
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

$username = requireAuth();
$pdo = getConnection();
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $tanggal = $_GET['tanggal'] ?? date('Y-m-d');

        $stmt = $pdo->prepare(
            'SELECT s.id, s.nis, s.nama, s.kelas, p.status, p.keterangan
             FROM siswa s
             LEFT JOIN presensi p ON p.siswa_id = s.id AND p.tanggal = ?
             ORDER BY s.kelas, s.nama'
        );
        $stmt->execute([$tanggal]);
        jsonResponse(true, ['tanggal' => $tanggal, 'siswa' => $stmt->fetchAll()]);
        break;

    case 'POST':
        $body = getRequestBody();
        $tanggal = $body['tanggal'] ?? date('Y-m-d');
        $daftar = $body['data'] ?? []; // [{siswa_id, status, keterangan}, ...]

        if (empty($daftar)) {
            jsonResponse(false, null, 'Data presensi kosong.', 400);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO presensi (siswa_id, tanggal, status, keterangan, dicatat_oleh)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE status = VALUES(status), keterangan = VALUES(keterangan), dicatat_oleh = VALUES(dicatat_oleh)'
        );

        foreach ($daftar as $item) {
            $stmt->execute([
                $item['siswa_id'],
                $tanggal,
                $item['status'] ?? 'Hadir',
                $item['keterangan'] ?: null,
                $username,
            ]);
        }

        jsonResponse(true, null, 'Presensi tanggal ' . $tanggal . ' berhasil disimpan.');
        break;

    default:
        jsonResponse(false, null, 'Metode tidak diizinkan.', 405);
}
