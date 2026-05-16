# Design Document

## Fitur: Upgrade Sistem Perpustakaan Mini BNSP

**Feature Name:** `perpustakaan-bnsp-upgrade`
**Stack:** PHP Native · Bootstrap 5 CDN · MySQL · mysqli prosedural
**Tujuan:** Memperluas sistem perpustakaan yang sudah ada agar mencakup seluruh unit kompetensi BNSP Junior Web Programmer — sistem role, registrasi, dashboard terpisah, katalog buku, peminjaman, manajemen user, dan laporan.

---

## Overview

Sistem Perpustakaan Mini saat ini sudah memiliki fondasi yang solid: login admin, dashboard statistik, CRUD buku, dan pencarian. Upgrade ini menambahkan lapisan role-based access control (RBAC) sederhana di atas fondasi tersebut, tanpa mengubah arsitektur yang sudah ada.

Pendekatan yang diambil adalah **additive** — menambahkan file dan kolom baru, bukan menulis ulang yang lama. Ini meminimalkan risiko regresi dan memudahkan penjelasan saat asesmen BNSP karena setiap file baru memiliki tanggung jawab yang jelas.

**Alur utama setelah upgrade:**

```
Pengunjung → register.php → login.php
                                ↓
                         Cek $_SESSION['role']
                         ↙              ↘
              dashboard_admin.php    dashboard_user.php
              (CRUD buku, user,      (katalog, peminjaman
               laporan)               milik sendiri)
```

---

## Architecture

### Pola Arsitektur

Sistem menggunakan pola **Page Controller** — setiap halaman PHP menangani request-nya sendiri. Ini konsisten dengan kode yang sudah ada dan mudah dipahami oleh pemula.

```
┌─────────────────────────────────────────────────────────┐
│                    Browser (Client)                      │
└──────────────────────────┬──────────────────────────────┘
                           │ HTTP Request
┌──────────────────────────▼──────────────────────────────┐
│                  PHP Pages (Controllers)                  │
│                                                          │
│  Auth Layer:    login.php · register.php · logout.php    │
│  Router:        dashboard.php (redirect berdasarkan role)│
│  Admin Pages:   dashboard_admin.php · books/* ·          │
│                 users/* · loans/index.php                │
│  User Pages:    dashboard_user.php · catalog.php ·       │
│                 loans/my_loans.php                       │
└──────────────────────────┬──────────────────────────────┘
                           │ mysqli prosedural
┌──────────────────────────▼──────────────────────────────┐
│              MySQL Database: perpustakaan                 │
│                                                          │
│  Tabel: users · books · peminjaman                       │
└─────────────────────────────────────────────────────────┘
```

### Mekanisme Keamanan

Dua mekanisme guard diterapkan secara konsisten di setiap halaman yang dilindungi:

**Auth_Guard** — Cek apakah user sudah login:
```php
// Ditempatkan di bagian paling atas setiap halaman yang dilindungi
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php?redirect=1");
    exit();
}
```

**Role_Guard** — Cek apakah role user sesuai:
```php
// Untuk halaman admin saja
if ($_SESSION['role'] !== 'admin') {
    header("Location: ../dashboard.php?error=akses_ditolak");
    exit();
}
```

### Perubahan pada login.php

Login yang sudah ada perlu diperbarui untuk:
1. Mengambil kolom `role` dan `nama_lengkap` dari query
2. Menyimpan `$_SESSION['role']`, `$_SESSION['user_id']`, `$_SESSION['username']`
3. Redirect ke `dashboard.php` (yang kemudian meneruskan ke dashboard yang sesuai)
4. Mempertahankan `$_SESSION['admin_login']` untuk kompatibilitas mundur dengan `books/*` yang sudah ada

---

## Components and Interfaces

### Struktur Folder Setelah Upgrade

```
Sistem Perpustakaan Mini/
├── config/
│   └── koneksi.php              (tidak berubah)
├── includes/
│   ├── header.php               (tidak berubah)
│   └── footer.php               (tidak berubah)
├── books/                       (tidak berubah, tetap admin-only)
│   ├── index.php
│   ├── create.php
│   ├── edit.php
│   └── delete.php
├── users/                       (BARU — manajemen user untuk admin)
│   ├── index.php
│   └── delete.php
├── loans/                       (BARU — peminjaman)
│   ├── index.php                (laporan admin)
│   ├── my_loans.php             (daftar pinjaman user)
│   └── return.php               (proses pengembalian)
├── database/
│   ├── perpustakaan.sql         (tidak berubah)
│   ├── update_v2.sql            (BARU — ALTER + CREATE)
│   └── perpustakaan_v2.sql      (BARU — skema lengkap v2)
├── login.php                    (DIPERBARUI — tambah role ke session)
├── logout.php                   (tidak berubah)
├── register.php                 (BARU)
├── dashboard.php                (DIPERBARUI — jadi router role)
├── dashboard_admin.php          (BARU)
├── dashboard_user.php           (BARU)
├── catalog.php                  (BARU)
└── README.md                    (DIPERBARUI)
```

### Deskripsi Komponen Baru

| File | Role Akses | Fungsi |
|------|-----------|--------|
| `register.php` | Publik | Form registrasi user baru |
| `dashboard.php` | Login | Router: redirect ke dashboard sesuai role |
| `dashboard_admin.php` | Admin | Statistik sistem (buku, user, peminjaman) |
| `dashboard_user.php` | User | Ringkasan peminjaman aktif milik user |
| `catalog.php` | Login | Daftar buku + tombol pinjam (untuk user) |
| `loans/my_loans.php` | User | Daftar peminjaman milik user + tombol kembalikan |
| `loans/return.php` | User | Proses pengembalian buku (POST handler) |
| `loans/index.php` | Admin | Laporan semua peminjaman + filter status |
| `users/index.php` | Admin | Daftar semua user terdaftar |
| `users/delete.php` | Admin | Proses hapus user + peminjaman terkait |

### Interface Sidebar

Sidebar akan menampilkan menu yang berbeda berdasarkan role. Logika ini ditempatkan langsung di setiap file dashboard (bukan di includes terpisah, agar tetap beginner-friendly):

**Sidebar Admin:**
- Dashboard
- Data Buku
- Tambah Buku
- Manajemen User
- Laporan Peminjaman

**Sidebar User:**
- Dashboard
- Katalog Buku
- Peminjaman Saya

---

## Data Models

### Perubahan Tabel `users`

```sql
-- Tambah dua kolom baru ke tabel yang sudah ada
ALTER TABLE users
    ADD COLUMN role ENUM('admin', 'user') NOT NULL DEFAULT 'user' AFTER password,
    ADD COLUMN nama_lengkap VARCHAR(100) DEFAULT NULL AFTER role;

-- Update akun admin yang sudah ada
UPDATE users SET role = 'admin' WHERE username = 'eca';
```

**Struktur tabel `users` setelah upgrade:**

| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| `id` | INT AUTO_INCREMENT PK | ID unik user |
| `username` | VARCHAR(50) UNIQUE NOT NULL | Username untuk login |
| `password` | VARCHAR(255) NOT NULL | Password di-hash MD5 |
| `role` | ENUM('admin','user') DEFAULT 'user' | Role akses user |
| `nama_lengkap` | VARCHAR(100) DEFAULT NULL | Nama lengkap (opsional) |

### Tabel Baru: `peminjaman`

```sql
CREATE TABLE peminjaman (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL,
    book_id         INT NOT NULL,
    tanggal_pinjam  DATE NOT NULL,
    tanggal_kembali DATE DEFAULT NULL,
    status          ENUM('dipinjam', 'dikembalikan') NOT NULL DEFAULT 'dipinjam',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
```

**Struktur tabel `peminjaman`:**

| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| `id` | INT AUTO_INCREMENT PK | ID unik transaksi |
| `user_id` | INT FK → users.id | User yang meminjam |
| `book_id` | INT FK → books.id | Buku yang dipinjam |
| `tanggal_pinjam` | DATE NOT NULL | Tanggal peminjaman |
| `tanggal_kembali` | DATE NULL | Tanggal pengembalian (NULL jika belum dikembalikan) |
| `status` | ENUM('dipinjam','dikembalikan') | Status peminjaman |

### Relasi Antar Tabel

```
users (id) ──< peminjaman (user_id)
books (id) ──< peminjaman (book_id)
```

### Variabel Session Setelah Login

```php
$_SESSION['user_id']       // INT  — ID user di tabel users
$_SESSION['username']      // STRING — username
$_SESSION['role']          // STRING — 'admin' atau 'user'
$_SESSION['admin_login']   // BOOL — true (kompatibilitas mundur untuk books/*)
$_SESSION['admin_username'] // STRING — alias username (kompatibilitas mundur)
```

### Alur Data: Proses Peminjaman

```
User klik "Pinjam" di catalog.php
    ↓
POST ke loans/borrow.php
    ↓
Validasi: stok > 0? user sudah login?
    ↓ (valid)
BEGIN (logika atomik):
  INSERT INTO peminjaman (user_id, book_id, tanggal_pinjam, status)
  VALUES (session_user_id, book_id, CURDATE(), 'dipinjam')
  
  UPDATE books SET stok = stok - 1 WHERE id = book_id
END
    ↓
Redirect ke loans/my_loans.php?success=pinjam
```

### Alur Data: Proses Pengembalian

```
User klik "Kembalikan" di my_loans.php
    ↓
POST ke loans/return.php
    ↓
Validasi: peminjaman milik user ini? status = 'dipinjam'?
    ↓ (valid)
UPDATE peminjaman SET status='dikembalikan', tanggal_kembali=CURDATE()
WHERE id = loan_id AND user_id = session_user_id

UPDATE books SET stok = stok + 1 WHERE id = book_id
    ↓
Redirect ke loans/my_loans.php?success=kembali
```

---

## Correctness Properties

*A property is a characteristic or behavior that should hold true across all valid executions of a system — essentially, a formal statement about what the system should do. Properties serve as the bridge between human-readable specifications and machine-verifiable correctness guarantees.*

### Property 1: Role tersimpan di session sesuai data database

*For any* user yang terdaftar di tabel `users` dengan role apapun ('admin' atau 'user'), ketika proses login berhasil dieksekusi, nilai `$_SESSION['role']` yang tersimpan harus identik dengan nilai kolom `role` user tersebut di database.

**Validates: Requirements 1.2**

---

### Property 2: Role_Guard mengizinkan dan menolak akses secara konsisten

*For any* halaman yang dilindungi Role_Guard dan *for any* user yang sedang login, jika role user adalah 'admin' maka akses ke halaman admin harus diizinkan, dan jika role user adalah 'user' maka akses ke halaman admin harus ditolak dengan redirect ke dashboard.

**Validates: Requirements 1.3, 1.4, 1.5**

---

### Property 3: Validasi input registrasi menolak semua input tidak valid

*For any* kombinasi input registrasi di mana setidaknya satu kondisi berikut terpenuhi — username kosong, panjang username < 3 atau > 50 karakter, password kosong, panjang password < 6 karakter, atau password ≠ konfirmasi_password — maka sistem harus menolak registrasi dan tidak menyimpan data apapun ke database.

**Validates: Requirements 2.3, 2.4, 2.5**

---

### Property 4: Registrasi valid menyimpan data dengan benar

*For any* input registrasi yang valid (username unik dengan panjang 3–50 karakter, password minimal 6 karakter, password = konfirmasi_password), setelah registrasi berhasil, record user baru di tabel `users` harus memiliki: username yang sama dengan input, password = MD5(password_input), dan role = 'user'.

**Validates: Requirements 2.2**

---

### Property 5: Redirect login mengarah ke dashboard yang sesuai role

*For any* user yang berhasil login, redirect yang terjadi harus mengarah ke `dashboard_admin.php` jika role = 'admin', atau ke `dashboard_user.php` jika role = 'user'. Tidak ada role yang boleh diarahkan ke dashboard yang salah.

**Validates: Requirements 3.2, 3.3**

---

### Property 6: Statistik dashboard admin akurat terhadap state database

*For any* state database (berbagai jumlah buku, user, dan peminjaman), nilai statistik yang ditampilkan di `dashboard_admin.php` — total judul buku, total stok, total user terdaftar, dan total peminjaman aktif — harus sama persis dengan hasil query COUNT/SUM yang sesuai pada database.

**Validates: Requirements 3.4**

---

### Property 7: Dashboard user hanya menampilkan peminjaman miliknya sendiri

*For any* user yang login ke `dashboard_user.php`, semua peminjaman yang ditampilkan harus memiliki `user_id` yang sama dengan `$_SESSION['user_id']` user tersebut. Tidak ada peminjaman milik user lain yang boleh muncul.

**Validates: Requirements 3.5, 5.5**

---

### Property 8: Badge stok katalog selalu akurat

*For any* buku di tabel `books`, badge status yang ditampilkan di `catalog.php` harus "Tersedia" (hijau) jika dan hanya jika `stok > 0`, dan "Habis" (merah) jika dan hanya jika `stok = 0`.

**Validates: Requirements 4.3, 4.4**

---

### Property 9: Pencarian katalog hanya mengembalikan hasil yang relevan

*For any* kata kunci pencarian yang dimasukkan, semua buku yang ditampilkan di hasil pencarian harus mengandung kata kunci tersebut (case-insensitive) di setidaknya satu dari kolom: `judul`, `penulis`, atau `kode_buku`. Tidak ada buku yang tidak relevan yang boleh muncul.

**Validates: Requirements 4.5**

---

### Property 10: Tombol "Pinjam" muncul sesuai kondisi role dan stok

*For any* buku di katalog dan *for any* user yang login, tombol "Pinjam" harus ditampilkan jika dan hanya jika role user = 'user' DAN stok buku > 0. Untuk role 'admin' atau stok = 0, tombol tidak boleh ditampilkan.

**Validates: Requirements 4.6, 4.7**

---

### Property 11: Peminjaman mengurangi stok secara atomik

*For any* transaksi peminjaman yang berhasil (buku dengan stok > 0, user valid), nilai `stok` buku di tabel `books` setelah transaksi harus berkurang tepat 1 dari nilai sebelumnya, dan record baru di tabel `peminjaman` harus ada dengan data yang benar (user_id, book_id, tanggal_pinjam = hari ini, status = 'dipinjam').

**Validates: Requirements 5.2, 5.3**

---

### Property 12: Pengembalian menambah stok dan memperbarui status secara atomik

*For any* transaksi pengembalian yang berhasil (peminjaman dengan status 'dipinjam' milik user yang sedang login), nilai `stok` buku harus bertambah tepat 1, dan record peminjaman harus diperbarui dengan status = 'dikembalikan' dan tanggal_kembali = hari ini.

**Validates: Requirements 5.6, 5.7**

---

### Property 13: Isolasi data peminjaman antar user

*For any* user yang mencoba mengakses atau memodifikasi record peminjaman dengan `id` tertentu, operasi harus ditolak jika `user_id` pada record tersebut tidak sama dengan `$_SESSION['user_id']` user yang sedang login.

**Validates: Requirements 5.8**

---

### Property 14: Tombol "Hapus" tidak muncul untuk akun admin

*For any* daftar user yang ditampilkan di `users/index.php`, tombol "Hapus" tidak boleh ditampilkan untuk user manapun yang memiliki role = 'admin'. Tombol hanya boleh muncul untuk user dengan role = 'user'.

**Validates: Requirements 6.3**

---

### Property 15: Penghapusan user menghapus semua peminjaman terkait

*For any* user biasa (role = 'user') yang dihapus oleh admin, semua record di tabel `peminjaman` yang memiliki `user_id` sama dengan ID user yang dihapus harus ikut terhapus dari database.

**Validates: Requirements 6.5**

---

### Property 16: Filter laporan peminjaman hanya menampilkan status yang sesuai

*For any* filter status yang dipilih admin di `loans/index.php` ('dipinjam' atau 'dikembalikan'), semua record peminjaman yang ditampilkan harus memiliki nilai kolom `status` yang identik dengan filter yang dipilih. Tidak ada record dengan status berbeda yang boleh muncul.

**Validates: Requirements 7.3**

---

### Property 17: Sanitasi input mencegah output berbahaya

*For any* input yang mengandung karakter berbahaya (karakter SQL injection seperti `'`, `"`, `--`, atau karakter XSS seperti `<script>`), output yang ditampilkan ke halaman HTML harus sudah melalui `htmlspecialchars()` sehingga karakter tersebut dirender sebagai teks biasa, bukan sebagai kode yang dapat dieksekusi.

**Validates: Requirements 8.3, 9.4, 9.5**

---

### Property 18: Auth_Guard selalu redirect halaman terproteksi ke login

*For any* halaman yang dilindungi Auth_Guard, akses tanpa `$_SESSION['user_id']` yang valid harus selalu menghasilkan redirect ke `login.php?redirect=1`. Tidak ada halaman terproteksi yang boleh dapat diakses tanpa session aktif.

**Validates: Requirements 9.2**

---

## Error Handling

### Strategi Penanganan Error

Semua error ditangani dengan prinsip: **catat secara teknis, tampilkan secara ramah**.

```php
// Pola standar untuk semua query kritis
$result = mysqli_query($conn, $sql);
if (!$result) {
    // Catat detail teknis ke log PHP (tidak tampil ke user)
    error_log("Query gagal di " . __FILE__ . " baris " . __LINE__ . ": " . mysqli_error($conn));
    // Tampilkan pesan ramah ke user
    $error = "Terjadi kesalahan sistem. Silakan coba lagi.";
}
```

### Tabel Error Handling per Skenario

| Skenario | Penanganan | Pesan ke User |
|----------|-----------|---------------|
| Query DB gagal | `error_log()` + set `$error` | "Terjadi kesalahan sistem. Silakan coba lagi." |
| Akses tanpa login | Redirect ke `login.php?redirect=1` | "Silakan login terlebih dahulu." |
| Akses halaman admin oleh user | Redirect ke `dashboard.php?error=akses_ditolak` | "Akses ditolak." |
| Parameter `id` tidak valid/tidak ada | Set `$error` + tampilkan link kembali | "Data tidak ditemukan." |
| Stok buku habis saat pinjam | Set `$error`, tidak buat record | "Stok buku habis, tidak dapat dipinjam." |
| Username sudah terdaftar | Set `$error` | "Username sudah digunakan, silakan pilih yang lain." |
| Password tidak cocok | Set `$error` | "Password dan konfirmasi password tidak cocok." |
| Akses peminjaman user lain | Redirect + set `$error` | "Akses ditolak." |

### Validasi Input

Semua input dari `$_POST` dan `$_GET` diproses dengan urutan:
1. `trim()` — hapus spasi di awal/akhir
2. Validasi logika (panjang, format, keunikan)
3. `mysqli_real_escape_string($conn, $input)` — sebelum masuk query SQL
4. `htmlspecialchars($output)` — sebelum ditampilkan ke HTML

---

## Testing Strategy

### Pendekatan Pengujian

Sistem ini menggunakan **dua lapisan pengujian yang saling melengkapi**:

1. **Unit/Example Tests** — Menguji skenario spesifik dan kondisi batas
2. **Property-Based Tests** — Menguji properti universal yang harus berlaku untuk semua input

### Library Property-Based Testing

Untuk PHP Native, gunakan **[PHPUnit](https://phpunit.de/)** sebagai test runner dengan **[eris](https://github.com/giorgiosironi/eris)** sebagai library property-based testing.

Alternatif yang lebih ringan: **[QuickCheck for PHP](https://github.com/steos/php-quickcheck)**.

Setiap property test dikonfigurasi untuk berjalan minimal **100 iterasi** dengan input yang di-generate secara acak.

### Tag Format untuk Property Tests

```php
/**
 * @group perpustakaan-bnsp-upgrade
 * @group property-test
 * Feature: perpustakaan-bnsp-upgrade, Property 1: Role tersimpan di session sesuai data database
 */
```

### Rencana Test per Komponen

#### Auth & Role (Properties 1, 2, 18)

```
Unit Tests:
- Login dengan username/password valid → session terisi benar
- Login dengan username/password salah → error ditampilkan
- Akses halaman admin tanpa login → redirect ke login.php?redirect=1
- Akses halaman admin dengan role 'user' → redirect ke dashboard

Property Tests:
- Property 1: Generate 100 user dengan role acak, verifikasi session['role'] = DB role
- Property 2: Generate 100 kombinasi (halaman, role), verifikasi akses sesuai aturan
- Property 18: Generate 100 halaman terproteksi, verifikasi semua redirect tanpa session
```

#### Registrasi (Properties 3, 4)

```
Unit Tests:
- Registrasi dengan semua field valid → user tersimpan, redirect ke login
- Registrasi dengan username kosong → error ditampilkan
- Registrasi dengan password < 6 karakter → error ditampilkan
- Registrasi dengan password ≠ konfirmasi → error ditampilkan
- Registrasi dengan username yang sudah ada → error ditampilkan

Property Tests:
- Property 3: Generate 100 input tidak valid (berbagai kombinasi), verifikasi semua ditolak
- Property 4: Generate 100 input valid, verifikasi data tersimpan dengan benar
```

#### Dashboard & Statistik (Properties 5, 6, 7)

```
Unit Tests:
- dashboard.php dengan role 'admin' → redirect ke dashboard_admin.php
- dashboard.php dengan role 'user' → redirect ke dashboard_user.php
- dashboard_admin.php dengan role 'user' → redirect ke dashboard_user.php

Property Tests:
- Property 5: Generate 100 user dengan role acak, verifikasi redirect yang benar
- Property 6: Generate 100 state DB berbeda, verifikasi statistik akurat
- Property 7: Generate 100 user dengan peminjaman acak, verifikasi isolasi data
```

#### Katalog Buku (Properties 8, 9, 10)

```
Unit Tests:
- Katalog dengan buku stok > 0 → badge "Tersedia" hijau
- Katalog dengan buku stok = 0 → badge "Habis" merah
- Pencarian dengan kata kunci ada → hasil relevan ditampilkan
- Pencarian dengan kata kunci tidak ada → pesan kosong ditampilkan
- Katalog dengan role 'user', stok > 0 → tombol "Pinjam" muncul
- Katalog dengan role 'admin' → tombol "Pinjam" tidak muncul

Property Tests:
- Property 8: Generate 100 buku dengan stok acak, verifikasi badge selalu akurat
- Property 9: Generate 100 kata kunci dan koleksi buku, verifikasi hasil selalu relevan
- Property 10: Generate 100 kombinasi (role, stok), verifikasi tombol muncul sesuai kondisi
```

#### Peminjaman (Properties 11, 12, 13)

```
Unit Tests:
- Pinjam buku stok > 0 → record dibuat, stok berkurang 1
- Pinjam buku stok = 0 → error, tidak ada record baru
- Kembalikan buku → status diperbarui, stok bertambah 1
- Akses peminjaman user lain via URL manipulation → ditolak

Property Tests:
- Property 11: Generate 100 transaksi pinjam valid, verifikasi stok berkurang tepat 1
- Property 12: Generate 100 transaksi kembali valid, verifikasi stok bertambah tepat 1
- Property 13: Generate 100 pasangan (user, loan_id milik user lain), verifikasi semua ditolak
```

#### Manajemen User (Properties 14, 15)

```
Unit Tests:
- Daftar user dengan akun admin → tombol "Hapus" tidak muncul untuk admin
- Hapus user biasa → user dan peminjaman terkait terhapus
- Akses users/index.php dengan role 'user' → redirect

Property Tests:
- Property 14: Generate 100 daftar user dengan role acak, verifikasi tombol hapus tidak muncul untuk admin
- Property 15: Generate 100 user dengan peminjaman acak, verifikasi cascade delete benar
```

#### Laporan & Sanitasi (Properties 16, 17)

```
Unit Tests:
- Filter "Dipinjam" → hanya record dipinjam ditampilkan
- Filter "Dikembalikan" → hanya record dikembalikan ditampilkan
- Input dengan karakter XSS → dirender sebagai teks biasa

Property Tests:
- Property 16: Generate 100 kombinasi (data peminjaman, filter), verifikasi hasil selalu sesuai filter
- Property 17: Generate 100 input dengan karakter berbahaya, verifikasi output selalu aman
```

### Pengujian Manual (Smoke Tests)

Beberapa hal yang perlu diverifikasi secara manual sebelum asesmen:

- [ ] Kolom `role` dan `nama_lengkap` ada di tabel `users`
- [ ] Tabel `peminjaman` ada dengan semua kolom yang diperlukan
- [ ] Akun `eca` memiliki role = 'admin'
- [ ] File `database/update_v2.sql` dan `database/perpustakaan_v2.sql` ada
- [ ] Akun contoh `member` (password: `member123`) dapat login
- [ ] Semua file PHP baru memiliki komentar blok di bagian atas
- [ ] README.md sudah diperbarui dengan fitur baru

### Catatan Implementasi untuk Asesmen BNSP

Karena tujuan utama adalah demonstrasi saat asesmen, prioritas pengujian adalah:

1. **Fungsional end-to-end** — Semua alur utama berjalan tanpa error
2. **Keamanan dasar** — SQL injection prevention, XSS prevention, role-based access
3. **Kode yang dapat dijelaskan** — Setiap baris kode memiliki komentar yang jelas
4. **Konsistensi pola** — Semua file baru mengikuti pola yang sama dengan file yang sudah ada
