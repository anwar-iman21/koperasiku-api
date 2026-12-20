# 🏪 KoperasiKu — Sistem Koperasi Kampus

> Aplikasi web dan REST API untuk membantu pengurus serta penjaga koperasi kampus mengelola barang, stok, penjualan, dan riwayat transaksi.

Proyek ini dibuat sebagai studi kasus **Koperasi Kampus** untuk UAP Pemrograman API. Backend menggunakan PHP tanpa framework, database MySQL, dan frontend HTML/CSS/JavaScript yang berkomunikasi dengan API melalui JSON.

> README ini menggunakan emoji sebagai ikon teks. Tidak ada gambar atau banner.

## 📚 Daftar Isi

- [Ringkasan](#-ringkasan)
- [Fitur](#-fitur)
- [Teknologi](#-teknologi)
- [Struktur Proyek](#-struktur-proyek)
- [Persyaratan](#-persyaratan)
- [Menjalankan Proyek](#-menjalankan-proyek)
- [Konfigurasi](#-konfigurasi)
- [Akun Demo](#-akun-demo)
- [Panduan API](#-panduan-api)
- [Contoh Permintaan](#-contoh-permintaan)
- [Skema Data](#-skema-data)
- [Aturan Bisnis](#-aturan-bisnis)
- [Keamanan dan Batasan](#-keamanan-dan-batasan)
- [Dokumentasi Tambahan](#-dokumentasi-tambahan)

## 🧾 Ringkasan

| Informasi | Keterangan |
|---|---|
| Nama aplikasi | KoperasiKu |
| Jenis | Website frontend dan REST API |
| Studi kasus | Koperasi kampus |
| Bahasa backend | PHP |
| Database | MySQL |
| Format komunikasi API | JSON |
| Framework | Tidak menggunakan framework |
| Bahasa dokumentasi | Indonesia |

Sistem ini berfokus pada proses operasional koperasi. Pengurus dan penjaga masuk menggunakan akun, melihat serta mencari barang, mencatat penjualan, membatalkan transaksi bila diperlukan, dan memeriksa riwayat penjualan. Fitur rekomendasi AI dapat membantu memilih barang sesuai kebutuhan dan anggaran pembeli.

## ✨ Fitur

| Area | Kemampuan |
|---|---|
| 🔐 Autentikasi | Login menggunakan username dan password; endpoint tertentu dilindungi token Bearer |
| 📦 Inventaris | Melihat, mencari, menambahkan, dan memperbarui barang |
| 🔎 Pencarian | Menyaring barang berdasarkan nama atau kategori |
| ⚠️ Stok | Melihat barang yang mencapai atau berada di bawah batas minimum masing-masing |
| 🧾 Transaksi | Mencatat penjualan dan mengurangi stok secara otomatis |
| ↩️ Pembatalan | Membatalkan transaksi tanpa menghapus catatan; stok dikembalikan |
| 🕘 Riwayat | Menelusuri transaksi berdasarkan barang dan/atau kategori |
| 🤖 Rekomendasi | Meminta saran barang berdasarkan kebutuhan dan anggaran, jika layanan AI dikonfigurasi |
| 🖥️ Antarmuka web | Mengelola barang dan transaksi melalui halaman web pada `public/index.html` |

## 🧰 Teknologi

| Komponen | Teknologi / ekstensi |
|---|---|
| Backend | PHP dan ekstensi MySQLi |
| Database | MySQL dengan engine InnoDB |
| Frontend | HTML, CSS, dan JavaScript |
| Format data API | JSON |
| Autentikasi API | Token bertanda tangan HMAC |
| Koneksi database | Prepared statement melalui MySQLi |
| Integrasi rekomendasi AI | OmniRoute dan ekstensi PHP cURL |

## 🗂️ Struktur Proyek

| Folder / file | Fungsi |
|---|---|
| `api/` | Handler endpoint login, barang, transaksi, riwayat, dan rekomendasi |
| `config/db.php` | Membuat koneksi MySQL dari environment variable atau nilai default |
| `config/helpers.php` | Helper respons JSON, validasi token, dan autentikasi |
| `config/omniroute.example.php` | Contoh konfigurasi integrasi OmniRoute |
| `public/index.html` | Halaman web KoperasiKu |
| `sql/schema.sql` | Pembuatan database, tabel, indeks, dan data barang awal |
| `sql/seed_user.php` | Membuat atau memperbarui akun demo |
| `docs/daftar-endpoint.md` | Rincian endpoint dan contoh respons |
| `docs/daftar-kebutuhan.md` | Kebutuhan fungsional dan keputusan cakupan |
| `.gitignore` | Mengecualikan konfigurasi lokal dan file yang tidak perlu dilacak |

## ✅ Persyaratan

| Persyaratan | Kegunaan |
|---|---|
| PHP CLI | Menjalankan seed dan server pengembangan |
| PHP MySQLi | Menghubungkan aplikasi ke MySQL |
| PHP cURL | Menghubungi layanan OmniRoute untuk rekomendasi AI |
| MySQL | Menyimpan pengguna, barang, dan transaksi |
| Browser modern | Membuka antarmuka web |

Fitur inti dapat dijalankan tanpa konfigurasi AI; rekomendasi akan memberi catatan bila layanan belum siap. Pastikan PHP yang digunakan menyediakan ekstensi `mysqli` dan `curl` sesuai kebutuhan.

## 🚀 Menjalankan Proyek

Jalankan perintah berikut dari **folder root proyek** (`koperasi-api`). Contoh perintah menggunakan PowerShell pada Windows.

### 1. Siapkan database

Pastikan layanan MySQL sudah berjalan, lalu impor skema:

```powershell
Get-Content .\sql\schema.sql | mysql -u root -p
```

Skrip akan membuat database `koperasi_api`, tabel-tabel yang diperlukan, dan beberapa data barang awal. Jika menggunakan akun/database berbeda, atur variabel koneksi sebelum menjalankan aplikasi.

### 2. Buat akun demo

```powershell
php .\sql\seed_user.php
```

Skrip dapat dijalankan kembali untuk membuat atau memperbarui password akun demo.

### 3. Atur koneksi database

Nilai default koneksi:

| Variabel | Default | Keterangan |
|---|---|---|
| `DB_HOST` | `127.0.0.1` | Host server MySQL |
| `DB_NAME` | `koperasi_api` | Nama database |
| `DB_USER` | `root` | Nama pengguna MySQL |
| `DB_PASS` | kosong | Password MySQL |

Untuk mengubah nilai hanya pada sesi PowerShell saat ini:

```powershell
$env:DB_HOST = "127.0.0.1"
$env:DB_NAME = "koperasi_api"
$env:DB_USER = "root"
$env:DB_PASS = "password-mysql-anda"
```

Jalankan perintah konfigurasi sebelum menjalankan PHP pada jendela terminal yang sama.

### 4. (Opsional) Atur rekomendasi AI

Tetapkan kredensial OmniRoute melalui environment variable. Jangan menaruh API key asli di README, frontend, atau repositori:

```powershell
$env:OMNIROUTE_API_KEY = "api-key-anda"
$env:OMNIROUTE_MODEL = "nama-model-anda"
```

Alternatifnya, salin `config/omniroute.example.php` menjadi `config/omniroute.php`, lalu isi konfigurasi lokal. File `config/omniroute.php` sudah dikecualikan dari Git. Endpoint OmniRoute yang digunakan tercantum di file konfigurasi contoh.

### 5. Jalankan server pengembangan

```powershell
php -S 127.0.0.1:8000
```

Server harus dijalankan dari root proyek agar folder `api/` dan `public/` dapat diakses.

| Tujuan | URL |
|---|---|
| Aplikasi web | <http://127.0.0.1:8000/public/index.html> |
| Endpoint login | <http://127.0.0.1:8000/api/login.php> |
| Daftar barang | <http://127.0.0.1:8000/api/barang.php> |

## ⚙️ Konfigurasi

| Variabel | Wajib | Fungsi |
|---|---:|---|
| `DB_HOST` | Tidak | Host MySQL; default `127.0.0.1` |
| `DB_NAME` | Tidak | Database; default `koperasi_api` |
| `DB_USER` | Tidak | Pengguna MySQL; default `root` |
| `DB_PASS` | Tidak | Password MySQL; default kosong |
| `APP_SECRET` | Disarankan | Rahasia untuk menandatangani token; atur nilai unik sebelum deployment |
| `OMNIROUTE_API_KEY` | Untuk AI | API key OmniRoute |
| `OMNIROUTE_MODEL` | Untuk AI | Nama model OmniRoute |

Nilai default `APP_SECRET` pada kode hanya untuk pengembangan. Tetapkan secret acak yang kuat di environment untuk penggunaan selain lokal.

## 👤 Akun Demo

| Peran | Username | Password |
|---|---|---|
| Pengurus | `pengurus1` | `Pengurus-2026!` |
| Penjaga | `penjaga1` | `Penjaga-2026!` |

Akun tersebut dibuat oleh `sql/seed_user.php` untuk keperluan lokal/demo. Ganti kredensial sebelum aplikasi digunakan bersama atau dipublikasikan.

## 🔌 Panduan API

Base URL lokal: `http://127.0.0.1:8000/api/`. Semua endpoint menerima atau mengembalikan JSON sesuai metodenya. Endpoint yang memerlukan login harus mengirim:

```text
Authorization: Bearer <token>
```

### Daftar endpoint

| Metode | Endpoint | Login | Keterangan |
|---|---|:---:|---|
| `POST` | `/login.php` | Tidak | Memvalidasi akun dan mengembalikan token |
| `GET` | `/barang.php` | Tidak | Melihat barang; mendukung filter nama, kategori, stok rendah, atau ID |
| `POST` | `/barang.php` | Ya | Menambahkan barang |
| `PUT` | `/barang.php?id={id}` | Ya | Memperbarui satu atau lebih field barang |
| `POST` | `/transaksi.php` | Ya | Mencatat transaksi dan mengurangi stok |
| `GET` | `/transaksi.php` | Ya | Melihat maksimal 100 transaksi terbaru |
| `GET` | `/transaksi.php?id={id}` | Ya | Melihat detail satu transaksi |
| `POST` | `/transaksi.php?batalkan=1&id={id}` | Ya | Membatalkan transaksi dan mengembalikan stok |
| `GET` | `/riwayat.php` | Ya | Melihat riwayat; filter opsional berdasarkan barang/kategori |
| `POST` | `/ai_rekomendasi.php` | Ya | Meminta rekomendasi barang berdasarkan kebutuhan dan anggaran |

### Parameter pencarian barang

| Parameter | Contoh | Perilaku |
|---|---|---|
| `q` | `?q=pulpen` | Mencari teks pada nama barang |
| `kategori` | `?kategori=alat%20tulis` | Memilih kategori yang sama persis |
| `stok_rendah` | `?stok_rendah=1` | Mengembalikan barang dengan `stok <= stok_minimum` |
| `id` | `?id=1` | Mengambil satu barang |

### Field utama

| Endpoint | Field | Tipe / aturan |
|---|---|---|
| Login | `username`, `password` | String; keduanya wajib |
| Tambah barang | `nama`, `kategori`, `harga`, `stok` | Nama/kategori teks; harga dan stok tidak negatif |
| Tambah barang | `stok_minimum` | Bilangan bulat tidak negatif; default `5` bila tidak dikirim |
| Transaksi | `barang_id`, `jumlah` | Bilangan positif; jumlah tidak boleh melebihi stok |
| Transaksi | `sumber` | `manual` atau `ai`; default `manual` |
| Rekomendasi | `kebutuhan`, `anggaran` | Teks kebutuhan dan anggaran lebih besar dari nol |
| Riwayat | `barang_id`, `kategori` | Filter opsional; dapat digunakan bersamaan |

### Kode status HTTP umum

| Status | Arti |
|---:|---|
| `200` | Permintaan berhasil |
| `201` | Data berhasil dibuat |
| `204` | Preflight CORS selesai |
| `401` | Login gagal atau token tidak ada/tidak valid |
| `404` | Data yang diminta tidak ditemukan |
| `409` | Konflik, misalnya transaksi sudah dibatalkan |
| `422` | JSON, parameter, atau data tidak lolos validasi |
| `405` | Metode HTTP tidak didukung |
| `500` | Kesalahan internal atau koneksi database |

Format error API:

```json
{
  "error": {
    "code": "KODE_ERROR",
    "message": "Penjelasan singkat."
  }
}
```

## 💻 Contoh Permintaan

Contoh berikut menggunakan `curl.exe` di PowerShell. Simpan token dari respons login untuk dipakai pada endpoint yang memerlukan autentikasi.

### Login

```powershell
curl.exe -X POST "http://127.0.0.1:8000/api/login.php" `
  -H "Content-Type: application/json" `
  -d '{"username":"pengurus1","password":"Pengurus-2026!"}'
```

Respons sukses berisi `token`, `peran`, `username`, dan `kedaluwarsa_dalam_detik`. Masa berlaku token adalah dua jam.

### Melihat barang dan stok rendah

```powershell
curl.exe "http://127.0.0.1:8000/api/barang.php?q=pulpen"
curl.exe "http://127.0.0.1:8000/api/barang.php?stok_rendah=1"
```

Barang dengan stok nol tetap muncul pada daftar dan ditandai dengan field `habis: true`.

### Mencatat penjualan

Ganti `<token>` dengan token hasil login.

```powershell
curl.exe -X POST "http://127.0.0.1:8000/api/transaksi.php" `
  -H "Content-Type: application/json" `
  -H "Authorization: Bearer <token>" `
  -d '{"barang_id":1,"jumlah":2}'
```

### Meminta rekomendasi

```powershell
curl.exe -X POST "http://127.0.0.1:8000/api/ai_rekomendasi.php" `
  -H "Content-Type: application/json" `
  -H "Authorization: Bearer <token>" `
  -d '{"kebutuhan":"alat tulis untuk kuliah","anggaran":30000}'
```

Rekomendasi tidak membuat transaksi secara otomatis. Periksa dan sesuaikan saran, kemudian buat transaksi secara terpisah.

## 🗃️ Skema Data

| Tabel | Kolom penting | Keterangan |
|---|---|---|
| `users` | `id`, `username`, `password_hash`, `peran`, `dibuat_pada` | Akun pengurus dan penjaga |
| `barang` | `id`, `nama`, `kategori`, `harga`, `stok`, `stok_minimum` | Data inventaris koperasi |
| `transaksi` | `id`, `barang_id`, `jumlah`, `harga_satuan`, `total_harga`, `status`, `sumber`, `dibuat_pada` | Catatan transaksi dan pembatalan |

| Enum / status | Nilai yang digunakan |
|---|---|
| `users.peran` | `pengurus`, `penjaga` |
| `transaksi.status` | `selesai`, `dibatalkan` |
| `transaksi.sumber` | `manual`, `ai` |

## 📏 Aturan Bisnis

| Aturan | Dampak |
|---|---|
| Stok barang boleh bernilai nol | Barang tetap dapat dilihat, tetapi tidak dapat dijual saat stok habis |
| Jumlah penjualan harus positif dan tidak melebihi stok | Permintaan transaksi yang tidak valid ditolak |
| Transaksi yang berhasil mengurangi stok | Perubahan stok dan penyimpanan transaksi dilakukan bersama |
| Transaksi dibatalkan, bukan dihapus | Catatan tetap tersedia untuk audit dan stok dikembalikan |
| Stok rendah mengikuti `stok_minimum` tiap barang | Ambang stok tidak menggunakan satu angka seragam |
| Rekomendasi AI hanya mengambil barang dengan stok tersedia | Saran divalidasi kembali oleh server dan totalnya tidak melebihi anggaran |
| Saran AI bukan transaksi | Kasir tetap mengonfirmasi dan mencatat penjualan secara terpisah |

## 🔒 Keamanan dan Batasan

| Area | Implementasi / catatan |
|---|---|
| Password | Disimpan menggunakan `password_hash` dan diverifikasi dengan `password_verify` |
| Token | Ditandatangani dengan HMAC dan kedaluwarsa setelah dua jam |
| Akses endpoint | Endpoint operasional mewajibkan token Bearer |
| Query database | Menggunakan prepared statement untuk input pengguna |
| Kunci OmniRoute | Dibaca di sisi server; jangan pernah menaruhnya di frontend atau mengirimkannya ke repositori |
| Secret aplikasi | Ganti `APP_SECRET` default sebelum deployment |
| CORS | Konfigurasi saat ini mengizinkan origin `*`; batasi origin untuk deployment |
| Hak akses | Pengurus dan penjaga menggunakan hak akses yang sama pada API saat ini |
| Lingkungan | `php -S` adalah server pengembangan PHP, bukan server produksi |
| Fitur di luar cakupan | Simpan pinjam, bagi hasil, pemindaian barcode, dan penghapusan permanen transaksi tidak tersedia |

## 📖 Dokumentasi Tambahan

| Dokumen | Isi |
|---|---|
| [`docs/daftar-endpoint.md`](./docs/daftar-endpoint.md) | Detail request, response, filter, dan error tiap endpoint |
| [`docs/daftar-kebutuhan.md`](./docs/daftar-kebutuhan.md) | Kebutuhan fungsional, aktor, aturan bisnis, dan fitur di luar cakupan |
