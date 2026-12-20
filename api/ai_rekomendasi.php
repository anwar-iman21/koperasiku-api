<?php
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    galat(405, 'METODE_TIDAK_DIIZINKAN', 'Gunakan POST.');
}
wajib_login();

$b = baca_json_body();
$kebutuhan = trim($b['kebutuhan'] ?? '');
$anggaran = isset($b['anggaran']) ? (float)$b['anggaran'] : null;

if ($kebutuhan === '' || $anggaran === null || $anggaran <= 0) {
    galat(422, 'ISIAN_TIDAK_SAH', 'kebutuhan (teks) dan anggaran (angka > 0) wajib diisi.');
}

$res = $mysqli->query('SELECT id, nama, kategori, harga, stok FROM barang WHERE stok > 0 ORDER BY nama');
$stokTersedia = [];
while ($r = $res->fetch_assoc()) $stokTersedia[(int)$r['id']] = $r;

if (!$stokTersedia) {
    kirim_json(200, ['saran' => [], 'total_harga' => 0, 'sisa' => $anggaran, 'sumber_ai' => false, 'catatan' => 'Tidak ada barang dengan stok tersedia saat ini.']);
}

$konfig = file_exists(__DIR__ . '/../config/omniroute.php')
    ? require __DIR__ . '/../config/omniroute.php'
    : require __DIR__ . '/../config/omniroute.example.php';

$apiKey = trim((string)($konfig['api_key'] ?? ''));
$model = trim((string)($konfig['model'] ?? ''));
if ($apiKey === '' || $apiKey === 'ISI_API_KEY_DARI_RUANG_UJIAN' || $model === '' || $model === 'ISI_NAMA_MODEL_DARI_RUANG_UJIAN') {
    kirim_json(200, [
        'saran' => [], 'total_harga' => 0, 'sisa' => $anggaran, 'sumber_ai' => false,
        'catatan' => 'AI belum dikonfigurasi. Isi api_key dan model di config/omniroute.php atau atur OMNIROUTE_API_KEY dan OMNIROUTE_MODEL.',
    ]);
}

$daftarUntukAI = array_map(fn($x) => ['id' => $x['id'], 'nama' => $x['nama'], 'kategori' => $x['kategori'], 'harga' => (float)$x['harga']], array_values($stokTersedia));

$systemPrompt = "Kamu adalah asisten kasir koperasi kampus. Sarankan barang HANYA dari daftar yang diberikan (jangan pernah menyebut barang di luar daftar ini). " .
    "Total harga barang yang disarankan TIDAK BOLEH melebihi anggaran pembeli. " .
    "Balas HANYA dengan JSON array, tanpa teks lain, format: [{\"id\": <id barang>, \"jumlah\": <angka>}]. " .
    "Daftar barang tersedia (format JSON): " . json_encode($daftarUntukAI, JSON_UNESCAPED_UNICODE);

$userPrompt = "Kebutuhan: \"$kebutuhan\". Anggaran: Rp" . number_format($anggaran, 0, ',', '.') . ".";

$ai = null; $gagalAI = false; $pesanGagal = '';

try {
    $ch = curl_init($konfig['endpoint']);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $konfig['api_key']],
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode([
            'model' => $konfig['model'],
            'messages' => [
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user', 'content' => $userPrompt],
            ],
            'temperature' => 0.2,
        ]),
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($curlErr || $httpCode !== 200) {
        $gagalAI = true;
        $pesanGagal = "AI sedang tidak bisa dipakai (HTTP $httpCode). Silakan cari barang manual.";
    } else {
        $data = json_decode($response, true);
        $teksAI = $data['choices'][0]['message']['content'] ?? '';
        $teksAI = preg_replace('/^```json|```$/m', '', trim($teksAI));
        $ai = json_decode(trim($teksAI), true);
        if (!is_array($ai)) { $gagalAI = true; $pesanGagal = 'AI mengembalikan format yang tidak bisa dibaca. Silakan cari barang manual.'; }
    }
} catch (Throwable $e) {
    $gagalAI = true;
    $pesanGagal = 'AI sedang tidak bisa dipakai. Silakan cari barang manual.';
}

if ($gagalAI) {
    kirim_json(200, ['saran' => [], 'total_harga' => 0, 'sisa' => $anggaran, 'sumber_ai' => false, 'catatan' => $pesanGagal]);
}

$saran = []; $total = 0;
foreach ($ai as $item) {
    $id = (int)($item['id'] ?? 0);
    $jumlah = (int)($item['jumlah'] ?? 0);
    if ($jumlah <= 0 || !isset($stokTersedia[$id])) continue;
    $barang = $stokTersedia[$id];
    $jumlah = min($jumlah, (int)$barang['stok']);
    $hargaItem = $barang['harga'] * $jumlah;
    if ($total + $hargaItem > $anggaran) continue;
    $total += $hargaItem;
    $saran[] = ['barang_id' => $id, 'nama' => $barang['nama'], 'harga' => (float)$barang['harga'], 'jumlah' => $jumlah, 'subtotal' => $hargaItem];
}

kirim_json(200, [
    'saran' => $saran, 'total_harga' => $total, 'sisa' => $anggaran - $total, 'sumber_ai' => true,
    'catatan' => $saran ? 'Saran dari AI, silakan ubah jika perlu sebelum disimpan sebagai transaksi.' : 'AI tidak menemukan kombinasi barang yang cocok dengan anggaran. Silakan cari manual.',
]);
