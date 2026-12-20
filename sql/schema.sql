-- Skema database Koperasi Kampus
-- Jalankan: mysql -u root -p < schema.sql

CREATE DATABASE IF NOT EXISTS koperasi_api CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE koperasi_api;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  peran ENUM('pengurus','penjaga') NOT NULL DEFAULT 'penjaga',
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS barang (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  kategori VARCHAR(50) NOT NULL,
  harga DECIMAL(12,2) NOT NULL CHECK (harga >= 0),
  stok INT NOT NULL DEFAULT 0 CHECK (stok >= 0),
  stok_minimum INT NOT NULL DEFAULT 5 CHECK (stok_minimum >= 0),
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diperbarui_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_nama (nama),
  INDEX idx_kategori (kategori)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS transaksi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  barang_id INT NOT NULL,
  jumlah INT NOT NULL CHECK (jumlah > 0),
  harga_satuan DECIMAL(12,2) NOT NULL,
  total_harga DECIMAL(12,2) NOT NULL,
  status ENUM('selesai','dibatalkan') NOT NULL DEFAULT 'selesai',
  dibuat_oleh INT NULL,
  sumber ENUM('manual','ai') NOT NULL DEFAULT 'manual',
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  dibatalkan_pada DATETIME NULL,
  FOREIGN KEY (barang_id) REFERENCES barang(id),
  FOREIGN KEY (dibuat_oleh) REFERENCES users(id),
  INDEX idx_barang (barang_id)
) ENGINE=InnoDB;

INSERT INTO barang (nama, kategori, harga, stok, stok_minimum) VALUES
  ('Pulpen Standard', 'alat tulis', 2500, 20, 5),
  ('Kertas Folio', 'alat tulis', 50000, 50, 10),
  ('Indomie Goreng', 'makanan', 3500, 30, 10),
  ('Buku Praktikum', 'perlengkapan praktikum', 15000, 15, 3);
