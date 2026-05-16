-- ============================================
-- FILE    : database/update_v3.sql
-- FUNGSI  : Menambahkan fitur keterlambatan dan foto profil
-- Jalankan SETELAH update_v2.sql
-- ============================================

USE perpustakaan;

-- Tambah kolom batas_kembali (tanggal jatuh tempo) ke tabel peminjaman
-- Default 7 hari dari tanggal pinjam
ALTER TABLE peminjaman
    ADD COLUMN IF NOT EXISTS batas_kembali DATE DEFAULT NULL AFTER tanggal_pinjam;

-- Isi batas_kembali untuk data yang sudah ada (7 hari dari tanggal pinjam)
UPDATE peminjaman SET batas_kembali = DATE_ADD(tanggal_pinjam, INTERVAL 7 DAY)
WHERE batas_kembali IS NULL;

-- Tambah kolom denda (Rp per hari keterlambatan)
ALTER TABLE peminjaman
    ADD COLUMN IF NOT EXISTS denda INT DEFAULT 0 AFTER batas_kembali;

-- Tambah kolom foto_profil ke tabel users
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS foto_profil VARCHAR(255) DEFAULT NULL AFTER nama_lengkap;

-- ============================================
-- Verifikasi:
--   DESCRIBE peminjaman;
--   DESCRIBE users;
-- ============================================
