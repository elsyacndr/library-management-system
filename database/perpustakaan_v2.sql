-- ============================================
-- DATABASE: Sistem Perpustakaan Mini v2
-- Skema lengkap versi 2 (fresh install)
-- Untuk latihan BNSP Junior Web Programmer
-- ============================================
-- Catatan: File ini berisi skema LENGKAP untuk
-- instalasi baru. Jika ingin upgrade dari v1,
-- gunakan file update_v2.sql sebagai gantinya.
-- ============================================

-- Buat dan gunakan database
CREATE DATABASE IF NOT EXISTS perpustakaan;
USE perpustakaan;

-- ============================================
-- TABEL USERS
-- Menyimpan data akun pengguna (admin & user)
-- ============================================
DROP TABLE IF EXISTS peminjaman;
DROP TABLE IF EXISTS books;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    username     VARCHAR(50)  NOT NULL UNIQUE,
    password     VARCHAR(255) NOT NULL,
    role         ENUM('admin','user') NOT NULL DEFAULT 'user',
    nama_lengkap VARCHAR(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Data contoh: akun admin dan user biasa
-- Admin: eca / eca123
INSERT INTO users (username, password, role, nama_lengkap) VALUES
('eca',    MD5('eca123'),    'admin', 'Eca Administrator'),
('member', MD5('member123'), 'user',  'Member Perpustakaan');

-- ============================================
-- TABEL BOOKS
-- Menyimpan data koleksi buku perpustakaan
-- ============================================
CREATE TABLE books (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    kode_buku VARCHAR(20)  NOT NULL UNIQUE,
    judul     VARCHAR(150) NOT NULL,
    penulis   VARCHAR(100) NOT NULL,
    penerbit  VARCHAR(100) NOT NULL,
    tahun     YEAR         NOT NULL,
    stok      INT          NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Data contoh: minimal 3 buku
INSERT INTO books (kode_buku, judul, penulis, penerbit, tahun, stok) VALUES
('BK001', 'Belajar PHP Dasar',         'Budi Santoso',   'Gramedia',       2021, 5),
('BK002', 'HTML & CSS untuk Pemula',   'Rina Wati',      'Elex Media',     2020, 3),
('BK003', 'Database MySQL Lengkap',    'Ahmad Fauzi',    'Andi Publisher', 2022, 7),
('BK004', 'JavaScript Modern',         'Dewi Lestari',   'Gramedia',       2023, 4),
('BK005', 'Bootstrap 5 Praktis',       'Hendra Gunawan', 'Elex Media',     2022, 6);

-- ============================================
-- TABEL PEMINJAMAN
-- Mencatat transaksi peminjaman buku oleh user
-- ============================================
CREATE TABLE peminjaman (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT  NOT NULL,
    book_id         INT  NOT NULL,
    tanggal_pinjam  DATE NOT NULL,
    tanggal_kembali DATE DEFAULT NULL,
    status          ENUM('dipinjam','dikembalikan') NOT NULL DEFAULT 'dipinjam',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Data contoh: 1 peminjaman aktif oleh akun member
INSERT INTO peminjaman (user_id, book_id, tanggal_pinjam, tanggal_kembali, status) VALUES
(2, 1, CURDATE(), NULL, 'dipinjam');
