CREATE DATABASE IF NOT EXISTS uas_fision_ara
CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE uas_fision_ara;

CREATE TABLE IF NOT EXISTS admin (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_admin_username (username)
) ENGINE = InnoDB;

CREATE TABLE IF NOT EXISTS kategori (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama VARCHAR(60) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_kategori_nama (nama)
) ENGINE = InnoDB;

CREATE TABLE IF NOT EXISTS item (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kategori_id INT UNSIGNED NOT NULL,
    nama VARCHAR(100) NOT NULL,
    harga INT UNSIGNED NOT NULL,
    stok INT UNSIGNED NOT NULL DEFAULT 0,
    deskripsi TEXT NOT NULL,
    gambar VARCHAR(255) NOT NULL DEFAULT 'assets/Nike.jpeg',
    PRIMARY KEY (id),
    KEY idx_item_kategori_id (kategori_id),
    CONSTRAINT fk_item_kategori
        FOREIGN KEY (kategori_id) REFERENCES kategori (id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE = InnoDB;

-- Password default contoh: admin123 (ganti di produksi)
INSERT IGNORE INTO admin (username, password_hash) VALUES
('admin', 'admin');

INSERT INTO kategori (nama) VALUES
('Casual / Lifestyle'),
('Running'),
('Streetwear'),
('Casual');

INSERT INTO item (kategori_id, nama, harga, stok, deskripsi, gambar) VALUES
((SELECT id FROM kategori WHERE nama = 'Casual / Lifestyle'), 'Nike Air Force 1', 1500000, 8, 'Sepatu ikonis berbahan kulit asli dengan bantalan Air sole yang nyaman.', 'assets/Nike.jpeg'),
((SELECT id FROM kategori WHERE nama = 'Running'), 'Adidas Ultraboost', 2200000, 5, 'Bantalan Boost luar biasa responsif untuk kenyamanan lari maksimal.', 'assets/adidas.jpeg'),
((SELECT id FROM kategori WHERE nama = 'Streetwear'), 'Puma Suede Classic', 950000, 10, 'Gaya klasik vintage berbahan suede premium cocok untuk harian.', 'assets/Vans.jpeg'),
((SELECT id FROM kategori WHERE nama = 'Casual'), 'New Balance 574', 1300000, 6, 'Desain retro yang legendaris dengan dukungan midsole ENCAP.', 'assets/nb.jpeg'),
((SELECT id FROM kategori WHERE nama = 'Streetwear'), 'Vans Old Skool', 850000, 12, 'Siluet skate klasik dengan sidestripe ikonis dan outsole waffle.', 'assets/Vans.jpeg');