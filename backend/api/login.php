<?php
/**
 * POST /api/login.php
 * Cek username & password ke tabel `users` di database (plain text, tanpa hash
 * — sesuai permintaan, hanya untuk pembelajaran/prototipe).
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, null, 'Metode tidak diizinkan.', 405);
}

$body = getRequestBody();
$username = trim($body['username'] ?? '');
$password = $body['password'] ?? '';

$pdo = getConnection();

$stmt = $pdo->prepare('SELECT username FROM users WHERE username = ? AND password = ?');
$stmt->execute([$username, $password]);
$user = $stmt->fetch();

if (!$user) {
    jsonResponse(false, null, 'Username atau password salah.', 401);
}

jsonResponse(true, [
    'token'    => buatToken($user['username']),
    'username' => $user['username'],
], 'Login berhasil.');
