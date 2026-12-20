<?php
// POST /api/login.php
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    galat(405, 'METODE_TIDAK_DIIZINKAN', 'Gunakan POST untuk login.');
}

$body = baca_json_body();
$username = trim($body['username'] ?? '');
$password = (string)($body['password'] ?? '');

if ($username === '' || $password === '') {
    galat(422, 'ISIAN_TIDAK_SAH', 'username dan password wajib diisi.');
}

$stmt = $mysqli->prepare('SELECT id, username, password_hash, peran FROM users WHERE username = ?');
$stmt->bind_param('s', $username);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user || !password_verify($password, $user['password_hash'])) {
    galat(401, 'LOGIN_GAGAL', 'Username atau password salah.');
}

$token = buat_token(['user_id' => $user['id'], 'username' => $user['username'], 'peran' => $user['peran']]);

kirim_json(200, ['token' => $token, 'peran' => $user['peran'], 'username' => $user['username'], 'kedaluwarsa_dalam_detik' => TOKEN_TTL]);
