-- ============================================
-- DATABASE: Sistem Perpustakaan Mini
-- Untuk latihan BNSP Junior Web Programmer
-- ============================================

CREATE DATABASE IF NOT EXISTS perpustakaan;
USE perpustakaan;

-- ============================================
-- TABEL USERS (untuk login admin)
-- ============================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
);

-- Insert admin default
-- username: eca | password: eca123
INSERT INTO users (username, password) VALUES ('eca', MD5('eca123'));

-- ============================================
-- TABEL BOOKS (data buku)
-- ============================================
CREATE TABLE books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_buku VARCHAR(20) NOT NULL UNIQUE,
    judul VARCHAR(150) NOT NULL,
    penulis VARCHAR(100) NOT NULL,
    penerbit VARCHAR(100) NOT NULL,
    tahun YEAR NOT NULL,
    stok INT NOT NULL DEFAULT 0
);

-- Insert data contoh
INSERT INTO books (kode_buku, judul, penulis, penerbit, tahun, stok) VALUES
('BK001', 'Belajar PHP Dasar', 'Budi Santoso', 'Gramedia', 2021, 5),
('BK002', 'HTML & CSS untuk Pemula', 'Rina Wati', 'Elex Media', 2020, 3),
('BK003', 'Database MySQL Lengkap', 'Ahmad Fauzi', 'Andi Publisher', 2022, 7),
('BK004', 'JavaScript Modern', 'Dewi Lestari', 'Gramedia', 2023, 4),
('BK005', 'Bootstrap 5 Praktis', 'Hendra Gunawan', 'Elex Media', 2022, 6);
