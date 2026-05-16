# Sistem Perpustakaan Mini — Versi 2
### Latihan BNSP Junior Web Programmer

---

## UNIT KOMPETENSI BNSP YANG DICAKUP

| Unit Kompetensi | File yang Membuktikan |
|---|---|
| Menggunakan Struktur Data | Semua file PHP (array `$_SESSION`, `$_POST`, hasil query mysqli) |
| Mengimplementasikan User Interface | Semua halaman HTML + Bootstrap 5 CDN |
| Melakukan Instalasi Software Tools | XAMPP (Apache + MySQL + PHP), phpMyAdmin |
| Menulis Kode sesuai Guidelines & Best Practices | Semua file (komentar blok, inline, htmlspecialchars, escape string) |
| Mengimplementasikan Pemrograman Terstruktur | Auth_Guard, Role_Guard, validasi input, alur CRUD |
| Menggunakan Library atau Komponen Pre-existing | Bootstrap 5 CDN, Bootstrap Icons CDN |
| Membuat Dokumen Kode Program | Komentar blok di atas setiap file, komentar inline |
| Melakukan Debugging | error_log(), pesan error ramah user, validasi input |

---

## STRUKTUR FOLDER

```
Sistem Perpustakaan Mini/
│
├── config/
│   └── koneksi.php              → Koneksi ke database MySQL
│
├── database/
│   ├── perpustakaan.sql         → Skema database versi 1 (awal)
│   ├── update_v2.sql            → Upgrade dari v1 ke v2 (ALTER + CREATE)
│   └── perpustakaan_v2.sql      → Skema lengkap versi 2 (fresh install)
│
├── books/                       → Modul CRUD buku (admin only)
│   ├── index.php                → Daftar buku + pencarian
│   ├── create.php               → Form tambah buku
│   ├── edit.php                 → Form edit buku
│   └── delete.php               → Proses hapus buku
│
├── loans/                       → Modul peminjaman
│   ├── borrow.php               → Proses pinjam buku (user)
│   ├── my_loans.php             → Daftar peminjaman milik user
│   ├── return.php               → Proses kembalikan buku (user)
│   └── index.php                → Laporan semua peminjaman (admin)
│
├── users/                       → Modul manajemen user (admin only)
│   ├── index.php                → Daftar semua user
│   └── delete.php               → Proses hapus user
│
├── includes/
│   ├── header.php               → Template header (legacy)
│   └── footer.php               → Template footer (legacy)
│
├── login.php                    → Halaman login (semua user)
├── register.php                 → Halaman registrasi user baru
├── logout.php                   → Proses logout
├── dashboard.php                → Router role → redirect ke dashboard sesuai role
├── dashboard_admin.php          → Dashboard admin (statistik sistem)
├── dashboard_user.php           → Dashboard user (ringkasan peminjaman)
└── catalog.php                  → Katalog buku (semua user login)
```

---

## AKUN DEFAULT

| Role | Username | Password |
|------|----------|----------|
| Admin | eca | eca123 |
| User | member | member123 |

---

## ALUR SISTEM

### Alur Login & Role
```
Buka login.php
    ↓ isi username + password → klik Masuk
PHP cek ke tabel users (username + MD5(password))
    ↓ cocok
Simpan session: user_id, username, role
    ↓
dashboard.php (router)
    ├── role = 'admin' → dashboard_admin.php
    └── role = 'user'  → dashboard_user.php
```

### Alur Registrasi
```
Buka register.php → isi form → klik Daftar
    ↓
Validasi: username 3-50 karakter, password min 6, konfirmasi cocok
    ↓ valid
Cek username unik di DB
    ↓ unik
INSERT users (role='user', password=MD5)
    ↓
Redirect ke login.php dengan pesan sukses
```

### Alur Peminjaman Buku
```
User login → catalog.php → klik "Pinjam"
    ↓ POST ke loans/borrow.php
Cek stok > 0
    ↓ ada stok
INSERT peminjaman (status='dipinjam', tanggal_pinjam=hari ini)
UPDATE books SET stok = stok - 1
    ↓
Redirect ke loans/my_loans.php
```

### Alur Pengembalian Buku
```
User buka loans/my_loans.php → klik "Kembalikan"
    ↓ POST ke loans/return.php
Validasi: peminjaman milik user ini? status='dipinjam'?
    ↓ valid
UPDATE peminjaman SET status='dikembalikan', tanggal_kembali=hari ini
UPDATE books SET stok = stok + 1
    ↓
Redirect ke loans/my_loans.php
```

---

## CARA INSTALASI DI XAMPP

### Instalasi Baru (Fresh Install)
1. Jalankan Apache dan MySQL di XAMPP Control Panel
2. Copy folder project ke `C:\xampp\htdocs\Sistem Perpustakaan Mini\`
3. Buka phpMyAdmin: `http://localhost/phpmyadmin`
4. Klik **New** → buat database `perpustakaan`
5. Klik database `perpustakaan` di panel kiri
6. Tab **SQL** → paste isi `database/perpustakaan_v2.sql` → klik **Go**
7. Buka: `http://localhost/Sistem%20Perpustakaan%20Mini/login.php`

### Upgrade dari Versi 1
1. Klik database `perpustakaan` di phpMyAdmin
2. Tab **SQL** → paste isi `database/update_v2.sql` → klik **Go**
3. Selesai — data lama tetap ada

---

## SKEMA DATABASE

### Tabel `users`
| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| id | INT AUTO_INCREMENT PK | ID unik |
| username | VARCHAR(50) UNIQUE | Username login |
| password | VARCHAR(255) | Password MD5 |
| role | ENUM('admin','user') | Role akses |
| nama_lengkap | VARCHAR(100) NULL | Nama lengkap (opsional) |

### Tabel `books`
| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| id | INT AUTO_INCREMENT PK | ID unik |
| kode_buku | VARCHAR(20) UNIQUE | Kode identifikasi buku |
| judul | VARCHAR(150) | Judul buku |
| penulis | VARCHAR(100) | Nama penulis |
| penerbit | VARCHAR(100) | Nama penerbit |
| tahun | YEAR | Tahun terbit |
| stok | INT | Jumlah stok tersedia |

### Tabel `peminjaman`
| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| id | INT AUTO_INCREMENT PK | ID transaksi |
| user_id | INT FK → users.id | User peminjam |
| book_id | INT FK → books.id | Buku yang dipinjam |
| tanggal_pinjam | DATE | Tanggal pinjam |
| tanggal_kembali | DATE NULL | Tanggal kembali (NULL jika belum) |
| status | ENUM('dipinjam','dikembalikan') | Status peminjaman |

---

## MEKANISME KEAMANAN

### Auth_Guard
Setiap halaman yang memerlukan login mengecek:
```php
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect=1");
    exit();
}
```

### Role_Guard
Halaman admin mengecek role:
```php
if ($_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php?error=akses_ditolak");
    exit();
}
```

### Sanitasi Input
```php
$input = trim($_POST['field']);                          // hapus spasi
$safe  = mysqli_real_escape_string($conn, $input);      // untuk query SQL
echo   htmlspecialchars($output);                       // untuk output HTML
```

---

## DEBUGGING UMUM

| Error | Penyebab | Solusi |
|-------|----------|--------|
| "Column 'role' not found" | update_v2.sql belum dijalankan | Jalankan update_v2.sql di phpMyAdmin |
| Login gagal setelah upgrade | Session lama masih tersimpan | Hapus cookie browser / buka incognito |
| "Table peminjaman doesn't exist" | update_v2.sql belum dijalankan | Jalankan update_v2.sql |
| Redirect loop di dashboard | Session role tidak tersimpan | Cek query SELECT di login.php sudah ambil kolom role |
| Stok tidak berkurang saat pinjam | Query UPDATE gagal | Cek error_log di XAMPP |
