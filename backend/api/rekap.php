<?php
/**
 * GET /api/rekap.php?dari=2026-07-01&sampai=2026-07-16
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

requireAuth();
$pdo = getConnection();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(false, null, 'Metode tidak diizinkan.', 405);
}

$dari = $_GET['dari'] ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');

$stmt = $pdo->prepare(
    'SELECT s.nis, s.nama, s.kelas,
            SUM(p.status = "Hadir") AS hadir,
            SUM(p.status = "Sakit") AS sakit,
            SUM(p.status = "Izin") AS izin,
            SUM(p.status = "Alpa") AS alpa
     FROM siswa s
     LEFT JOIN presensi p ON p.siswa_id = s.id AND p.tanggal BETWEEN ? AND ?
     GROUP BY s.id
     ORDER BY s.kelas, s.nama'
);
$stmt->execute([$dari, $sampai]);

jsonResponse(true, ['dari' => $dari, 'sampai' => $sampai, 'rekap' => $stmt->fetchAll()]);
