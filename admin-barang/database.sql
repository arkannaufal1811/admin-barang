-- =========================================================
-- Database: db_admin_barang
-- Aplikasi Admin Manajemen Barang / Penjualan
-- =========================================================

CREATE DATABASE IF NOT EXISTS db_admin_barang
  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;

USE db_admin_barang;

-- ---------------------------------------------------------
-- Tabel admin (pengguna yang bisa login ke panel admin)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS admin (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_lengkap VARCHAR(100) NOT NULL,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,   -- disimpan dengan password_hash() PHP
  level ENUM('super_admin','admin') NOT NULL DEFAULT 'admin',
  foto VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Tabel kategori barang
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS kategori (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_kategori VARCHAR(100) NOT NULL,
  keterangan VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Tabel barang / produk
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS barang (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode_barang VARCHAR(30) NOT NULL UNIQUE,
  nama_barang VARCHAR(150) NOT NULL,
  kategori_id INT DEFAULT NULL,
  deskripsi TEXT,
  harga_beli DECIMAL(14,2) NOT NULL DEFAULT 0,
  harga_jual DECIMAL(14,2) NOT NULL DEFAULT 0,
  stok INT NOT NULL DEFAULT 0,
  satuan VARCHAR(20) DEFAULT 'pcs',
  stok_minimum INT NOT NULL DEFAULT 5,
  gambar VARCHAR(255) DEFAULT NULL,
  status ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  dibuat_oleh INT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (kategori_id) REFERENCES kategori(id) ON DELETE SET NULL,
  FOREIGN KEY (dibuat_oleh) REFERENCES admin(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Tabel transaksi penjualan
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS penjualan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode_transaksi VARCHAR(30) NOT NULL UNIQUE,
  admin_id INT DEFAULT NULL,
  nama_pembeli VARCHAR(100) DEFAULT NULL,
  total_item INT NOT NULL DEFAULT 0,
  total_bayar DECIMAL(14,2) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (admin_id) REFERENCES admin(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Tabel detail per item dalam satu transaksi penjualan
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS detail_penjualan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  penjualan_id INT NOT NULL,
  barang_id INT DEFAULT NULL,
  nama_barang VARCHAR(150) NOT NULL,   -- snapshot nama saat transaksi
  harga_satuan DECIMAL(14,2) NOT NULL,
  qty INT NOT NULL,
  subtotal DECIMAL(14,2) NOT NULL,
  FOREIGN KEY (penjualan_id) REFERENCES penjualan(id) ON DELETE CASCADE,
  FOREIGN KEY (barang_id) REFERENCES barang(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Tabel log aktivitas (opsional, untuk jejak audit admin)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS log_aktivitas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  admin_id INT DEFAULT NULL,
  aktivitas VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (admin_id) REFERENCES admin(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Data awal kategori contoh
-- ---------------------------------------------------------
INSERT INTO kategori (nama_kategori, keterangan) VALUES
('Elektronik', 'Perangkat dan aksesoris elektronik'),
('Alat Tulis Kantor', 'Perlengkapan kantor dan sekolah'),
('Rumah Tangga', 'Peralatan dan kebutuhan rumah tangga');

-- Catatan:
-- Password di bawah sudah dalam bentuk hash bcrypt (kompatibel dengan
-- password_verify() PHP), jadi begitu file ini di-import, akun-akun
-- ini langsung bisa dipakai untuk login di laptop/komputer manapun —
-- tidak perlu jalankan script setup tambahan.
--
-- Daftar akun & password asli (untuk dibagikan ke masing-masing orang):
--   Gilang  / gilang123   (admin)
--   Arkan   / arkan123    (super_admin)
--   Dian    / dian123     (admin)
--   Fifi    / fifi123     (admin)
--   Husein  / husein123   (admin)
--   Salma   / salma123    (admin)
INSERT INTO admin (nama_lengkap, username, password, level) VALUES
('Gilang', 'gilang', '$2b$12$fYrhW5rfbBrObrDG5QTmYOay/S17GVwXEQlpCknGpT2FKuVS36dmC', 'admin'),
('Arkan',  'arkan',  '$2b$12$HB39pjh/gtWZtUX8ujxNou7jBgd3T6j/ks2jkTeAqoQFiEDNX4Sc2', 'super_admin'),
('Dian',   'dian',   '$2b$12$oKn/myyyuwM4DwF.mVVq7eWhuxKDbu4iVdMLZUDO75gBUm8/NwLQi', 'admin'),
('Fifi',   'fifi',   '$2b$12$DYjAEjZtYrSUj2A7.Sdn.Ot/fpuiG/Mod2z7d0LMciNfoY8cc4swe', 'admin'),
('Husein', 'husein', '$2b$12$RvpoFHBIDSU3vaRnY8X/2O.uNJezFoNyoJoMZLv9cPA11E.Z8MmZm', 'admin'),
('Salma',  'salma',  '$2b$12$O4MfqgqMuMe8xvqJL9EWPOsq1jl91m43ajQI40v9kru.KNU1kTJMa', 'admin');
