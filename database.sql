-- Database CV. ISTIQOMAH BETON (MySQL 5.7+ / MariaDB 10.3+)
-- Cara pakai: buat database kosong "istiqomah_beton" di phpMyAdmin, lalu Import file ini.
-- Jika tidak diimport, aplikasi akan membuat tabel dari file ini secara otomatis saat pertama dibuka.

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL,
  nama VARCHAR(100) NULL,
  password VARCHAR(255) NOT NULL,
  role VARCHAR(20) NOT NULL DEFAULT 'staf',
  telepon VARCHAR(30) NULL,
  alamat VARCHAR(300) NULL,
  UNIQUE KEY uk_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bahan (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  satuan VARCHAR(20) NOT NULL DEFAULT 'kg',
  stok DOUBLE NOT NULL DEFAULT 0,
  stok_min DOUBLE NOT NULL DEFAULT 0,
  harga DOUBLE NOT NULL DEFAULT 0,
  satuan_resep VARCHAR(20) NULL,
  faktor DOUBLE NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS produk (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  ukuran VARCHAR(100) NULL,
  stok INT NOT NULL DEFAULT 0,
  stok_min INT NOT NULL DEFAULT 0,
  harga DOUBLE NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS resep (
  produk_id INT UNSIGNED NOT NULL,
  bahan_id INT UNSIGNED NOT NULL,
  qty DOUBLE NOT NULL DEFAULT 0,
  PRIMARY KEY (produk_id, bahan_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS biaya (
  produk_id INT UNSIGNED NOT NULL PRIMARY KEY,
  upah DOUBLE NOT NULL DEFAULT 0,
  listrik DOUBLE NOT NULL DEFAULT 0,
  lain DOUBLE NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pesanan (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  pelanggan VARCHAR(100) NULL,
  produk_id INT UNSIGNED NULL,
  jml INT NOT NULL DEFAULT 0,
  tgl VARCHAR(10) NULL,
  catatan VARCHAR(500) NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'Diproses',
  user_id INT UNSIGNED NULL,
  dibuat VARCHAR(20) NULL,
  telepon VARCHAR(30) NULL,
  kode VARCHAR(10) NULL,
  kabupaten VARCHAR(50) NULL,
  layanan VARCHAR(30) NULL DEFAULT 'Antar saja',
  UNIQUE KEY uk_kode (kode),
  KEY idx_status (status),
  KEY idx_user (user_id),
  KEY idx_telepon (telepon)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reject (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  produk_id INT UNSIGNED NULL,
  jml INT NOT NULL DEFAULT 0,
  alasan VARCHAR(100) NULL,
  tgl VARCHAR(10) NULL,
  catatan VARCHAR(500) NULL,
  biaya DOUBLE NOT NULL DEFAULT 0,
  kurangi TINYINT NOT NULL DEFAULT 1,
  KEY idx_tgl (tgl)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data awal: akun admin (username admin, password admin123, segera ganti di menu Akun)
INSERT INTO users (id, username, nama, password, role) SELECT 1, 'admin', 'Administrator', '$2y$10$FvB1yasyXcItYh2Qx66b4OmDvQvh0NcdukzNwEsjoqGvXjKWpJTqi', 'admin' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM users);

-- Data contoh bahan, produk, dan resep (hanya jika masih kosong). Ganti ukuran dan harga sesuai produk asli.
INSERT INTO bahan (id, nama, satuan, stok, stok_min, harga) SELECT * FROM (SELECT 1 id, 'Semen' n, 'kg' s, 2000 st, 500 sm, 1400 h UNION ALL SELECT 2, 'Pasir', 'kg', 5000, 1500, 200 UNION ALL SELECT 3, 'Kerikil / split', 'kg', 4000, 1500, 250 UNION ALL SELECT 4, 'Besi wiremesh', 'kg', 300, 100, 15000 UNION ALL SELECT 5, 'Besi beton (tulangan)', 'kg', 400, 100, 13000) x WHERE NOT EXISTS (SELECT 1 FROM bahan);

INSERT INTO produk (id, nama, ukuran, stok, stok_min, harga) SELECT * FROM (SELECT 1 id, 'Pagar panel beton' n, '2 m x 0,5 m' u, 120 st, 30 sm, 85000 h UNION ALL SELECT 2, 'Tiang pagar beton', '2,5 m', 60, 20, 150000 UNION ALL SELECT 3, 'Parit beton U-Ditch', '30 x 40 cm, panjang 1 m', 80, 20, 180000) x WHERE NOT EXISTS (SELECT 1 FROM produk);

INSERT INTO resep (produk_id, bahan_id, qty) SELECT * FROM (SELECT 1 p, 1 b, 12 q UNION ALL SELECT 1,2,18 UNION ALL SELECT 1,3,15 UNION ALL SELECT 1,4,1.2 UNION ALL SELECT 2,1,20 UNION ALL SELECT 2,2,25 UNION ALL SELECT 2,3,20 UNION ALL SELECT 2,5,3 UNION ALL SELECT 3,1,30 UNION ALL SELECT 3,2,45 UNION ALL SELECT 3,3,40 UNION ALL SELECT 3,5,4) x WHERE NOT EXISTS (SELECT 1 FROM resep);
