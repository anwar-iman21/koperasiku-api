# Daftar Endpoint API — Koperasi Kampus

Base URL contoh: `http://localhost:8000/api/`
Semua respons JSON. Endpoint yang butuh login memakai header: `Authorization: Bearer <token>`

## 1. POST /login.php
**Request:** `{ "username": "pengurus1", "password": "Pengurus-2026!" }`
**Response 200:** `{ "token": "...", "peran": "pengurus", "username": "pengurus1", "kedaluwarsa_dalam_detik": 7200 }`
**Response 401:** `{ "error": { "code": "LOGIN_GAGAL", "message": "Username atau password salah." } }`

## 2. GET /barang.php
Tidak perlu login. Query opsional: `?q=`, `?kategori=`, `?stok_rendah=1`, `?id=`
**Response 200:** `{ "data": [{ "id":1, "nama":"Pulpen Standard", "kategori":"alat tulis", "harga":"2500.00", "stok":20, "stok_minimum":5, "habis":false }], "total":1 }`

## 3. POST /barang.php *(wajib login)*
**Request:** `{ "nama":"Pensil 2B", "kategori":"alat tulis", "harga":3000, "stok":25, "stok_minimum":5 }`
**Response 201:** data barang baru + header `Location`.
**Response 422:** validasi gagal.

## 4. PUT /barang.php?id=3 *(wajib login)*
**Request:** `{ "harga": 3500 }`
**Response 200:** data barang terbaru. **Response 404:** tidak ditemukan.

## 5. POST /transaksi.php *(wajib login)*
**Request:** `{ "barang_id": 1, "jumlah": 2 }`
**Response 201:** `{ "id":10, "barang_id":1, "jumlah":2, "harga_satuan":"2500.00", "total_harga":5000, "status":"selesai" }`
**Response 422:** `STOK_HABIS` / `STOK_TIDAK_CUKUP`.

## 6. GET /transaksi.php *(wajib login)*
Daftar 100 transaksi terbaru (dipakai halaman web).

## 7. POST /transaksi.php?batalkan=1&id=10 *(wajib login)*
Batalkan transaksi (bukan hapus). Stok dikembalikan.
**Response 200:** `{ "id":10, "status":"dibatalkan" }`. **Response 409:** sudah dibatalkan.
> Sengaja tidak ada endpoint DELETE untuk transaksi — sesuai keputusan requirement (audit trail).

## 8. GET /riwayat.php *(wajib login)*
Menampilkan semua riwayat transaksi. Filter opsional: `?kategori=alat%20tulis` dan/atau `?barang_id=3`.
**Response 200:** `{ "barang": null, "kategori": null, "riwayat": [{ "id":1, "nama_barang":"Pulpen Standard", "kategori":"alat tulis", ... }], "total": N }`
Jika `barang_id` dipakai, objek `barang` berisi detail barang yang dipilih.

## 9. POST /ai_rekomendasi.php *(wajib login)*
**Request:** `{ "kebutuhan": "besok praktikum kimia", "anggaran": 30000 }`
**Response 200 (berhasil):** `{ "saran":[{"barang_id":4,"nama":"Buku Praktikum","harga":15000,"jumlah":1,"subtotal":15000}], "total_harga":15000, "sisa":15000, "sumber_ai":true, "catatan":"..." }`
**Response 200 (AI gagal):** `{ "saran":[], "total_harga":0, "sisa":30000, "sumber_ai":false, "catatan":"AI sedang tidak bisa dipakai..." }`
> Endpoint ini tidak membuat transaksi otomatis — hasil harus dikonfirmasi kasir lalu dikirim lewat `POST /transaksi.php`.
