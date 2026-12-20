<?php
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    galat(405, 'METODE_TIDAK_DIIZINKAN', 'Gunakan GET untuk riwayat.');
}
wajib_login();

if (isset($_GET['barang_id'])) {
    $barangId = (int)$_GET['barang_id'];
    if ($barangId <= 0) galat(422, 'PARAMETER_TIDAK_SAH', 'barang_id harus berupa angka positif.');
    $cek = $mysqli->prepare('SELECT id, nama, kategori FROM barang WHERE id = ?');
    $cek->bind_param('i', $barangId);
    $cek->execute();
    $barang = $cek->get_result()->fetch_assoc();
    if (!$barang) galat(404, 'BARANG_TIDAK_DITEMUKAN', 'Barang dengan id tersebut tidak ada.');
} else {
    $barangId = null;
    $barang = null;
}

$kategori = trim($_GET['kategori'] ?? '');
$sql = 'SELECT t.id, t.barang_id, b.nama AS nama_barang, b.kategori, t.jumlah, t.harga_satuan,
               t.total_harga, t.status, t.sumber, t.dibuat_pada, t.dibatalkan_pada
        FROM transaksi t JOIN barang b ON b.id = t.barang_id';
if ($barangId !== null && $kategori !== '') {
    $sql .= ' WHERE t.barang_id = ? AND b.kategori = ?';
    $stmt = $mysqli->prepare($sql . ' ORDER BY t.dibuat_pada DESC, t.id DESC');
    $stmt->bind_param('is', $barangId, $kategori);
} elseif ($barangId !== null) {
    $sql .= ' WHERE t.barang_id = ?';
    $stmt = $mysqli->prepare($sql . ' ORDER BY t.dibuat_pada DESC, t.id DESC');
    $stmt->bind_param('i', $barangId);
} elseif ($kategori !== '') {
    $sql .= ' WHERE b.kategori = ?';
    $stmt = $mysqli->prepare($sql . ' ORDER BY t.dibuat_pada DESC, t.id DESC');
    $stmt->bind_param('s', $kategori);
} else {
    $stmt = $mysqli->prepare($sql . ' ORDER BY t.dibuat_pada DESC, t.id DESC');
}
$stmt->execute();
$res = $stmt->get_result();
$data = [];
while ($r = $res->fetch_assoc()) $data[] = $r;

kirim_json(200, ['barang' => $barang, 'kategori' => $kategori ?: null, 'riwayat' => $data, 'total' => count($data)]);
