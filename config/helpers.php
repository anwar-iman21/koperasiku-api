<?php
define('APP_SECRET', getenv('APP_SECRET') ?: 'ganti-rahasia-ini-saat-produksi');
define('TOKEN_TTL', 2 * 60 * 60);

// CORS sederhana supaya public/index.html (dibuka dari origin yang sama atau beda port) bisa panggil API
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

function kirim_json($status, $payload, $headers = []) {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    foreach ($headers as $k => $v) header("$k: $v");
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function galat($status, $code, $message, $detail = null, $headers = []) {
    $body = ['error' => ['code' => $code, 'message' => $message]];
    if ($detail !== null) $body['error']['detail'] = $detail;
    kirim_json($status, $body, $headers);
}

function baca_json_body() {
    $raw = file_get_contents('php://input');
    if ($raw === '' || $raw === false) return [];
    $data = json_decode($raw, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        galat(422, 'JSON_TIDAK_SAH', 'Isi permintaan harus JSON yang valid.');
    }
    return $data ?? [];
}

function b64url_encode($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}
function b64url_decode($data) {
    return base64_decode(strtr($data, '-_', '+/') . str_repeat('=', (4 - strlen($data) % 4) % 4));
}

function buat_token($claims) {
    $claims['exp'] = time() + TOKEN_TTL;
    $body = b64url_encode(json_encode($claims));
    $sig = b64url_encode(hash_hmac('sha256', $body, APP_SECRET, true));
    return "$body.$sig";
}

function verifikasi_token($token) {
    if (!$token || substr_count($token, '.') !== 1) return null;
    [$body, $sig] = explode('.', $token);
    $sigValid = b64url_encode(hash_hmac('sha256', $body, APP_SECRET, true));
    if (!hash_equals($sigValid, $sig)) return null;
    $claims = json_decode(b64url_decode($body), true);
    if (!$claims || $claims['exp'] < time()) return null;
    return $claims;
}

function wajib_login() {
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (!preg_match('/^Bearer\s+(.+)$/', $header, $m)) {
        galat(401, 'TOKEN_KOSONG', 'Kirim header Authorization: Bearer <token>. Login dulu lewat POST /api/login.php', null, ['WWW-Authenticate' => 'Bearer']);
    }
    $claims = verifikasi_token($m[1]);
    if (!$claims) {
        galat(401, 'TOKEN_TIDAK_SAH', 'Token salah atau sudah kedaluwarsa. Silakan login ulang.');
    }
    return $claims;
}
