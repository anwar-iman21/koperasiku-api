<?php
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];

function validasi_barang($b, $wajibSemua = true) {
    $e = [];
    if ($wajibSemua || array_key_exists('nama', $b)) {
        if (!isset($b['nama']) || !is_string($b['nama']) || trim($b['nama']) === '') $e[] = 'nama wajib diisi (teks)';
    }
    if ($wajibSemua || array_key_exists('kategori', $b)) {
        if (!isset($b['kategori']) || !is_string($b['kategori']) || trim($b['kategori']) === '') $e[] = 'kategori wajib diisi (teks)';
    }
    if ($wajibSemua || array_key_exists('harga', $b)) {
        if (!isset($b['harga']) || !is_numeric($b['harga']) || $b['harga'] < 0) $e[] = 'harga wajib angka >= 0';
    }
    if ($wajibSemua || array_key_exists('stok', $b)) {
        if (!isset($b['stok']) || !is_numeric($b['stok']) || (int)$b['stok'] < 0) $e[] = 'stok wajib bilangan bulat >= 0';
    }
    if (isset($b['stok_minimum']) && (!is_numeric($b['stok_minimum']) || (int)$b['stok_minimum'] < 0)) $e[] = 'stok_minimum wajib bilangan bulat >= 0';
    return $e;
}

if ($method === 'GET') {
    if (isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $stmt = $mysqli->prepare('SELECT * FROM barang WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if (!$row) galat(404, 'BARANG_TIDAK_DITEMUKAN', 'Barang dengan id tersebut tidak ada.');
        $row['habis'] = ((int)$row['stok'] === 0);
        kirim_json(200, $row);
    }

    if (isset($_GET['stok_rendah'])) {
        $res = $mysqli->query('SELECT * FROM barang WHERE stok <= stok_minimum ORDER BY stok ASC');
        $data = [];
        while ($r = $res->fetch_assoc()) { $r['habis'] = ((int)$r['stok'] === 0); $data[] = $r; }
        kirim_json(200, ['data' => $data, 'total' => count($data)]);
    }

    $where = []; $params = []; $types = '';
    if (!empty($_GET['q'])) { $where[] = 'nama LIKE ?'; $params[] = '%' . $_GET['q'] . '%'; $types .= 's'; }
    if (!empty($_GET['kategori'])) { $where[] = 'kategori = ?'; $params[] = $_GET['kategori']; $types .= 's'; }
    $sql = 'SELECT * FROM barang' . (count($where) ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY nama ASC';
    $stmt = $mysqli->prepare($sql);
    if ($types) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();
    $data = [];
    while ($r = $res->fetch_assoc()) { $r['habis'] = ((int)$r['stok'] === 0); $data[] = $r; }
    kirim_json(200, ['data' => $data, 'total' => count($data)]);
}

$claims = wajib_login();

if ($method === 'POST') {
    $b = baca_json_body();
    $errs = validasi_barang($b, true);
    if ($errs) galat(422, 'VALIDASI_GAGAL', 'Data barang tidak sah.', $errs);

    $nama = trim($b['nama']); $kategori = trim($b['kategori']);
    $harga = (float)$b['harga']; $stok = (int)$b['stok'];
    $stok_minimum = isset($b['stok_minimum']) ? (int)$b['stok_minimum'] : 5;

    $stmt = $mysqli->prepare('INSERT INTO barang (nama, kategori, harga, stok, stok_minimum) VALUES (?,?,?,?,?)');
    $stmt->bind_param('ssdii', $nama, $kategori, $harga, $stok, $stok_minimum);
    $stmt->execute();
    $id = $stmt->insert_id;

    kirim_json(201, ['id' => $id, 'nama' => $nama, 'kategori' => $kategori, 'harga' => $harga, 'stok' => $stok, 'stok_minimum' => $stok_minimum, 'habis' => $stok === 0], ['Location' => "/api/barang.php?id=$id"]);
}

if ($method === 'PUT') {
    if (!isset($_GET['id'])) galat(422, 'ID_WAJIB', 'Sertakan ?id=<angka> pada URL.');
    $id = (int)$_GET['id'];
    $b = baca_json_body();
    $errs = validasi_barang($b, false);
    if ($errs) galat(422, 'VALIDASI_GAGAL', 'Data barang tidak sah.', $errs);

    $stmt = $mysqli->prepare('SELECT id FROM barang WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    if (!$stmt->get_result()->fetch_assoc()) galat(404, 'BARANG_TIDAK_DITEMUKAN', 'Barang dengan id tersebut tidak ada.');

    $fields = []; $params = []; $types = '';
    foreach (['nama' => 's', 'kategori' => 's', 'harga' => 'd', 'stok' => 'i', 'stok_minimum' => 'i'] as $f => $t) {
        if (array_key_exists($f, $b)) {
            $fields[] = "$f = ?";
            $params[] = $t === 's' ? trim($b[$f]) : ($t === 'd' ? (float)$b[$f] : (int)$b[$f]);
            $types .= $t;
        }
    }
    if (!$fields) galat(422, 'TIDAK_ADA_PERUBAHAN', 'Sertakan minimal satu field untuk diubah.');
    $params[] = $id; $types .= 'i';
    $stmt = $mysqli->prepare('UPDATE barang SET ' . implode(', ', $fields) . ' WHERE id = ?');
    $stmt->bind_param($types, ...$params);
    $stmt->execute();

    $stmt = $mysqli->prepare('SELECT * FROM barang WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $row['habis'] = ((int)$row['stok'] === 0);
    kirim_json(200, $row);
}

galat(405, 'METODE_TIDAK_DIIZINKAN', 'Metode tidak didukung untuk endpoint ini.');
