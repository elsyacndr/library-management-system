<?php
/*
 * ============================================================
 * FILE    : register.php
 * FUNGSI  : Halaman registrasi akun user baru
 *           - Menampilkan form registrasi (username, password, konfirmasi)
 *           - Validasi input sisi server
 *           - Menyimpan user baru ke tabel `users` dengan role = 'user'
 *           - Redirect ke login.php dengan flash message jika berhasil
 * BNSP    : Unit Kompetensi — Membuat Halaman Web Dinamis (PHP Form Handling,
 *           Validasi Input, Interaksi Database, Manajemen Sesi)
 * ============================================================
 */

// Mulai sesi untuk flash message dan pengecekan status login
session_start();

// Jika sudah login, langsung arahkan ke dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

// Variabel untuk menampung pesan error dan nilai input sebelumnya
$error    = "";
$username = "";

/* ============================================================
 * BLOK PEMROSESAN FORM
 * Dijalankan hanya ketika form dikirim via POST (tombol submit ditekan)
 * ============================================================ */
if (isset($_POST['submit'])) {

    /* --- Koneksi langsung ke database (konsisten dengan login.php) --- */
    $conn = mysqli_connect("localhost", "root", "", "perpustakaan");

    // Cek apakah koneksi berhasil
    if (!$conn) {
        $error = "Terjadi kesalahan sistem. Silakan coba lagi.";
    } else {

        /* --- Ambil dan bersihkan input dari form --- */
        // trim() menghapus spasi di awal/akhir input
        $username           = trim($_POST['username']);
        $password           = trim($_POST['password']);
        $konfirmasi_password = trim($_POST['konfirmasi_password']);

        /* --- Validasi: username tidak boleh kosong --- */
        if (empty($username)) {
            $error = "Username tidak boleh kosong.";

        /* --- Validasi: panjang username antara 3–50 karakter --- */
        } elseif (strlen($username) < 3 || strlen($username) > 50) {
            $error = "Username harus antara 3 hingga 50 karakter.";

        /* --- Validasi: password tidak boleh kosong --- */
        } elseif (empty($password)) {
            $error = "Password tidak boleh kosong.";

        /* --- Validasi: panjang password minimal 6 karakter --- */
        } elseif (strlen($password) < 6) {
            $error = "Password minimal 6 karakter.";

        /* --- Validasi: password harus sama dengan konfirmasi --- */
        } elseif ($password !== $konfirmasi_password) {
            $error = "Password dan konfirmasi password tidak cocok.";

        } else {
            /* --- Semua validasi lolos, lanjut cek keunikan username di DB --- */

            // Escape input sebelum dimasukkan ke query SQL (mencegah SQL Injection)
            $username_safe = mysqli_real_escape_string($conn, $username);

            // Query untuk mengecek apakah username sudah terdaftar
            $cek = mysqli_query($conn, "SELECT id FROM users WHERE username = '$username_safe' LIMIT 1");

            if (!$cek) {
                // Query gagal — catat ke log, tampilkan pesan ramah
                error_log("Cek username gagal di " . __FILE__ . " baris " . __LINE__ . ": " . mysqli_error($conn));
                $error = "Terjadi kesalahan sistem. Silakan coba lagi.";

            } elseif (mysqli_num_rows($cek) > 0) {
                // Username sudah digunakan oleh akun lain
                $error = "Username sudah digunakan, silakan pilih yang lain.";

            } else {
                /* --- Username unik, simpan user baru ke database --- */

                // Hash password menggunakan MD5 (konsisten dengan login.php)
                $password_hash = md5($password);

                // Query INSERT — role default 'user' sesuai requirement 2.2
                $sql = "INSERT INTO users (username, password, role)
                        VALUES ('$username_safe', '$password_hash', 'user')";

                $insert = mysqli_query($conn, $sql);

                if (!$insert) {
                    // Query INSERT gagal — catat ke log, tampilkan pesan ramah
                    error_log("INSERT user gagal di " . __FILE__ . " baris " . __LINE__ . ": " . mysqli_error($conn));
                    $error = "Terjadi kesalahan sistem. Silakan coba lagi.";

                } else {
                    /* --- Registrasi berhasil --- */

                    // Simpan flash message sukses ke session untuk ditampilkan di login.php
                    $_SESSION['reg_success'] = "Registrasi berhasil! Silakan login.";

                    // Redirect ke halaman login
                    header("Location: login.php");
                    exit();
                }
            }
        }

        // Tutup koneksi database
        mysqli_close($conn);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun — Sistem Perpustakaan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            background: #f0f2f5;
            font-family: 'Segoe UI', sans-serif;
        }

        /* Panel kiri — branding (sama dengan login.php) */
        .left-panel {
            width: 55%;
            background: linear-gradient(145deg, #1a3c6e, #2563eb);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: flex-start;
            padding: 60px;
            color: white;
        }

        .left-panel .brand-icon {
            width: 56px;
            height: 56px;
            background: rgba(255,255,255,0.15);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.6rem;
            margin-bottom: 32px;
        }

        .left-panel h1 {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 12px;
            line-height: 1.3;
        }

        .left-panel p {
            font-size: 0.95rem;
            opacity: 0.75;
            max-width: 340px;
            line-height: 1.7;
        }

        .left-panel .feature-list {
            margin-top: 40px;
            list-style: none;
            padding: 0;
        }

        .left-panel .feature-list li {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.88rem;
            opacity: 0.85;
            margin-bottom: 12px;
        }

        .left-panel .feature-list li i {
            font-size: 1rem;
            opacity: 0.9;
        }

        /* Panel kanan — form registrasi */
        .right-panel {
            width: 45%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px;
        }

        .register-box {
            width: 100%;
            max-width: 380px;
        }

        .register-box h2 {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1a1a2e;
            margin-bottom: 6px;
        }

        .register-box .subtitle {
            font-size: 0.88rem;
            color: #6b7280;
            margin-bottom: 32px;
        }

        .form-label {
            font-size: 0.82rem;
            font-weight: 600;
            color: #374151;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
        }

        .form-control {
            border: 1.5px solid #e5e7eb;
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 0.92rem;
            transition: border-color 0.2s;
        }

        .form-control:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37,99,235,0.1);
        }

        .input-group-text {
            background: #f9fafb;
            border: 1.5px solid #e5e7eb;
            border-right: none;
            color: #6b7280;
            border-radius: 8px 0 0 8px;
        }

        .input-group .form-control {
            border-left: none;
            border-radius: 0 8px 8px 0;
        }

        .btn-register {
            background: #2563eb;
            border: none;
            border-radius: 8px;
            padding: 11px;
            font-size: 0.92rem;
            font-weight: 600;
            letter-spacing: 0.3px;
            transition: background 0.2s, transform 0.1s;
        }

        .btn-register:hover {
            background: #1d4ed8;
            transform: translateY(-1px);
        }

        .btn-register:active {
            transform: translateY(0);
        }

        .alert-danger {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
            border-radius: 8px;
            font-size: 0.88rem;
            padding: 10px 14px;
        }

        .footer-note {
            text-align: center;
            font-size: 0.78rem;
            color: #9ca3af;
            margin-top: 28px;
        }

        .login-link {
            text-align: center;
            font-size: 0.85rem;
            color: #6b7280;
            margin-top: 20px;
        }

        .login-link a {
            color: #2563eb;
            text-decoration: none;
            font-weight: 600;
        }

        .login-link a:hover {
            text-decoration: underline;
        }

        /* Responsive — sembunyikan panel kiri di layar kecil */
        @media (max-width: 768px) {
            .left-panel { display: none; }
            .right-panel { width: 100%; }
        }
    </style>
</head>
<body>

<!-- Panel Kiri — Branding -->
<div class="left-panel">
    <div class="brand-icon">
        <i class="bi bi-journal-text"></i>
    </div>
    <h1>Sistem Informasi<br>Perpustakaan</h1>
    <p>Daftarkan akun Anda untuk mulai mengakses katalog buku dan layanan peminjaman perpustakaan.</p>
    <ul class="feature-list">
        <li><i class="bi bi-check-circle"></i> Akses katalog buku lengkap</li>
        <li><i class="bi bi-check-circle"></i> Kelola peminjaman buku</li>
        <li><i class="bi bi-check-circle"></i> Pantau riwayat peminjaman</li>
    </ul>
</div>

<!-- Panel Kanan — Form Registrasi -->
<div class="right-panel">
    <div class="register-box">
        <h2>Buat Akun Baru</h2>
        <p class="subtitle">Isi formulir di bawah untuk mendaftar</p>

        <?php if (!empty($error)): ?>
            <!-- Tampilkan pesan error validasi — htmlspecialchars mencegah XSS -->
            <div class="alert alert-danger mb-3">
                <i class="bi bi-exclamation-circle me-1"></i>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <!-- Form registrasi — action eksplisit, novalidate menonaktifkan validasi browser -->
        <form method="POST" action="register.php" novalidate>

            <!-- Field Username -->
            <div class="mb-3">
                <label class="form-label">Username</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                    <!-- htmlspecialchars pada value mencegah XSS saat re-populate form -->
                    <input type="text" class="form-control" name="username"
                        placeholder="Minimal 3 karakter"
                        value="<?= htmlspecialchars($username) ?>">
                </div>
            </div>

            <!-- Field Password -->
            <div class="mb-3">
                <label class="form-label">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" class="form-control" name="password"
                        placeholder="Minimal 6 karakter">
                </div>
            </div>

            <!-- Field Konfirmasi Password -->
            <div class="mb-4">
                <label class="form-label">Konfirmasi Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                    <input type="password" class="form-control" name="konfirmasi_password"
                        placeholder="Ulangi password Anda">
                </div>
            </div>

            <!-- Tombol submit — name="submit" agar isset($_POST['submit']) berfungsi -->
            <button type="submit" name="submit" value="1" class="btn btn-register btn-primary w-100">
                Daftar Sekarang
            </button>
        </form>

        <!-- Tautan ke halaman login (requirement 2.9) -->
        <p class="login-link">
            Sudah punya akun? <a href="login.php">Login di sini</a>
        </p>

        <p class="footer-note">Sistem Perpustakaan &copy; <?= date('Y') ?></p>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
