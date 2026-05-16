-- ============================================
-- FILE    : database/update_v2.sql
-- FUNGSI  : Memperbarui skema database perpustakaan
--           tanpa menghapus data yang sudah ada.
--           Jalankan file ini SETELAH perpustakaan.sql.
-- BNSP    : Unit Kompetensi — Membuat Basis Data (J.620100.007.02)
-- ============================================

USE perpustakaan;

-- ============================================
-- BAGIAN 1: ALTER TABLE users
-- Menambahkan kolom role dan nama_lengkap
-- ============================================

-- Tambah kolom role jika belum ada
-- ENUM('admin','user') dengan default 'user' sesuai Requirement 1.1 & 10.1
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS role ENUM('admin','user') NOT NULL DEFAULT 'user' AFTER password;

-- Tambah kolom nama_lengkap jika belum ada
-- VARCHAR(100) nullable untuk nama lengkap opsional sesuai Requirement 10.2
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS nama_lengkap VARCHAR(100) DEFAULT NULL AFTER role;

-- ============================================
-- BAGIAN 2: UPDATE data admin default
-- Set role = 'admin' untuk akun 'eca' sesuai Requirement 1.6
-- ============================================

UPDATE users SET role = 'admin' WHERE username = 'eca';

-- ============================================
-- BAGIAN 3: CREATE TABLE peminjaman
-- Tabel transaksi peminjaman buku sesuai Requirement 5.1 & 10.3
-- ============================================

CREATE TABLE IF NOT EXISTS peminjaman (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL,
    book_id         INT NOT NULL,
    tanggal_pinjam  DATE NOT NULL,
    tanggal_kembali DATE DEFAULT NULL,
    status          ENUM('dipinjam','dikembalikan') NOT NULL DEFAULT 'dipinjam',
    -- Foreign key ke tabel users (CASCADE: hapus user → hapus peminjaman terkait)
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    -- Foreign key ke tabel books (CASCADE: hapus buku → hapus peminjaman terkait)
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ============================================
-- Selesai. Verifikasi dengan:
--   DESCRIBE users;
--   DESCRIBE peminjaman;
--   SELECT id, username, role FROM users;
-- ============================================
