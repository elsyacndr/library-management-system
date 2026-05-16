# Requirements Document

## Introduction

Sistem Perpustakaan Mini saat ini sudah memiliki fitur dasar: login admin, dashboard statistik, CRUD buku, pencarian buku, dan logout. Semua dibangun dengan PHP Native, Bootstrap 5 CDN, MySQL, dan mysqli prosedural.

Upgrade ini bertujuan memperluas sistem agar mencakup seluruh unit kompetensi BNSP Junior Web Programmer, sehingga dapat didemonstrasikan dan dijelaskan dengan jelas saat asesmen. Penambahan fitur difokuskan pada: sistem role (admin vs. user biasa), registrasi user baru, manajemen peminjaman buku, katalog buku untuk user, laporan peminjaman untuk admin, dan peningkatan kualitas kode (komentar, validasi, penanganan error).

Semua kode harus beginner-friendly, menggunakan pola yang sudah ada (PHP Native + Bootstrap 5 + mysqli prosedural), dan mudah dijelaskan alurnya saat presentasi BNSP.

## Glossary

- **Sistem**: Aplikasi web Sistem Perpustakaan Mini berbasis PHP Native
- **Admin**: Pengguna dengan role `admin` yang memiliki akses penuh ke semua fitur
- **User**: Pengguna terdaftar dengan role `user` yang hanya dapat melihat katalog buku dan mengelola peminjaman miliknya sendiri
- **Auth_Guard**: Mekanisme pengecekan sesi PHP (`$_SESSION`) yang melindungi halaman dari akses tanpa login
- **Role_Guard**: Mekanisme pengecekan role sesi yang membatasi akses halaman berdasarkan role
- **Validator**: Logika validasi input sisi server menggunakan PHP
- **DB**: Database MySQL `perpustakaan` yang diakses melalui mysqli prosedural
- **Session**: Mekanisme `$_SESSION` PHP untuk menyimpan status login dan data user aktif
- **Peminjaman**: Transaksi peminjaman buku oleh User, dicatat di tabel `peminjaman`
- **Katalog**: Halaman daftar buku yang dapat dilihat oleh User (tanpa akses edit/hapus)
- **Bootstrap_5**: Framework CSS Bootstrap versi 5 yang dimuat via CDN
- **MD5**: Fungsi hash yang digunakan untuk menyimpan password (sesuai kode yang sudah ada)

## Requirements

### Requirement 1

**User Story:** Sebagai pengembang sistem, saya ingin membedakan role admin dan user biasa, agar setiap pengguna hanya dapat mengakses fitur yang sesuai dengan haknya.

#### Acceptance Criteria

1. THE Sistem SHALL menyimpan kolom `role` bertipe `ENUM('admin','user')` dengan nilai default `'user'` pada tabel `users` di DB.
2. WHEN sesi login berhasil, THE Auth_Guard SHALL menyimpan nilai `role` pengguna ke dalam `$_SESSION['role']`.
3. WHILE pengguna memiliki `$_SESSION['role'] === 'admin'`, THE Role_Guard SHALL mengizinkan akses ke halaman CRUD buku, manajemen user, dan semua fitur admin.
4. WHILE pengguna memiliki `$_SESSION['role'] === 'user'`, THE Role_Guard SHALL membatasi akses hanya ke halaman katalog buku dan halaman peminjaman milik user tersebut.
5. IF pengguna dengan role `user` mencoba mengakses halaman admin (seperti `books/create.php`, `books/edit.php`, `books/delete.php`, atau `users/`), THEN THE Role_Guard SHALL mengarahkan pengguna ke halaman `dashboard.php` dengan pesan error "Akses ditolak."
6. THE Sistem SHALL memperbarui data admin default di tabel `users` dengan menambahkan nilai `role = 'admin'` untuk akun `eca`.

### Requirement 2

**User Story:** Sebagai pengunjung, saya ingin mendaftarkan akun baru, agar saya dapat login dan menggunakan fitur peminjaman buku.

#### Acceptance Criteria

1. THE Sistem SHALL menyediakan halaman `register.php` yang dapat diakses tanpa login.
2. WHEN pengunjung mengisi formulir registrasi dengan `username`, `password`, dan `konfirmasi_password` yang valid, THE Sistem SHALL menyimpan data user baru ke tabel `users` dengan `role = 'user'` dan password di-hash menggunakan MD5.
3. WHEN pengunjung mengirim formulir registrasi, THE Validator SHALL memeriksa bahwa `username` tidak kosong dan memiliki panjang antara 3 hingga 50 karakter.
4. WHEN pengunjung mengirim formulir registrasi, THE Validator SHALL memeriksa bahwa `password` tidak kosong dan memiliki panjang minimal 6 karakter.
5. WHEN nilai `password` dan `konfirmasi_password` tidak sama, THE Validator SHALL menampilkan pesan error "Password dan konfirmasi password tidak cocok."
6. WHEN `username` yang dimasukkan sudah terdaftar di DB, THE Validator SHALL menampilkan pesan error "Username sudah digunakan, silakan pilih yang lain."
7. WHEN registrasi berhasil, THE Sistem SHALL mengarahkan pengguna ke halaman `login.php` dengan pesan sukses "Registrasi berhasil! Silakan login."
8. IF terjadi kegagalan query ke DB saat menyimpan data registrasi, THEN THE Sistem SHALL menampilkan pesan error "Terjadi kesalahan sistem. Silakan coba lagi." tanpa menampilkan detail error teknis.
9. THE Sistem SHALL menampilkan tautan "Sudah punya akun? Login di sini" pada halaman `register.php` yang mengarah ke `login.php`.
10. THE Sistem SHALL menampilkan tautan "Belum punya akun? Daftar di sini" pada halaman `login.php` yang mengarah ke `register.php`.

### Requirement 3

**User Story:** Sebagai pengguna yang sudah login, saya ingin melihat dashboard yang sesuai dengan role saya, agar informasi yang ditampilkan relevan dengan hak akses saya.

#### Acceptance Criteria

1. THE Sistem SHALL memiliki dua file dashboard terpisah: `dashboard_admin.php` untuk admin dan `dashboard_user.php` untuk user biasa.
2. WHEN pengguna berhasil login, THE Sistem SHALL mengarahkan pengguna ke dashboard yang sesuai dengan role-nya: `dashboard_admin.php` untuk `$_SESSION['role'] === 'admin'` dan `dashboard_user.php` untuk `$_SESSION['role'] === 'user'`.
3. WHEN pengguna mengakses `dashboard.php` (file lama), THE Sistem SHALL memeriksa `$_SESSION['role']` dan melakukan redirect otomatis ke dashboard yang sesuai.
4. WHILE pengguna memiliki `$_SESSION['role'] === 'admin'`, THE `dashboard_admin.php` SHALL menampilkan statistik: total judul buku, total stok, total user terdaftar, dan total peminjaman aktif.
5. WHILE pengguna memiliki `$_SESSION['role'] === 'user'`, THE `dashboard_user.php` SHALL menampilkan informasi: daftar buku yang sedang dipinjam oleh user tersebut dan jumlah peminjaman aktif miliknya.
6. IF pengguna dengan role `user` mencoba mengakses `dashboard_admin.php` secara langsung, THEN THE Role_Guard SHALL mengarahkan ke `dashboard_user.php` dengan pesan "Akses ditolak."
7. IF pengguna dengan role `admin` mencoba mengakses `dashboard_user.php` secara langsung, THEN THE Role_Guard SHALL mengarahkan ke `dashboard_admin.php`.
8. THE Sistem SHALL menampilkan nama pengguna aktif dan badge role (`Admin` atau `User`) di sidebar pada semua halaman yang memerlukan login.
9. WHILE pengguna memiliki `$_SESSION['role'] === 'admin'`, THE Sistem SHALL menampilkan menu navigasi sidebar yang mencakup: Dashboard, Data Buku, Tambah Buku, Manajemen User, dan Laporan Peminjaman.
10. WHILE pengguna memiliki `$_SESSION['role'] === 'user'`, THE Sistem SHALL menampilkan menu navigasi sidebar yang mencakup: Dashboard, Katalog Buku, dan Peminjaman Saya.

### Requirement 4

**User Story:** Sebagai user biasa, saya ingin melihat daftar buku yang tersedia, agar saya dapat mencari buku yang ingin saya pinjam.

#### Acceptance Criteria

1. THE Sistem SHALL menyediakan halaman `catalog.php` yang hanya dapat diakses oleh pengguna yang sudah login (role `admin` maupun `user`).
2. WHEN halaman katalog dimuat, THE Sistem SHALL menampilkan semua buku dari DB dalam format tabel yang memuat: kode buku, judul, penulis, penerbit, tahun terbit, dan status stok.
3. WHEN stok buku lebih dari 0, THE Sistem SHALL menampilkan badge "Tersedia" berwarna hijau pada kolom status stok.
4. WHEN stok buku sama dengan 0, THE Sistem SHALL menampilkan badge "Habis" berwarna merah pada kolom status stok.
5. WHEN pengguna memasukkan kata kunci pada kolom pencarian di halaman katalog, THE Sistem SHALL memfilter daftar buku berdasarkan kecocokan pada kolom `judul`, `penulis`, atau `kode_buku`.
6. WHILE pengguna memiliki `$_SESSION['role'] === 'user'` dan stok buku lebih dari 0, THE Sistem SHALL menampilkan tombol "Pinjam" pada setiap baris buku di halaman katalog.
7. WHILE pengguna memiliki `$_SESSION['role'] === 'admin'`, THE Sistem SHALL tidak menampilkan tombol "Pinjam" di halaman katalog.

### Requirement 5

**User Story:** Sebagai user biasa, saya ingin meminjam dan mengembalikan buku, agar saya dapat menggunakan koleksi perpustakaan.

#### Acceptance Criteria

1. THE DB SHALL memiliki tabel `peminjaman` dengan kolom: `id` (INT AUTO_INCREMENT PRIMARY KEY), `user_id` (INT), `book_id` (INT), `tanggal_pinjam` (DATE), `tanggal_kembali` (DATE, nullable), `status` (ENUM('dipinjam','dikembalikan') DEFAULT 'dipinjam').
2. WHEN user menekan tombol "Pinjam" pada buku tertentu di halaman katalog, THE Sistem SHALL membuat record baru di tabel `peminjaman` dengan `user_id` dari sesi aktif, `book_id` dari buku yang dipilih, `tanggal_pinjam` diisi tanggal hari ini, dan `status = 'dipinjam'`.
3. WHEN transaksi peminjaman berhasil disimpan, THE Sistem SHALL mengurangi nilai `stok` buku yang bersangkutan di tabel `books` sebesar 1.
4. IF user mencoba meminjam buku yang stoknya sudah 0, THEN THE Sistem SHALL menampilkan pesan error "Stok buku habis, tidak dapat dipinjam." dan tidak membuat record peminjaman.
5. THE Sistem SHALL menyediakan halaman `loans/my_loans.php` yang menampilkan daftar peminjaman milik user yang sedang login, dengan kolom: judul buku, tanggal pinjam, tanggal kembali, dan status.
6. WHEN user menekan tombol "Kembalikan" pada peminjaman dengan status `dipinjam` di halaman `my_loans.php`, THE Sistem SHALL memperbarui `status` menjadi `dikembalikan` dan mengisi `tanggal_kembali` dengan tanggal hari ini.
7. WHEN pengembalian buku berhasil diproses, THE Sistem SHALL menambah nilai `stok` buku yang bersangkutan di tabel `books` sebesar 1.
8. IF user mencoba mengakses atau memodifikasi data peminjaman milik user lain melalui manipulasi parameter URL, THEN THE Role_Guard SHALL menolak akses dan menampilkan pesan error "Akses ditolak."

### Requirement 6

**User Story:** Sebagai admin, saya ingin melihat dan mengelola daftar user terdaftar, agar saya dapat memantau pengguna sistem.

#### Acceptance Criteria

1. THE Sistem SHALL menyediakan halaman `users/index.php` yang hanya dapat diakses oleh pengguna dengan `$_SESSION['role'] === 'admin'`.
2. WHEN halaman manajemen user dimuat, THE Sistem SHALL menampilkan daftar semua user dari tabel `users` dalam format tabel yang memuat: ID, username, role, dan jumlah peminjaman aktif.
3. WHILE pengguna yang ditampilkan memiliki role `admin`, THE Sistem SHALL tidak menampilkan tombol "Hapus" untuk akun tersebut, guna mencegah penghapusan akun admin.
4. WHEN admin menekan tombol "Hapus" pada akun user biasa, THE Sistem SHALL menampilkan konfirmasi JavaScript `confirm()` sebelum menghapus data.
5. WHEN admin mengkonfirmasi penghapusan, THE Sistem SHALL menghapus record user dari tabel `users` dan semua record peminjaman terkait dari tabel `peminjaman`.
6. THE Sistem SHALL menampilkan total jumlah user terdaftar di halaman manajemen user.

### Requirement 7

**User Story:** Sebagai admin, saya ingin melihat laporan semua transaksi peminjaman, agar saya dapat memantau aktivitas peminjaman di perpustakaan.

#### Acceptance Criteria

1. THE Sistem SHALL menyediakan halaman `loans/index.php` yang hanya dapat diakses oleh pengguna dengan `$_SESSION['role'] === 'admin'`.
2. WHEN halaman laporan peminjaman dimuat, THE Sistem SHALL menampilkan semua record dari tabel `peminjaman` dengan JOIN ke tabel `users` dan `books`, menampilkan kolom: username peminjam, judul buku, tanggal pinjam, tanggal kembali, dan status.
3. WHEN admin memilih filter status "Dipinjam" atau "Dikembalikan" pada halaman laporan, THE Sistem SHALL memfilter tampilan tabel sesuai status yang dipilih.
4. THE Sistem SHALL menampilkan jumlah total peminjaman aktif (status `dipinjam`) dan total peminjaman selesai (status `dikembalikan`) di bagian atas halaman laporan.

### Requirement 8

**User Story:** Sebagai developer, saya ingin semua kode memiliki komentar yang jelas dan mengikuti best practices, agar kode mudah dipahami saat asesmen BNSP.

#### Acceptance Criteria

1. THE Sistem SHALL menyertakan komentar blok di bagian atas setiap file PHP baru yang menjelaskan: nama file, fungsi file, dan unit kompetensi BNSP yang dicakup.
2. THE Sistem SHALL menyertakan komentar inline pada setiap blok logika penting (koneksi DB, validasi input, query SQL, pengecekan sesi, dan pengecekan role).
3. THE Validator SHALL memvalidasi semua input dari `$_POST` menggunakan `trim()` dan `htmlspecialchars()` sebelum ditampilkan ke halaman, serta `mysqli_real_escape_string()` sebelum dimasukkan ke query SQL.
4. THE Sistem SHALL menggunakan penamaan variabel dan fungsi dalam Bahasa Indonesia atau campuran Indonesia-Inggris yang konsisten di seluruh file baru.
5. THE Sistem SHALL memisahkan logika PHP (pemrosesan data) dari tampilan HTML dalam setiap file, dengan menempatkan semua logika PHP di bagian atas file sebelum tag `<!DOCTYPE html>`.
6. THE Sistem SHALL menyediakan file `README.md` yang diperbarui dengan deskripsi fitur baru, struktur folder, cara instalasi, dan daftar unit kompetensi BNSP yang dicakup beserta file terkaitnya.

### Requirement 9

**User Story:** Sebagai developer, saya ingin sistem menangani error dengan baik dan memberikan pesan yang informatif, agar proses debugging mudah dilakukan saat asesmen.

#### Acceptance Criteria

1. IF query SQL ke DB gagal dieksekusi, THEN THE Sistem SHALL mencatat pesan error ke log PHP menggunakan `error_log()` dan menampilkan pesan ramah pengguna tanpa detail teknis.
2. IF pengguna mengakses halaman yang memerlukan login tanpa sesi aktif, THEN THE Auth_Guard SHALL mengarahkan pengguna ke `login.php` dengan parameter `?redirect=1` agar dapat ditampilkan pesan "Silakan login terlebih dahulu."
3. WHEN pengguna mengakses URL dengan parameter `id` yang tidak valid (bukan angka atau tidak ditemukan di DB), THE Sistem SHALL menampilkan pesan "Data tidak ditemukan." dan menyediakan tautan kembali ke halaman sebelumnya.
4. THE Sistem SHALL menggunakan `mysqli_real_escape_string()` pada semua input yang dimasukkan ke query SQL untuk mencegah SQL Injection, sebagai demonstrasi best practice keamanan dasar.
5. WHERE fitur pencarian digunakan, THE Sistem SHALL membersihkan input pencarian dengan `trim()` dan `mysqli_real_escape_string()` sebelum digunakan dalam query `LIKE`.

### Requirement 10

**User Story:** Sebagai developer, saya ingin skema database diperbarui untuk mendukung semua fitur baru, agar semua data dapat disimpan dan dikelola dengan benar.

#### Acceptance Criteria

1. THE DB SHALL memiliki kolom `role` ENUM('admin','user') DEFAULT 'user' NOT NULL pada tabel `users`.
2. THE DB SHALL memiliki kolom `nama_lengkap` VARCHAR(100) DEFAULT NULL pada tabel `users` untuk menyimpan nama lengkap opsional pengguna.
3. THE DB SHALL memiliki tabel `peminjaman` dengan struktur lengkap sesuai Requirement 5.1.
4. THE Sistem SHALL menyediakan file SQL pembaruan `database/update_v2.sql` yang berisi perintah `ALTER TABLE` dan `CREATE TABLE` untuk memperbarui skema tanpa menghapus data yang sudah ada.
5. THE Sistem SHALL menyediakan file SQL lengkap `database/perpustakaan_v2.sql` yang berisi skema database lengkap versi terbaru beserta data contoh untuk semua tabel, termasuk minimal 1 akun user biasa contoh (username: `member`, password: `member123`).
