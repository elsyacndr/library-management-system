# Panduan Asesmen BNSP — Junior Web Programmer
## Sistem Perpustakaan Mini (PHP Native + Bootstrap + MySQL)

---

## BAGIAN 1 — GAMBARAN PROJECT

### Apa project ini?
Project ini adalah **Sistem Perpustakaan Mini** berbasis web yang dibuat menggunakan:
- **PHP Native** — bahasa pemrograman server-side
- **Bootstrap 5 CDN** — framework CSS untuk tampilan
- **MySQL** — database untuk menyimpan data
- **mysqli procedural** — cara PHP berkomunikasi dengan database

### Fitur utama:
- Login dan registrasi dengan sistem role (admin dan user/member)
- Admin: kelola buku (CRUD), kelola user, laporan peminjaman
- Member: lihat katalog, pinjam buku, kembalikan buku, edit profil
- Fitur keterlambatan dengan denda otomatis Rp 1.000/hari
- Upload foto profil

---

## BAGIAN 2 — STRUKTUR FOLDER

```
Sistem Perpustakaan Mini/
├── login.php           → Halaman login semua user
├── register.php        → Halaman daftar akun baru
├── logout.php          → Proses keluar/hapus session
├── dashboard.php       → Router: arahkan ke admin atau member
│
├── admin/              → Semua halaman khusus admin
│   ├── dashboard.php   → Dashboard admin (statistik)
│   ├── profile.php     → Edit profil admin
│   ├── books/          → CRUD buku
│   │   ├── index.php   → Daftar buku + pencarian
│   │   ├── create.php  → Form tambah buku
│   │   ├── edit.php    → Form edit buku
│   │   └── delete.php  → Proses hapus buku
│   ├── users/          → Manajemen user
│   │   ├── index.php   → Daftar semua user
│   │   └── delete.php  → Hapus user
│   └── loans/
│       └── index.php   → Laporan semua peminjaman
│
├── member/             → Semua halaman khusus member/user
│   ├── dashboard.php   → Dashboard member
│   ├── catalog.php     → Katalog buku + tombol pinjam
│   ├── profile.php     → Edit profil member
│   └── loans/
│       ├── my_loans.php → Daftar peminjaman saya
│       ├── borrow.php   → Proses pinjam buku
│       └── return.php   → Proses kembalikan buku
│
├── config/
│   └── koneksi.php     → Koneksi ke database MySQL
│
├── includes/
│   ├── sidebar_admin.php → Sidebar admin (reusable)
│   └── sidebar_user.php  → Sidebar member (reusable)
│
├── uploads/
│   └── profil/         → Folder penyimpanan foto profil
│
└── database/
    ├── perpustakaan.sql     → Skema awal
    ├── update_v2.sql        → Upgrade: tambah role, tabel peminjaman
    ├── update_v3.sql        → Upgrade: tambah keterlambatan, foto
    └── perpustakaan_v2.sql  → Skema lengkap versi terbaru
```

---

## BAGIAN 3 — ALUR FLOW PROJECT

```
1. User buka browser → login.php
2. Isi username + password → klik Masuk
3. PHP cek ke database (tabel users)
4. Jika cocok → simpan session → redirect ke dashboard.php
5. dashboard.php cek role:
   - role = 'admin' → admin/dashboard.php
   - role = 'user'  → member/dashboard.php
6. Setiap halaman cek session (Auth_Guard)
7. Setiap halaman admin cek role (Role_Guard)
8. User klik Logout → logout.php → hapus session → kembali ke login
```

---

## BAGIAN 4 — PENJELASAN FILE PENTING

| File | Fungsi |
|------|--------|
| `login.php` | Form login + validasi + simpan session |
| `register.php` | Form daftar + validasi + simpan ke DB |
| `logout.php` | Hapus session + redirect ke login |
| `dashboard.php` | Router: cek role lalu redirect |
| `config/koneksi.php` | Buat koneksi ke MySQL |
| `includes/sidebar_admin.php` | Sidebar admin yang dipakai ulang di semua halaman admin |
| `includes/sidebar_user.php` | Sidebar member yang dipakai ulang |
| `admin/books/index.php` | Tampilkan daftar buku + fitur search |
| `admin/books/create.php` | Form tambah buku + validasi + INSERT |
| `admin/books/edit.php` | Form edit buku + validasi + UPDATE |
| `admin/books/delete.php` | Proses DELETE buku |
| `member/catalog.php` | Katalog buku + tombol Pinjam |
| `member/loans/borrow.php` | Proses INSERT peminjaman + kurangi stok |
| `member/loans/return.php` | Proses UPDATE status + tambah stok + hitung denda |

---

## BAGIAN 5 — PENJELASAN KONEKSI DATABASE

**File:** `config/koneksi.php`

```php
$conn = mysqli_connect("localhost", "root", "", "perpustakaan");
```

- `localhost` = server database ada di komputer sendiri
- `root` = username MySQL default XAMPP
- `""` = password kosong (default XAMPP)
- `perpustakaan` = nama database yang digunakan

Setiap file PHP yang butuh database tinggal tulis:
```php
require_once "../config/koneksi.php";
```

---

## BAGIAN 6 — PENJELASAN SESSION

Session adalah cara PHP menyimpan data user yang sedang login.

```php
session_start();                          // wajib di awal file
$_SESSION['user_id']  = $user['id'];      // simpan ID user
$_SESSION['username'] = $user['username']; // simpan username
$_SESSION['role']     = $user['role'];    // simpan role
```

**Auth_Guard** — cek apakah sudah login:
```php
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php?redirect=1");
    exit();
}
```

**Role_Guard** — cek apakah role sesuai:
```php
if ($_SESSION['role'] !== 'admin') {
    header("Location: ../member/dashboard.php");
    exit();
}
```

Saat logout, session dihapus:
```php
session_unset();
session_destroy();
```

---

## BAGIAN 7 — PENJELASAN CRUD BUKU

### CREATE (Tambah)
1. Buka `admin/books/create.php`
2. Isi form → klik Simpan
3. PHP validasi input (tidak boleh kosong, tahun valid, dll)
4. Cek kode buku tidak duplikat
5. `INSERT INTO books (...) VALUES (...)`
6. Redirect ke index dengan pesan sukses

### READ (Tampilkan)
1. Buka `admin/books/index.php`
2. `SELECT * FROM books ORDER BY id DESC`
3. Tampilkan dalam tabel Bootstrap
4. Jika ada keyword search → `WHERE judul LIKE '%keyword%'`

### UPDATE (Edit)
1. Klik tombol Edit → buka `edit.php?id=5`
2. PHP ambil data: `SELECT * FROM books WHERE id=5`
3. Tampilkan form yang sudah terisi
4. User ubah → klik Update
5. `UPDATE books SET ... WHERE id=5`

### DELETE (Hapus)
1. Klik tombol Hapus → konfirmasi JavaScript
2. Buka `delete.php?id=5`
3. `DELETE FROM books WHERE id=5`
4. Redirect ke index

---

## BAGIAN 8 — RELASI TABEL DATABASE

```
users (id) ──< peminjaman (user_id)
books (id) ──< peminjaman (book_id)
```

**Tabel users:**
- id, username, password (MD5), role (admin/user), nama_lengkap, foto_profil

**Tabel books:**
- id, kode_buku, judul, penulis, penerbit, tahun, stok

**Tabel peminjaman:**
- id, user_id (FK), book_id (FK), tanggal_pinjam, batas_kembali, tanggal_kembali, status, denda

Relasi: satu user bisa punya banyak peminjaman, satu buku bisa dipinjam berkali-kali.

---

## BAGIAN 9 — BOOTSTRAP DAN LIBRARY

**Bootstrap 5** dimuat via CDN (tidak perlu install):
```html
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
```

**Bootstrap Icons** untuk ikon:
```html
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
```

Komponen Bootstrap yang digunakan:
- `table table-hover` — tabel data
- `btn btn-primary` — tombol
- `alert alert-success/danger` — pesan notifikasi
- `form-control` — input form
- `badge` — label status
- `navbar` — navigasi (sidebar custom)

---

## BAGIAN 10 — STRUKTUR DATA

Struktur data yang digunakan dalam project:

1. **Array** — hasil query database
```php
$buku = mysqli_fetch_assoc($result); // array asosiatif
echo $buku['judul']; // akses dengan key
```

2. **Array $_SESSION** — menyimpan data login
```php
$_SESSION['role'] = 'admin';
```

3. **Array $_POST** — data dari form
```php
$username = trim($_POST['username']);
```

4. **Array $_GET** — data dari URL
```php
$id = (int)$_GET['id'];
```

5. **Array $_FILES** — upload file
```php
$file = $_FILES['foto'];
```

---

## BAGIAN 11 — KEAMANAN DASAR

1. **Escape SQL** — mencegah SQL Injection:
```php
$safe = mysqli_real_escape_string($conn, $input);
```

2. **Escape HTML** — mencegah XSS:
```php
echo htmlspecialchars($output);
```

3. **Hash Password** — password tidak disimpan plain text:
```php
$hash = md5($password); // disimpan ke database
```

4. **Session Guard** — halaman tidak bisa diakses tanpa login

5. **Role Guard** — halaman admin tidak bisa diakses oleh member

6. **Cast integer** — mencegah manipulasi ID:
```php
$id = (int)$_GET['id'];
```

---

## BAGIAN 12 — BEST PRACTICES YANG DIPAKAI

1. **Pemisahan logika dan tampilan** — PHP di atas, HTML di bawah
2. **Komentar kode** — setiap file ada komentar blok dan inline
3. **Validasi input** — semua input divalidasi sebelum disimpan
4. **Error handling** — error dicatat dengan `error_log()`, pesan ramah ke user
5. **Reusable component** — sidebar dibuat sebagai include terpisah
6. **Konsistensi penamaan** — variabel bahasa Indonesia/campuran yang konsisten
7. **Redirect setelah POST** — setelah simpan/hapus selalu redirect

---

## BAGIAN 13 — SIMULASI TANYA JAWAB ASSESSOR

---

### UNIT: Menggunakan Struktur Data

**Q: Struktur data apa yang kamu gunakan dalam project ini?**

A: Saya menggunakan beberapa struktur data. Yang paling sering adalah array — misalnya saat mengambil data dari database, hasilnya berupa array asosiatif yang bisa diakses dengan nama kolom. Saya juga menggunakan array superglobal PHP seperti `$_SESSION` untuk menyimpan data login, `$_POST` untuk data form, dan `$_GET` untuk parameter URL.

---

**Q: Bagaimana kamu mengakses data dari database?**

A: Saya pakai fungsi `mysqli_fetch_assoc()` yang mengembalikan satu baris data sebagai array. Kalau mau semua baris, saya pakai loop `while`. Contohnya:
```php
while ($buku = mysqli_fetch_assoc($result)) {
    echo $buku['judul'];
}
```

---

### UNIT: Mengimplementasikan User Interface

**Q: Library apa yang kamu pakai untuk tampilan?**

A: Saya menggunakan Bootstrap 5 yang dimuat lewat CDN. Bootstrap membantu saya membuat tampilan yang rapi dan responsif tanpa harus menulis CSS dari nol. Saya pakai komponen seperti tabel, tombol, form, badge, dan alert dari Bootstrap.

---

**Q: Apa itu CDN dan kenapa kamu pakai CDN?**

A: CDN itu singkatan dari Content Delivery Network. Artinya file Bootstrap tidak saya download dan simpan di project, tapi langsung dimuat dari internet. Keuntungannya lebih praktis dan tidak perlu install apapun. Cukup tambahkan link di bagian `<head>` HTML.

---

**Q: Bagaimana cara membuat tampilan responsif?**

A: Bootstrap sudah otomatis responsif. Saya menggunakan sistem grid Bootstrap dengan class seperti `col-md-4` yang artinya di layar medium ke atas kolom mengambil 4 dari 12 bagian. Di layar kecil otomatis jadi full width.

---

### UNIT: Melakukan Instalasi Software Tools

**Q: Software apa yang kamu install untuk menjalankan project ini?**

A: Saya menggunakan XAMPP yang sudah include Apache (web server), MySQL (database), dan PHP. Setelah install XAMPP, saya tinggal jalankan Apache dan MySQL dari Control Panel, lalu taruh folder project di `htdocs`, dan buka di browser lewat `localhost`.

---

**Q: Bagaimana cara import database?**

A: Buka phpMyAdmin di `localhost/phpmyadmin`, buat database baru bernama `perpustakaan`, klik database tersebut, lalu masuk ke tab SQL, paste isi file SQL, dan klik Go. Atau bisa lewat tab Import dan pilih file SQL-nya.

---

### UNIT: Menulis Kode sesuai Guidelines dan Best Practices

**Q: Best practice apa yang kamu terapkan?**

A: Ada beberapa. Pertama, saya selalu validasi input sebelum disimpan ke database. Kedua, saya pakai `htmlspecialchars()` untuk semua output ke HTML agar aman dari XSS. Ketiga, saya pakai `mysqli_real_escape_string()` untuk input yang masuk ke query SQL. Keempat, setiap file ada komentar yang menjelaskan fungsinya. Kelima, logika PHP saya taruh di atas, HTML di bawah agar kode lebih rapi.

---

**Q: Kenapa password disimpan pakai MD5?**

A: MD5 adalah fungsi hash satu arah — artinya password tidak disimpan dalam bentuk aslinya, tapi dalam bentuk kode acak. Jadi kalau database bocor, orang tidak bisa langsung tahu passwordnya. Saya pakai MD5 karena sederhana dan konsisten di seluruh project.

---

### UNIT: Mengimplementasikan Pemrograman Terstruktur

**Q: Jelaskan alur login di project kamu!**

A: Pertama user buka `login.php` dan isi form username dan password. Setelah klik Masuk, PHP ambil data dari `$_POST`, hash password dengan MD5, lalu query ke database: `SELECT * FROM users WHERE username='...' AND password='...'`. Kalau ditemukan 1 baris, berarti login berhasil — data user disimpan ke `$_SESSION` dan user diarahkan ke `dashboard.php`. Dashboard cek role: kalau admin diarahkan ke `admin/dashboard.php`, kalau user biasa ke `member/dashboard.php`.

---

**Q: Apa itu Auth_Guard dan Role_Guard?**

A: Auth_Guard adalah pengecekan di awal setiap halaman untuk memastikan user sudah login. Caranya cek apakah `$_SESSION['user_id']` ada. Kalau tidak ada, langsung redirect ke halaman login.

Role_Guard adalah pengecekan tambahan untuk halaman yang hanya boleh diakses role tertentu. Misalnya halaman admin cek apakah `$_SESSION['role']` sama dengan `'admin'`. Kalau bukan, redirect ke dashboard member.

---

**Q: Jelaskan alur peminjaman buku!**

A: Member buka katalog, lihat buku yang tersedia, klik tombol Pinjam. Form POST dikirim ke `borrow.php`. PHP cek stok buku — kalau stok 0 tidak bisa dipinjam. Kalau stok ada, INSERT record baru ke tabel `peminjaman` dengan status `dipinjam` dan batas kembali 7 hari dari sekarang. Lalu stok buku dikurangi 1. Member diarahkan ke halaman Peminjaman Saya.

---

### UNIT: Menggunakan Library atau Komponen Pre-existing

**Q: Komponen Bootstrap apa yang paling sering kamu pakai?**

A: Yang paling sering adalah `table` untuk menampilkan data, `btn` untuk tombol aksi, `form-control` untuk input form, `alert` untuk pesan sukses atau error, dan `badge` untuk label status seperti "Tersedia" atau "Habis". Saya juga pakai Bootstrap Icons untuk ikon-ikon di sidebar dan tombol.

---

**Q: Apa bedanya Bootstrap CSS dan Bootstrap JS?**

A: Bootstrap CSS untuk tampilan — warna, layout, komponen visual. Bootstrap JS untuk interaksi — misalnya navbar yang bisa di-toggle di layar kecil, atau alert yang bisa ditutup. Keduanya saya muat via CDN.

---

### UNIT: Membuat Dokumen Kode Program

**Q: Bagaimana cara kamu mendokumentasikan kode?**

A: Setiap file PHP saya beri komentar blok di bagian atas yang berisi nama file, fungsi file, dan unit kompetensi BNSP yang dicakup. Di dalam kode, saya tambahkan komentar inline di bagian-bagian penting seperti koneksi database, validasi input, query SQL, dan pengecekan session. Tujuannya agar orang lain (atau saya sendiri) bisa langsung paham fungsi setiap bagian kode.

---

**Q: Apa itu README.md?**

A: README.md adalah file dokumentasi project. Isinya penjelasan tentang project, cara instalasi, struktur folder, akun default untuk testing, dan penjelasan alur sistem. File ini biasanya dibaca pertama kali oleh siapapun yang ingin memahami atau menjalankan project.

---

### UNIT: Melakukan Debugging

**Q: Error apa yang paling sering muncul dan bagaimana cara mengatasinya?**

A: Ada beberapa error yang sering saya temui:

1. **"Column not found"** — biasanya karena kolom di database belum ada. Solusinya jalankan file SQL update.

2. **Halaman putih/blank** — biasanya ada error PHP tapi tidak ditampilkan. Solusinya tambahkan `ini_set('display_errors', 1)` di awal file untuk melihat error.

3. **"Cannot modify header information"** — ada output (spasi atau karakter) sebelum `header()`. Solusinya pastikan tidak ada echo atau spasi sebelum `session_start()` atau `header()`.

4. **Login gagal padahal password benar** — biasanya hash password tidak cocok. Saya debug dengan menampilkan nilai MD5 dan membandingkan dengan yang ada di database.

5. **Redirect tidak jalan** — biasanya ada output sebelum `header()`. Solusinya pindahkan semua logika PHP ke atas sebelum HTML.

---

**Q: Bagaimana cara kamu debug kalau ada error?**

A: Langkah pertama saya aktifkan tampilan error dengan `ini_set('display_errors', 1)`. Lalu saya baca pesan error — biasanya ada nama file dan nomor baris yang bermasalah. Kalau error di database, saya tambahkan `mysqli_error($conn)` untuk lihat pesan error dari MySQL. Kalau masalah di session atau POST, saya pakai `var_dump()` atau `print_r()` untuk lihat isi variabel.

---

## BAGIAN 14 — KEMUNGKINAN ASSESSOR MEMINTA REVISI

Assessor mungkin meminta:

1. **"Tambahkan validasi di form ini"**
   → Tambahkan pengecekan `empty()` atau `strlen()` di PHP, dan tampilkan pesan error

2. **"Kenapa tidak ada konfirmasi sebelum hapus?"**
   → Tambahkan `onclick="return confirm('Yakin ingin menghapus?')"` di tombol hapus

3. **"Coba tambahkan fitur search"**
   → Tambahkan form GET dengan input text, lalu tambahkan `WHERE judul LIKE '%$keyword%'` di query

4. **"Bagaimana kalau user coba akses halaman admin langsung?"**
   → Tunjukkan Role_Guard yang redirect ke dashboard member

5. **"Coba demo registrasi user baru"**
   → Buka register.php, isi form, tunjukkan data masuk ke database

6. **"Tambahkan komentar di kode ini"**
   → Tambahkan `// penjelasan` di baris yang dimaksud

---

## BAGIAN 15 — ERROR SERING MUNCUL SAAT DEMO

| Error | Penyebab | Solusi Cepat |
|-------|----------|--------------|
| Halaman putih | Error PHP tersembunyi | Tambah `ini_set('display_errors',1)` |
| "Access denied for user root" | MySQL belum jalan | Start MySQL di XAMPP Control Panel |
| "Unknown database perpustakaan" | DB belum dibuat | Import SQL di phpMyAdmin |
| "Column role doesn't exist" | update_v2.sql belum dijalankan | Jalankan update_v2.sql |
| Login gagal terus | Hash password tidak cocok | Cek MD5 di database vs yang dikirim |
| Foto tidak muncul | Path salah atau folder tidak ada | Cek folder uploads/profil/ ada |
| Redirect loop | Session tidak tersimpan | Cek session_start() ada di baris pertama |

---

## BAGIAN 16 — CARA MENJAWAB JIKA LUPA SYNTAX

Kalau lupa syntax saat asesmen, jangan panik. Gunakan kalimat ini:

- *"Saya lupa syntax pastinya, tapi konsepnya adalah..."*
- *"Yang saya ingat, fungsinya untuk... dan biasanya ditulis seperti ini..."*
- *"Saya biasa menggunakan fungsi PHP bawaan untuk ini, tapi saya perlu cek dokumentasinya untuk syntax yang tepat"*

Yang penting assessor tahu kamu **paham konsepnya**, bukan hafal syntax.

---

## BAGIAN 17 — TIPS PRESENTASI PROJECT

### Sebelum presentasi:
- [ ] Pastikan XAMPP (Apache + MySQL) sudah jalan
- [ ] Pastikan database sudah diimport
- [ ] Test login admin dan member sekali lagi
- [ ] Siapkan akun: admin (eca/eca123) dan member (member/member123)
- [ ] Buka browser di halaman login, siap demo

### Saat presentasi:
1. **Mulai dari login** — tunjukkan dua role berbeda
2. **Tunjukkan CRUD** — tambah buku, edit, hapus
3. **Tunjukkan fitur member** — pinjam buku, lihat peminjaman, kembalikan
4. **Tunjukkan keamanan** — coba akses halaman admin tanpa login
5. **Tunjukkan kode** — buka file yang ditanya, jelaskan baris per baris

### Kalimat pembuka yang bagus:
*"Project saya adalah Sistem Perpustakaan Mini berbasis PHP Native dengan Bootstrap 5 dan MySQL. Project ini memiliki dua role pengguna: admin yang bisa mengelola buku dan user, serta member yang bisa meminjam dan mengembalikan buku. Saya akan demo dari proses login sampai fitur utama."*

### Jika ditanya sesuatu yang tidak tahu:
*"Untuk bagian itu saya belum sempat implementasi, tapi konsepnya adalah... dan cara implementasinya kira-kira seperti ini..."*

---

## BAGIAN 18 — MAPPING UNIT KOMPETENSI KE FILE PROJECT

| Unit Kompetensi | Bukti di Project |
|-----------------|-----------------|
| Menggunakan Struktur Data | Array `$_SESSION`, `$_POST`, `$_GET`, `$_FILES`, hasil query mysqli |
| Mengimplementasikan User Interface | Semua file HTML + Bootstrap 5 CDN, sidebar responsif |
| Melakukan Instalasi Software Tools | XAMPP (Apache+MySQL+PHP), phpMyAdmin, Bootstrap via CDN |
| Menulis Kode sesuai Guidelines | Komentar blok+inline, htmlspecialchars, escape string, validasi |
| Mengimplementasikan Pemrograman Terstruktur | Auth_Guard, Role_Guard, CRUD, alur login, alur peminjaman |
| Menggunakan Library Pre-existing | Bootstrap 5 CDN, Bootstrap Icons CDN |
| Membuat Dokumen Kode Program | Komentar di setiap file, README.md |
| Melakukan Debugging | error_log(), validasi input, pesan error ramah user |

---

## BAGIAN 19 — RINGKASAN JAWABAN SINGKAT (HAFALAN)

**Project ini apa?**
→ Sistem Perpustakaan Mini, PHP Native, Bootstrap 5, MySQL, dua role: admin dan member.

**Kenapa pakai PHP Native?**
→ Lebih mudah dipahami, tidak perlu framework, cocok untuk belajar dasar.

**Apa itu session?**
→ Cara PHP menyimpan data user yang sedang login di server.

**Apa itu CRUD?**
→ Create (tambah), Read (tampilkan), Update (edit), Delete (hapus) — operasi dasar database.

**Apa itu Auth_Guard?**
→ Pengecekan di awal halaman: kalau belum login, redirect ke login.

**Apa itu Role_Guard?**
→ Pengecekan role: kalau bukan admin, tidak bisa akses halaman admin.

**Kenapa pakai Bootstrap?**
→ Supaya tampilan rapi dan responsif tanpa nulis CSS dari nol.

**Apa itu CDN?**
→ File Bootstrap dimuat dari internet, tidak perlu download/install.

**Bagaimana cara debug?**
→ Aktifkan display_errors, baca pesan error, cek nama file dan nomor baris.

**Apa itu relasi tabel?**
→ Tabel peminjaman terhubung ke tabel users (siapa yang pinjam) dan tabel books (buku apa yang dipinjam).
