# Implementation Plan: Upgrade Sistem Perpustakaan Mini BNSP

## Overview

Implementasi ini bersifat **additive** — menambahkan file dan kolom baru di atas fondasi yang sudah ada (login, dashboard, CRUD buku) tanpa menulis ulang kode lama. Urutan task dirancang agar setiap langkah dapat langsung diuji dan tidak ada kode yang menggantung tanpa integrasi.

Stack: PHP Native · Bootstrap 5 CDN · MySQL · mysqli prosedural

---

## Tasks

- [x] 1. Perbarui skema database dan file SQL
  - [x] 1.1 Buat file `database/update_v2.sql` dengan perintah ALTER dan CREATE
    - Tambahkan kolom `role ENUM('admin','user') NOT NULL DEFAULT 'user'` ke tabel `users`
    - Tambahkan kolom `nama_lengkap VARCHAR(100) DEFAULT NULL` ke tabel `users`
    - Jalankan `UPDATE users SET role = 'admin' WHERE username = 'eca'`
    - Buat tabel `peminjaman` dengan kolom: `id`, `user_id`, `book_id`, `tanggal_pinjam`, `tanggal_kembali`, `status` beserta FOREIGN KEY ke `users` dan `books`
    - Gunakan `ALTER TABLE IF NOT EXISTS` / `CREATE TABLE IF NOT EXISTS` agar aman dijalankan berulang
    - _Requirements: 1.1, 1.6, 5.1, 10.1, 10.2, 10.3, 10.4_

  - [x] 1.2 Buat file `database/perpustakaan_v2.sql` dengan skema lengkap versi 2
    - Sertakan `DROP TABLE IF EXISTS` + `CREATE TABLE` untuk semua tabel: `users`, `books`, `peminjaman`
    - Sertakan data contoh: akun `eca` (role: admin), akun `member` (password: MD5('member123'), role: user), dan minimal 3 buku contoh
    - _Requirements: 10.5_

  - [ ]* 1.3 Tulis property test untuk struktur tabel `peminjaman`
    - **Property 11: Peminjaman mengurangi stok secara atomik**
    - **Validates: Requirements 5.2, 5.3**

- [ ] 2. Perbarui `login.php` dan buat `register.php`
  - [x] 2.1 Perbarui `login.php` untuk mendukung sistem role
    - Ubah query SELECT agar mengambil kolom `role` dan `nama_lengkap` dari tabel `users`
    - Simpan `$_SESSION['user_id']`, `$_SESSION['username']`, `$_SESSION['role']` saat login berhasil
    - Pertahankan `$_SESSION['admin_login']` dan `$_SESSION['admin_username']` untuk kompatibilitas mundur dengan `books/*`
    - Redirect ke `dashboard.php` setelah login berhasil (bukan langsung ke dashboard_admin)
    - Tambahkan tautan "Belum punya akun? Daftar di sini" yang mengarah ke `register.php`
    - Tambahkan komentar blok di atas file dan komentar inline pada setiap blok logika penting
    - _Requirements: 1.2, 2.10, 3.2, 8.1, 8.2_

  - [ ]* 2.2 Tulis property test untuk penyimpanan role di session
    - **Property 1: Role tersimpan di session sesuai data database**
    - **Validates: Requirements 1.2**

  - [x] 2.3 Buat `register.php` dengan form registrasi dan logika validasi
    - Tampilkan form dengan field: `username`, `password`, `konfirmasi_password`
    - Validasi server-side: username tidak kosong dan panjang 3–50 karakter; password tidak kosong dan minimal 6 karakter; password = konfirmasi_password
    - Cek keunikan username di DB sebelum INSERT
    - Simpan user baru dengan `role = 'user'` dan password di-hash MD5
    - Redirect ke `login.php` dengan pesan sukses jika berhasil
    - Tampilkan pesan error yang sesuai untuk setiap kondisi gagal (tanpa detail teknis)
    - Tambahkan tautan "Sudah punya akun? Login di sini" yang mengarah ke `login.php`
    - Gunakan `trim()`, `htmlspecialchars()`, dan `mysqli_real_escape_string()` pada semua input
    - Tambahkan komentar blok dan komentar inline
    - _Requirements: 2.1, 2.2, 2.3, 2.4, 2.5, 2.6, 2.7, 2.8, 2.9, 8.1, 8.2, 8.3, 9.1_

  - [ ]* 2.4 Tulis property test untuk validasi input registrasi
    - **Property 3: Validasi input registrasi menolak semua input tidak valid**
    - **Validates: Requirements 2.3, 2.4, 2.5**

  - [ ]* 2.5 Tulis property test untuk penyimpanan data registrasi valid
    - **Property 4: Registrasi valid menyimpan data dengan benar**
    - **Validates: Requirements 2.2**

- [ ] 3. Checkpoint — Pastikan login dan registrasi berfungsi
  - Pastikan semua tes pada Task 2 lulus, coba login dengan akun `eca` dan `member`, coba registrasi akun baru. Tanyakan kepada user jika ada pertanyaan.

- [ ] 4. Buat sistem routing dashboard dan dashboard terpisah per role
  - [ ] 4.1 Perbarui `dashboard.php` menjadi router role
    - Tambahkan Auth_Guard: cek `$_SESSION['user_id']`, redirect ke `login.php?redirect=1` jika tidak ada
    - Cek `$_SESSION['role']` dan redirect ke `dashboard_admin.php` atau `dashboard_user.php`
    - Pertahankan kompatibilitas mundur: jika `$_SESSION['admin_login']` ada tapi `$_SESSION['role']` belum ada, set role ke 'admin'
    - Tambahkan komentar blok dan komentar inline
    - _Requirements: 3.3, 9.2_

  - [ ]* 4.2 Tulis property test untuk redirect dashboard sesuai role
    - **Property 5: Redirect login mengarah ke dashboard yang sesuai role**
    - **Validates: Requirements 3.2, 3.3**

  - [ ] 4.3 Buat `dashboard_admin.php` dengan statistik sistem
    - Tambahkan Auth_Guard dan Role_Guard (role harus 'admin')
    - Tampilkan 4 stat card: total judul buku, total stok, total user terdaftar, total peminjaman aktif
    - Tampilkan tabel 5 buku terbaru (seperti dashboard lama)
    - Sidebar admin: Dashboard, Data Buku, Tambah Buku, Manajemen User, Laporan Peminjaman
    - Tampilkan nama user aktif dan badge role 'Admin' di sidebar footer
    - Tambahkan komentar blok dan komentar inline
    - _Requirements: 3.1, 3.4, 3.6, 3.8, 3.9, 8.1, 8.2_

  - [ ]* 4.4 Tulis property test untuk akurasi statistik dashboard admin
    - **Property 6: Statistik dashboard admin akurat terhadap state database**
    - **Validates: Requirements 3.4**

  - [ ] 4.5 Buat `dashboard_user.php` dengan ringkasan peminjaman user
    - Tambahkan Auth_Guard dan Role_Guard (role harus 'user')
    - Tampilkan daftar buku yang sedang dipinjam oleh user yang login (JOIN peminjaman + books)
    - Tampilkan jumlah peminjaman aktif milik user tersebut
    - Sidebar user: Dashboard, Katalog Buku, Peminjaman Saya
    - Tampilkan nama user aktif dan badge role 'User' di sidebar footer
    - Tambahkan komentar blok dan komentar inline
    - _Requirements: 3.1, 3.5, 3.7, 3.8, 3.10, 8.1, 8.2_

  - [ ]* 4.6 Tulis property test untuk isolasi data peminjaman di dashboard user
    - **Property 7: Dashboard user hanya menampilkan peminjaman miliknya sendiri**
    - **Validates: Requirements 3.5, 5.5**

- [ ] 5. Perbarui `books/*` dengan Role_Guard dan tambahkan sidebar admin baru
  - [ ] 5.1 Perbarui `books/index.php`, `books/create.php`, `books/edit.php`, `books/delete.php` dengan Role_Guard
    - Tambahkan Role_Guard di setiap file: cek `$_SESSION['role'] === 'admin'`, redirect ke `dashboard.php?error=akses_ditolak` jika bukan admin
    - Perbarui sidebar di setiap file agar menampilkan menu admin lengkap (Dashboard, Data Buku, Tambah Buku, Manajemen User, Laporan Peminjaman)
    - Perbarui sidebar footer untuk menampilkan badge role 'Admin'
    - Ganti referensi `$_SESSION['admin_username']` dengan `$_SESSION['username']` (dengan fallback ke `admin_username` untuk kompatibilitas)
    - _Requirements: 1.3, 1.5, 3.8, 3.9_

  - [ ]* 5.2 Tulis property test untuk Role_Guard pada halaman admin
    - **Property 2: Role_Guard mengizinkan dan menolak akses secara konsisten**
    - **Validates: Requirements 1.3, 1.4, 1.5**

- [ ] 6. Buat `catalog.php` — halaman katalog buku untuk semua user login
  - [ ] 6.1 Buat `catalog.php` dengan daftar buku dan fitur pencarian
    - Tambahkan Auth_Guard (semua role yang sudah login boleh akses)
    - Tampilkan semua buku dalam tabel: kode buku, judul, penulis, penerbit, tahun terbit, status stok
    - Tampilkan badge "Tersedia" (hijau) jika stok > 0, badge "Habis" (merah) jika stok = 0
    - Implementasikan pencarian berdasarkan `judul`, `penulis`, atau `kode_buku` menggunakan query LIKE
    - Tampilkan tombol "Pinjam" hanya jika `$_SESSION['role'] === 'user'` DAN stok > 0
    - Jangan tampilkan tombol "Pinjam" untuk role 'admin'
    - Tombol "Pinjam" mengarah ke `loans/borrow.php` dengan parameter `book_id`
    - Gunakan `trim()` dan `mysqli_real_escape_string()` pada input pencarian
    - Tambahkan komentar blok dan komentar inline
    - _Requirements: 4.1, 4.2, 4.3, 4.4, 4.5, 4.6, 4.7, 8.1, 8.2, 8.3, 9.5_

  - [ ]* 6.2 Tulis property test untuk akurasi badge stok di katalog
    - **Property 8: Badge stok katalog selalu akurat**
    - **Validates: Requirements 4.3, 4.4**

  - [ ]* 6.3 Tulis property test untuk hasil pencarian katalog
    - **Property 9: Pencarian katalog hanya mengembalikan hasil yang relevan**
    - **Validates: Requirements 4.5**

  - [ ]* 6.4 Tulis property test untuk kondisi tampil tombol "Pinjam"
    - **Property 10: Tombol "Pinjam" muncul sesuai kondisi role dan stok**
    - **Validates: Requirements 4.6, 4.7**

- [ ] 7. Buat modul peminjaman (`loans/`)
  - [ ] 7.1 Buat `loans/borrow.php` — handler proses peminjaman buku
    - Tambahkan Auth_Guard dan Role_Guard (hanya role 'user')
    - Terima `book_id` via POST dari form di `catalog.php`
    - Validasi `book_id`: harus angka dan ada di DB
    - Cek stok buku: jika stok = 0, redirect ke `catalog.php` dengan pesan error "Stok buku habis, tidak dapat dipinjam."
    - INSERT record baru ke tabel `peminjaman` dengan `user_id` dari session, `book_id`, `tanggal_pinjam = CURDATE()`, `status = 'dipinjam'`
    - UPDATE `stok` buku berkurang 1 setelah INSERT berhasil
    - Catat error ke `error_log()` jika query gagal, tampilkan pesan ramah ke user
    - Redirect ke `loans/my_loans.php?success=pinjam` jika berhasil
    - Tambahkan komentar blok dan komentar inline
    - _Requirements: 5.2, 5.3, 5.4, 8.1, 8.2, 9.1, 9.3_

  - [ ]* 7.2 Tulis property test untuk atomisitas transaksi peminjaman
    - **Property 11: Peminjaman mengurangi stok secara atomik**
    - **Validates: Requirements 5.2, 5.3**

  - [ ] 7.3 Buat `loans/my_loans.php` — halaman daftar peminjaman milik user
    - Tambahkan Auth_Guard dan Role_Guard (hanya role 'user')
    - Query peminjaman dengan JOIN ke tabel `books`, filter `WHERE p.user_id = $_SESSION['user_id']`
    - Tampilkan tabel: judul buku, tanggal pinjam, tanggal kembali, status
    - Tampilkan tombol "Kembalikan" hanya untuk peminjaman dengan status 'dipinjam'
    - Tombol "Kembalikan" mengirim POST ke `loans/return.php` dengan `loan_id`
    - Sidebar user: Dashboard, Katalog Buku, Peminjaman Saya (aktif)
    - Tambahkan komentar blok dan komentar inline
    - _Requirements: 5.5, 5.6, 8.1, 8.2_

  - [ ] 7.4 Buat `loans/return.php` — handler proses pengembalian buku
    - Tambahkan Auth_Guard dan Role_Guard (hanya role 'user')
    - Terima `loan_id` via POST
    - Validasi: ambil record peminjaman dari DB, pastikan `user_id = $_SESSION['user_id']` (cegah manipulasi URL)
    - Pastikan status peminjaman adalah 'dipinjam' sebelum diproses
    - UPDATE `peminjaman` SET `status = 'dikembalikan'`, `tanggal_kembali = CURDATE()` WHERE `id = loan_id AND user_id = session_user_id`
    - UPDATE `stok` buku bertambah 1 setelah UPDATE berhasil
    - Catat error ke `error_log()` jika query gagal
    - Redirect ke `loans/my_loans.php?success=kembali` jika berhasil
    - Tambahkan komentar blok dan komentar inline
    - _Requirements: 5.6, 5.7, 5.8, 8.1, 8.2, 9.1_

  - [ ]* 7.5 Tulis property test untuk atomisitas transaksi pengembalian
    - **Property 12: Pengembalian menambah stok dan memperbarui status secara atomik**
    - **Validates: Requirements 5.6, 5.7**

  - [ ]* 7.6 Tulis property test untuk isolasi data peminjaman antar user
    - **Property 13: Isolasi data peminjaman antar user**
    - **Validates: Requirements 5.8**

- [ ] 8. Checkpoint — Pastikan alur peminjaman dan pengembalian berfungsi end-to-end
  - Login sebagai `member`, buka katalog, pinjam buku, cek `my_loans.php`, kembalikan buku, verifikasi stok berubah. Tanyakan kepada user jika ada pertanyaan.

- [ ] 9. Buat modul manajemen user (`users/`)
  - [ ] 9.1 Buat `users/index.php` — halaman daftar semua user untuk admin
    - Tambahkan Auth_Guard dan Role_Guard (hanya role 'admin')
    - Query semua user dari tabel `users` dengan subquery/JOIN untuk menghitung jumlah peminjaman aktif per user
    - Tampilkan tabel: ID, username, role, jumlah peminjaman aktif
    - Tampilkan total jumlah user terdaftar di atas tabel
    - Tampilkan tombol "Hapus" hanya untuk user dengan role 'user' (sembunyikan untuk role 'admin')
    - Tombol "Hapus" menggunakan `onclick="return confirm('...')"` sebelum mengarah ke `users/delete.php`
    - Sidebar admin lengkap dengan menu Manajemen User aktif
    - Tambahkan komentar blok dan komentar inline
    - _Requirements: 6.1, 6.2, 6.3, 6.4, 6.6, 8.1, 8.2_

  - [ ]* 9.2 Tulis property test untuk kondisi tampil tombol "Hapus" user
    - **Property 14: Tombol "Hapus" tidak muncul untuk akun admin**
    - **Validates: Requirements 6.3**

  - [ ] 9.3 Buat `users/delete.php` — handler hapus user dan peminjaman terkait
    - Tambahkan Auth_Guard dan Role_Guard (hanya role 'admin')
    - Terima `id` via GET, validasi bahwa `id` adalah angka dan ada di DB
    - Cek role user yang akan dihapus: tolak jika role = 'admin' (cegah hapus akun admin)
    - Hapus semua record `peminjaman` dengan `user_id = id` yang dihapus
    - Hapus record user dari tabel `users`
    - Catat error ke `error_log()` jika query gagal
    - Redirect ke `users/index.php?success=hapus` jika berhasil
    - Tambahkan komentar blok dan komentar inline
    - _Requirements: 6.5, 8.1, 8.2, 9.1, 9.3_

  - [ ]* 9.4 Tulis property test untuk cascade delete peminjaman saat user dihapus
    - **Property 15: Penghapusan user menghapus semua peminjaman terkait**
    - **Validates: Requirements 6.5**

- [ ] 10. Buat `loans/index.php` — halaman laporan peminjaman untuk admin
  - [ ] 10.1 Buat `loans/index.php` dengan laporan semua transaksi peminjaman
    - Tambahkan Auth_Guard dan Role_Guard (hanya role 'admin')
    - Query semua record `peminjaman` dengan JOIN ke `users` (username) dan `books` (judul)
    - Tampilkan tabel: username peminjam, judul buku, tanggal pinjam, tanggal kembali, status
    - Tampilkan ringkasan di atas tabel: total peminjaman aktif (status 'dipinjam') dan total selesai (status 'dikembalikan')
    - Implementasikan filter status via GET parameter: tampilkan semua jika tidak ada filter, filter 'dipinjam' atau 'dikembalikan' jika dipilih
    - Tambahkan dropdown/tombol filter status di atas tabel
    - Sidebar admin lengkap dengan menu Laporan Peminjaman aktif
    - Tambahkan komentar blok dan komentar inline
    - _Requirements: 7.1, 7.2, 7.3, 7.4, 8.1, 8.2_

  - [ ]* 10.2 Tulis property test untuk akurasi filter laporan peminjaman
    - **Property 16: Filter laporan peminjaman hanya menampilkan status yang sesuai**
    - **Validates: Requirements 7.3**

- [ ] 11. Implementasikan Auth_Guard dan sanitasi input secara konsisten di semua file baru
  - [ ] 11.1 Verifikasi dan perkuat Auth_Guard di semua file yang dilindungi
    - Pastikan semua file PHP yang memerlukan login menggunakan `$_SESSION['user_id']` (bukan hanya `$_SESSION['admin_login']`)
    - Pastikan redirect ke `login.php?redirect=1` pada semua halaman terproteksi tanpa session
    - Tambahkan penanganan pesan "Silakan login terlebih dahulu." di `login.php` jika ada parameter `?redirect=1`
    - _Requirements: 9.2_

  - [ ]* 11.2 Tulis property test untuk Auth_Guard pada semua halaman terproteksi
    - **Property 18: Auth_Guard selalu redirect halaman terproteksi ke login**
    - **Validates: Requirements 9.2**

  - [ ] 11.3 Verifikasi sanitasi input dan output di semua file baru
    - Pastikan semua input `$_POST` dan `$_GET` diproses dengan `trim()` sebelum digunakan
    - Pastikan semua output ke HTML menggunakan `htmlspecialchars()`
    - Pastikan semua input yang masuk ke query SQL menggunakan `mysqli_real_escape_string()`
    - Pastikan input pencarian di `catalog.php` dan `loans/index.php` sudah disanitasi
    - _Requirements: 8.3, 9.4, 9.5_

  - [ ]* 11.4 Tulis property test untuk sanitasi input dan pencegahan XSS
    - **Property 17: Sanitasi input mencegah output berbahaya**
    - **Validates: Requirements 8.3, 9.4, 9.5**

- [ ] 12. Perbarui `README.md` dengan dokumentasi fitur baru
  - [ ] 12.1 Perbarui `README.md` dengan informasi lengkap versi 2
    - Tambahkan deskripsi semua fitur baru: sistem role, registrasi, dashboard terpisah, katalog, peminjaman, manajemen user, laporan
    - Perbarui struktur folder agar mencerminkan semua file baru
    - Tambahkan panduan instalasi: cara menjalankan `update_v2.sql` atau `perpustakaan_v2.sql`
    - Tambahkan daftar unit kompetensi BNSP yang dicakup beserta file PHP terkait
    - Tambahkan akun contoh untuk testing (admin: `eca`, user: `member`/`member123`)
    - _Requirements: 8.6_

- [ ] 13. Checkpoint akhir — Verifikasi semua fitur dan kode
  - Pastikan semua tes lulus. Verifikasi: login admin → dashboard_admin, login user → dashboard_user, registrasi user baru, katalog + pinjam + kembalikan, manajemen user (hapus), laporan peminjaman + filter. Tanyakan kepada user jika ada pertanyaan.

---

## Notes

- Task bertanda `*` adalah opsional (property-based tests) dan dapat dilewati untuk MVP yang lebih cepat
- Setiap task mereferensikan requirement spesifik untuk keterlacakan
- Semua file PHP baru harus mengikuti pola yang sudah ada: logika PHP di atas, HTML di bawah
- Gunakan library **eris** (atau **php-quickcheck**) dengan PHPUnit untuk property-based tests
- Setiap property test harus berjalan minimal 100 iterasi dengan input yang di-generate secara acak
- Kompatibilitas mundur dengan `books/*` dijaga melalui `$_SESSION['admin_login']` dan `$_SESSION['admin_username']`
- Semua file baru harus memiliki komentar blok di bagian atas (nama file, fungsi, unit kompetensi BNSP)

## Task Dependency Graph

```json
{
  "waves": [
    { "id": 0, "tasks": ["1.1", "1.2"] },
    { "id": 1, "tasks": ["1.3", "2.1", "2.3"] },
    { "id": 2, "tasks": ["2.2", "2.4", "2.5", "4.1"] },
    { "id": 3, "tasks": ["4.2", "4.3", "4.5", "5.1"] },
    { "id": 4, "tasks": ["4.4", "4.6", "5.2", "6.1"] },
    { "id": 5, "tasks": ["6.2", "6.3", "6.4", "7.1", "7.3", "9.1", "10.1"] },
    { "id": 6, "tasks": ["7.2", "7.4", "9.2", "9.3", "10.2"] },
    { "id": 7, "tasks": ["7.5", "7.6", "9.4", "11.1"] },
    { "id": 8, "tasks": ["11.2", "11.3"] },
    { "id": 9, "tasks": ["11.4", "12.1"] }
  ]
}
```
