<?php
/**
 * Helper umum untuk semua endpoint backend.
 * Diatur agar bisa diakses dari frontend di server/domain berbeda.
 */

// API_SECRET diambil dari file konfigurasi khusus backend (bukan didefinisikan di sini).
require_once __DIR__ . '/../konfig.php';

// Whitelist origin frontend yang boleh akses (untuk kebutuhan browser langsung / debugging).
// Karena frontend di sini adalah PHP server-side (bukan JS fetch), origin check
// tidak wajib mengunci akses, tapi tetap dipasang agar aman kalau suatu saat
// dipanggil dari JS juga.
$allowedOrigins = [
    'http://localhost',
    'http://localhost:8000',
    'http://127.0.0.1:8000',
];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $allowedOrigins, true)) {
    header("Access-Control-Allow-Origin: $origin");
}
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

function jsonResponse(bool $success, $data = null, string $message = '', int $code = 200): void
{
    http_response_code($code);
    echo json_encode(['success' => $success, 'message' => $message, 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit;
}

function getRequestBody(): array
{
    $body = json_decode(file_get_contents('php://input'), true);
    return is_array($body) ? $body : [];
}

/**
 * Token API sederhana: hasil base64("username|secret_tetap").
 * Backend & frontend sama-sama tahu API_SECRET ini (server-to-server, bukan disebar ke browser).
 * Nilai API_SECRET didefinisikan di konfig.php (di-require di atas).
 */

function buatToken(string $username): string
{
    return base64_encode($username . '|' . hash_hmac('sha256', $username, API_SECRET));
}

function requireAuth(): string
{
    $headers = getallheaders();
    $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';

    if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
        jsonResponse(false, null, 'Token tidak ditemukan.', 401);
    }

    $decoded = base64_decode(substr($authHeader, 7), true);
    if (!$decoded || !str_contains($decoded, '|')) {
        jsonResponse(false, null, 'Token tidak valid.', 401);
    }

    [$username, $signature] = explode('|', $decoded, 2);
    $expected = hash_hmac('sha256', $username, API_SECRET);

    if (!hash_equals($expected, $signature)) {
        jsonResponse(false, null, 'Token tidak valid.', 401);
    }

    return $username;
}
