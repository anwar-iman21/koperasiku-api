<?php
// Jalankan SEKALI dari CLI: php sql/seed_user.php
require_once __DIR__ . '/../config/db.php';

$users = [
    ['username' => 'pengurus1', 'password' => 'Pengurus-2026!', 'peran' => 'pengurus'],
    ['username' => 'penjaga1',  'password' => 'Penjaga-2026!',  'peran' => 'penjaga'],
];

foreach ($users as $u) {
    $hash = password_hash($u['password'], PASSWORD_DEFAULT);
    $stmt = $mysqli->prepare('INSERT INTO users (username, password_hash, peran) VALUES (?,?,?) ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash)');
    $stmt->bind_param('sss', $u['username'], $hash, $u['peran']);
    $stmt->execute();
    echo "User {$u['username']} ({$u['peran']}) dibuat/diperbarui.\n";
}
