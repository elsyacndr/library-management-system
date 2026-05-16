<?php
// ============================================
// FILE: login.php
// FUNGSI: Halaman login untuk semua pengguna (admin dan user biasa)
// UNIT KOMPETENSI BNSP: Autentikasi, Session, Keamanan Aplikasi Web
// ============================================

session_start();

// Jika sudah login, langsung ke dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error   = "";
$success = "";

// Flash message dari registrasi
if (isset($_SESSION['reg_success'])) {
    $success = $_SESSION['reg_success'];
    unset($_SESSION['reg_success']);
}

// Pesan redirect dari Auth_Guard
if (isset($_GET['redirect']) && $_GET['redirect'] == '1') {
    $error = "Silakan login terlebih dahulu.";
}

// Proses form login
if (isset($_POST['submit'])) {

    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // Koneksi langsung ke database
    $conn = mysqli_connect("localhost", "root", "", "perpustakaan");

    if (!$conn) {
        $error = "Koneksi database gagal.";
    } else {
        // Hash password dengan MD5
        $password_hash = md5($password);

        // Escape input untuk keamanan query
        $username_safe = mysqli_real_escape_string($conn, $username);

        // Query cek username dan password, ambil juga kolom role
        $sql    = "SELECT id, username, role FROM users WHERE username='$username_safe' AND password='$password_hash' LIMIT 1";
        $result = mysqli_query($conn, $sql);

        if ($result && mysqli_num_rows($result) == 1) {
            $user = mysqli_fetch_assoc($result);

            // Simpan session
            $_SESSION['user_id']        = $user['id'];
            $_SESSION['username']       = $user['username'];
            $_SESSION['role']           = $user['role'];
            // Kompatibilitas mundur untuk books/*
            $_SESSION['admin_login']    = true;
            $_SESSION['admin_username'] = $user['username'];

            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Username atau password tidak valid.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Sistem Perpustakaan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { margin:0; min-height:100vh; display:flex; background:#f0f2f5; font-family:'Segoe UI',sans-serif; }
        .left-panel { width:55%; background:linear-gradient(145deg,#1a3c6e,#2563eb); display:flex; flex-direction:column; justify-content:center; align-items:flex-start; padding:60px; color:white; }
        .left-panel .brand-icon { width:56px; height:56px; background:rgba(255,255,255,0.15); border-radius:14px; display:flex; align-items:center; justify-content:center; font-size:1.6rem; margin-bottom:32px; }
        .left-panel h1 { font-size:2rem; font-weight:700; margin-bottom:12px; line-height:1.3; }
        .left-panel p { font-size:0.95rem; opacity:0.75; max-width:340px; line-height:1.7; }
        .left-panel .feature-list { margin-top:40px; list-style:none; padding:0; }
        .left-panel .feature-list li { display:flex; align-items:center; gap:10px; font-size:0.88rem; opacity:0.85; margin-bottom:12px; }
        .right-panel { width:45%; display:flex; align-items:center; justify-content:center; padding:40px; }
        .login-box { width:100%; max-width:380px; }
        .login-box h2 { font-size:1.5rem; font-weight:700; color:#1a1a2e; margin-bottom:6px; }
        .login-box .subtitle { font-size:0.88rem; color:#6b7280; margin-bottom:32px; }
        .form-label { font-size:0.82rem; font-weight:600; color:#374151; text-transform:uppercase; letter-spacing:0.5px; margin-bottom:6px; }
        .form-control { border:1.5px solid #e5e7eb; border-radius:8px; padding:10px 14px; font-size:0.92rem; transition:border-color 0.2s; }
        .form-control:focus { border-color:#2563eb; box-shadow:0 0 0 3px rgba(37,99,235,0.1); }
        .input-group-text { background:#f9fafb; border:1.5px solid #e5e7eb; border-right:none; color:#6b7280; border-radius:8px 0 0 8px; }
        .input-group .form-control { border-left:none; border-radius:0 8px 8px 0; }
        .btn-login { background:#2563eb; border:none; border-radius:8px; padding:11px; font-size:0.92rem; font-weight:600; transition:background 0.2s; }
        .btn-login:hover { background:#1d4ed8; }
        .alert-danger { background:#fef2f2; border:1px solid #fecaca; color:#b91c1c; border-radius:8px; font-size:0.88rem; padding:10px 14px; }
        .alert-success { background:#f0fdf4; border:1px solid #bbf7d0; color:#15803d; border-radius:8px; font-size:0.88rem; padding:10px 14px; }
        .footer-note { text-align:center; font-size:0.78rem; color:#9ca3af; margin-top:28px; }
        .register-link { text-align:center; font-size:0.85rem; color:#6b7280; margin-top:16px; }
        .register-link a { color:#2563eb; text-decoration:none; font-weight:600; }
        @media (max-width:768px) { .left-panel { display:none; } .right-panel { width:100%; } }
    </style>
</head>
<body>

<div class="left-panel">
    <div class="brand-icon"><i class="bi bi-journal-text"></i></div>
    <h1>Sistem Informasi<br>Perpustakaan</h1>
    <p>Platform pengelolaan koleksi buku perpustakaan yang terintegrasi dan mudah digunakan.</p>
    <ul class="feature-list">
        <li><i class="bi bi-check-circle"></i> Manajemen koleksi buku</li>
        <li><i class="bi bi-check-circle"></i> Pencarian data cepat</li>
        <li><i class="bi bi-check-circle"></i> Sistem peminjaman buku</li>
        <li><i class="bi bi-check-circle"></i> Laporan stok real-time</li>
    </ul>
</div>

<div class="right-panel">
    <div class="login-box">
        <h2>Selamat Datang</h2>
        <p class="subtitle">Masuk ke sistem perpustakaan</p>

        <?php if (!empty($success)): ?>
            <div class="alert-success mb-3">
                <i class="bi bi-check-circle me-1"></i> <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert-danger mb-3">
                <i class="bi bi-exclamation-circle me-1"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php" novalidate>
            <div class="mb-3">
                <label class="form-label">Username</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                    <input type="text" class="form-control" name="username" placeholder="Masukkan username">
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" class="form-control" name="password" placeholder="Masukkan password">
                </div>
            </div>
            <button type="submit" name="submit" value="1" class="btn btn-login btn-primary w-100">
                Masuk
            </button>
        </form>

        <p class="register-link">
            Belum punya akun? <a href="register.php">Daftar di sini</a>
        </p>
        <p class="footer-note">Sistem Perpustakaan &copy; <?= date('Y') ?></p>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
