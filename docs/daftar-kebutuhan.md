# Daftar Kebutuhan — Sistem Koperasi Kampus (Studi Kasus 3)

Disusun dari hasil mendengarkan rekaman percakapan antara developer dan pengurus/penjaga koperasi.
Hanya memuat **keputusan akhir** dari percakapan (beberapa usulan awal ditolak/diubah di akhir diskusi — dicatat di bagian "Di luar cakupan").

## 1. Aktor
- **Pengurus** dan **penjaga (kasir)** — wajib login (username + password). Hak akses disamakan untuk keduanya.
- **Pembeli (mahasiswa)** — tidak login, tidak akses sistem langsung (hanya dilayani kasir).

## 2. Kebutuhan Fungsional

| # | Kebutuhan | Sumber keputusan |
|---|---|---|
| F1 | Kelola data barang: nama, kategori, harga, stok, **batas minimum stok per barang** | poin 7, 22-23 |
| F2 | Cari barang berdasarkan **nama** dan **kategori** | poin 9 |
| F3 | Barang dengan stok 0 **tetap tampil** dengan tanda "habis", **tidak bisa dijual** | poin 12-15 |
| F4 | Jumlah beli **tidak boleh melebihi stok** tersedia | poin 15 |
| F5 | Transaksi penjualan: pilih barang + jumlah → stok otomatis berkurang | poin 10-11 |
| F6 | Transaksi **tidak bisa dihapus** — hanya bisa **dibatalkan** (stok dikembalikan, data tetap ada untuk audit) | poin 16-19 |
| F7 | Daftar barang hampir habis, berdasarkan **batas minimum per barang** (bukan angka seragam) | poin 20-23 |
| F8 | Riwayat per barang: kapan terjual, jumlah berapa, transaksi mana yang dibatalkan | poin 33 |
| F9 | Rekomendasi AI (OmniRoute): kasir input kebutuhan + anggaran pembeli → AI sarankan barang **hanya dari stok tersedia** (dilarang mengarang barang), **total harga ≤ anggaran**. Saran masih bisa diedit kasir sebelum disimpan sebagai transaksi | poin 24-29 |
| F10 | Jika AI gagal/lambat: tampilkan pesan error, kasir tetap bisa cari & pilih barang manual | poin 30-31 |
| F11 | Login wajib untuk pengurus & penjaga; API key OmniRoute hanya di server | poin 39-40 + ketentuan soal |

## 3. Di Luar Cakupan (ditolak/ditunda dalam percakapan)
- Simpan pinjam & bagi hasil anggota (poin 34-35)
- Scan barcode kamera (poin 36-38, sebagian barang belum ada barcode)
- Hapus transaksi permanen (diganti dengan pembatalan, poin 17-19)
- Menyembunyikan barang stok habis dari daftar (ditolak, poin 12-14)

## 4. Aturan Bisnis Kunci
- Stok berkurang otomatis saat transaksi **selesai**, dan bertambah lagi saat transaksi **dibatalkan**.
- Validasi: jumlah jual > stok → ditolak (422).
- Validasi: barang stok 0 dijual → ditolak (422).
- `stok_minimum` disimpan per barang, dipakai untuk endpoint stok rendah.
