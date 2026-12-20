<?php
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$claims = wajib_login();

if ($method === 'GET' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $mysqli->prepare('SELECT * FROM transaksi WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row) galat(404, 'TRANSAKSI_TIDAK_DITEMUKAN', 'Transaksi dengan id tersebut tidak ada.');
    kirim_json(200, $row);
}

if ($method === 'GET') {
    $res = $mysqli->query('SELECT t.*, b.nama AS nama_barang FROM transaksi t JOIN barang b ON b.id = t.barang_id ORDER BY t.dibuat_pada DESC LIMIT 100');
    $data = [];
    while ($r = $res->fetch_assoc()) $data[] = $r;
    kirim_json(200, ['data' => $data, 'total' => count($data)]);
}

if ($method === 'POST' && isset($_GET['batalkan'])) {
    if (!isset($_GET['id'])) galat(422, 'ID_WAJIB', 'Sertakan ?id=<angka>.');
    $id = (int)$_GET['id'];

    $mysqli->begin_transaction();
    try {
        $stmt = $mysqli->prepare('SELECT * FROM transaksi WHERE id = ? FOR UPDATE');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $trx = $stmt->get_result()->fetch_assoc();
        if (!$trx) { $mysqli->rollback(); galat(404, 'TRANSAKSI_TIDAK_DITEMUKAN', 'Transaksi dengan id tersebut tidak ada.'); }
        if ($trx['status'] === 'dibatalkan') { $mysqli->rollback(); galat(409, 'SUDAH_DIBATALKAN', 'Transaksi ini sudah dibatalkan sebelumnya.'); }

        $upd = $mysqli->prepare("UPDATE transaksi SET status='dibatalkan', dibatalkan_pada = NOW() WHERE id = ?");
        $upd->bind_param('i', $id);
        $upd->execute();

        $kembalikan = $mysqli->prepare('UPDATE barang SET stok = stok + ? WHERE id = ?');
        $kembalikan->bind_param('ii', $trx['jumlah'], $trx['barang_id']);
        $kembalikan->execute();

        $mysqli->commit();
    } catch (Throwable $e) {
        $mysqli->rollback();
        galat(500, 'GAGAL_BATALKAN', 'Terjadi kesalahan saat membatalkan transaksi.');
    }

    kirim_json(200, ['id' => $id, 'status' => 'dibatalkan']);
}

if ($method === 'POST') {
    $b = baca_json_body();
    $barang_id = (int)($b['barang_id'] ?? 0);
    $jumlah = (int)($b['jumlah'] ?? 0);
    $sumberInput = $b['sumber'] ?? 'manual';
    $sumber = in_array($sumberInput, ['manual', 'ai'], true) ? $sumberInput : 'manual';

    if ($barang_id <= 0 || $jumlah <= 0) {
        galat(422, 'ISIAN_TIDAK_SAH', 'barang_id dan jumlah wajib diisi dengan angka positif.');
    }

    $mysqli->begin_transaction();
    try {
        $stmt = $mysqli->prepare('SELECT * FROM barang WHERE id = ? FOR UPDATE');
        $stmt->bind_param('i', $barang_id);
        $stmt->execute();
        $barang = $stmt->get_result()->fetch_assoc();
        if (!$barang) { $mysqli->rollback(); galat(404, 'BARANG_TIDAK_DITEMUKAN', 'Barang dengan id tersebut tidak ada.'); }
        if ((int)$barang['stok'] === 0) { $mysqli->rollback(); galat(422, 'STOK_HABIS', 'Barang ini sedang habis, tidak bisa dijual.'); }
        if ($jumlah > (int)$barang['stok']) {
            $mysqli->rollback();
            galat(422, 'STOK_TIDAK_CUKUP', "Jumlah beli ($jumlah) melebihi stok tersedia ({$barang['stok']}).");
        }

        $total = $barang['harga'] * $jumlah;
        $insert = $mysqli->prepare('INSERT INTO transaksi (barang_id, jumlah, harga_satuan, total_harga, status, dibuat_oleh, sumber) VALUES (?,?,?,?,"selesai",?,?)');
        $insert->bind_param('iiddis', $barang_id, $jumlah, $barang['harga'], $total, $claims['user_id'], $sumber);
        $insert->execute();
        $trxId = $insert->insert_id;

        $update = $mysqli->prepare('UPDATE barang SET stok = stok - ? WHERE id = ?');
        $update->bind_param('ii', $jumlah, $barang_id);
        $update->execute();

        $mysqli->commit();
    } catch (Throwable $e) {
        $mysqli->rollback();
        galat(500, 'GAGAL_TRANSAKSI', 'Terjadi kesalahan saat menyimpan transaksi.');
    }

    kirim_json(201, ['id' => $trxId, 'barang_id' => $barang_id, 'jumlah' => $jumlah, 'harga_satuan' => $barang['harga'], 'total_harga' => $total, 'status' => 'selesai', 'sumber' => $sumber], ['Location' => "/api/transaksi.php?id=$trxId"]);
}

galat(405, 'METODE_TIDAK_DIIZINKAN', 'Metode tidak didukung untuk endpoint ini.');
