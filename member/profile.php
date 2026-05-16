<?php
/*
 * ============================================================
 * FILE    : profile.php
 * FUNGSI  : Halaman edit profil user — ubah nama lengkap,
 *           password, dan upload foto profil
 * BNSP    : Mengimplementasikan User Interface,
 *           Mengimplementasikan Pemrograman Terstruktur,
 *           Melakukan Debugging
 * ============================================================
 */

session_start();

// Auth_Guard: harus login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php?redirect=1");
    exit();
}

$conn    = mysqli_connect("localhost", "root", "", "perpustakaan");
$user_id = (int)$_SESSION['user_id'];
$role    = $_SESSION['role'];

// Ambil data profil user saat ini
$r    = mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id LIMIT 1");
$user = mysqli_fetch_assoc($r);

$errors  = [];
$success = "";

// Proses form saat submit
if (isset($_POST['submit'])) {

    $nama_lengkap = trim($_POST['nama_lengkap']);
    $password_baru = trim($_POST['password_baru']);
    $konfirmasi    = trim($_POST['konfirmasi']);

    // --- Proses upload foto profil ---
    $foto_profil = $user['foto_profil']; // default: foto lama

    if (!empty($_FILES['foto']['name'])) {
        $file      = $_FILES['foto'];
        $ekstensi  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed   = ['jpg', 'jpeg', 'png', 'gif'];

        // Validasi tipe file
        if (!in_array($ekstensi, $allowed)) {
            $errors[] = "Format foto tidak didukung. Gunakan JPG, PNG, atau GIF.";
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            // Validasi ukuran file maksimal 2MB
            $errors[] = "Ukuran foto maksimal 2MB.";
        } else {
            // Buat nama file unik agar tidak bentrok
            $nama_file = "user_" . $user_id . "_" . time() . "." . $ekstensi;
            $tujuan    = "../uploads/profil/" . $nama_file;

            if (move_uploaded_file($file['tmp_name'], $tujuan)) {
                // Hapus foto lama jika ada
                if (!empty($user['foto_profil']) && file_exists($user['foto_profil'])) {
                    unlink($user['foto_profil']);
                }
                $foto_profil = $tujuan;
            } else {
                $errors[] = "Gagal mengupload foto. Pastikan folder uploads/profil dapat ditulis.";
            }
        }
    }

    // Validasi password baru (opsional — hanya jika diisi)
    if (!empty($password_baru)) {
        if (strlen($password_baru) < 6) {
            $errors[] = "Password baru minimal 6 karakter.";
        } elseif ($password_baru !== $konfirmasi) {
            $errors[] = "Konfirmasi password tidak cocok.";
        }
    }

    // Simpan perubahan jika tidak ada error
    if (empty($errors)) {
        $nama_safe = mysqli_real_escape_string($conn, $nama_lengkap);
        $foto_safe = mysqli_real_escape_string($conn, $foto_profil);

        if (!empty($password_baru)) {
            // Update dengan password baru
            $hash = md5($password_baru);
            $sql  = "UPDATE users SET nama_lengkap='$nama_safe', foto_profil='$foto_safe', password='$hash' WHERE id=$user_id";
        } else {
            // Update tanpa ubah password
            $sql = "UPDATE users SET nama_lengkap='$nama_safe', foto_profil='$foto_safe' WHERE id=$user_id";
        }

        if (mysqli_query($conn, $sql)) {
            // Perbarui session username jika nama berubah
            $success = "Profil berhasil diperbarui.";
            // Refresh data user
            $r    = mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id LIMIT 1");
            $user = mysqli_fetch_assoc($r);
        } else {
            $errors[] = "Gagal menyimpan perubahan.";
        }
    }
}

// Tentukan URL dashboard berdasarkan role
$dashboard_url = ($role === 'admin') ? '../admin/dashboard.php' : 'dashboard.php';
$username_aktif = htmlspecialchars($_SESSION['username']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profil — Sistem Perpustakaan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background:#f0f2f5; font-family:'Segoe UI',sans-serif; }
        .sidebar { width:240px; min-height:100vh; background:#1a3c6e; position:fixed; top:0; left:0; display:flex; flex-direction:column; z-index:100; }
        .sidebar-brand { padding:24px 20px; border-bottom:1px solid rgba(255,255,255,0.08); }
        .sidebar-brand h6 { color:white; font-weight:700; font-size:0.95rem; margin:0; }
        .sidebar-brand small { color:rgba(255,255,255,0.45); font-size:0.72rem; }
        .sidebar-brand .brand-icon { width:38px; height:38px; background:#2563eb; border-radius:10px; display:flex; align-items:center; justify-content:center; color:white; font-size:1.1rem; margin-bottom:12px; }
        .sidebar-nav { padding:16px 12px; flex:1; }
        .sidebar-nav .nav-label { font-size:0.68rem; text-transform:uppercase; letter-spacing:1px; color:rgba(255,255,255,0.35); padding:0 8px; margin-bottom:6px; margin-top:16px; }
        .sidebar-nav a { display:flex; align-items:center; gap:10px; padding:9px 12px; border-radius:8px; color:rgba(255,255,255,0.65); text-decoration:none; font-size:0.88rem; transition:all 0.15s; margin-bottom:2px; }
        .sidebar-nav a:hover, .sidebar-nav a.active { background:rgba(255,255,255,0.1); color:white; }
        .sidebar-nav a.active { background:#2563eb; }
        .sidebar-footer { padding:16px 12px; border-top:1px solid rgba(255,255,255,0.08); }
        .sidebar-footer .user-info { display:flex; align-items:center; gap:10px; padding:8px; margin-bottom:8px; }
        .sidebar-footer .avatar { width:32px; height:32px; border-radius:50%; display:flex; align-items:center; justify-content:center; color:white; font-size:0.85rem; font-weight:600; flex-shrink:0; background:<?= $role === 'admin' ? '#2563eb' : '#16a34a' ?>; }
        .sidebar-footer .user-name { font-size:0.85rem; color:white; font-weight:500; }
        .sidebar-footer a.logout-btn { display:flex; align-items:center; gap:8px; padding:8px 12px; border-radius:8px; color:rgba(255,255,255,0.55); text-decoration:none; font-size:0.85rem; }
        .sidebar-footer a.logout-btn:hover { background:rgba(239,68,68,0.15); color:#f87171; }
        .main-content { margin-left:240px; padding:32px; }
        .page-header { margin-bottom:24px; }
        .page-header h4 { font-size:1.25rem; font-weight:700; color:#111827; margin:0; }
        .page-header p { font-size:0.85rem; color:#6b7280; margin:4px 0 0; }
        .form-card { background:white; border-radius:12px; border:1px solid #e5e7eb; padding:28px 32px; max-width:600px; }
        .form-label { font-size:0.8rem; font-weight:600; color:#374151; text-transform:uppercase; letter-spacing:0.4px; margin-bottom:6px; }
        .form-control { border:1.5px solid #e5e7eb; border-radius:8px; padding:9px 14px; font-size:0.9rem; }
        .form-control:focus { border-color:#2563eb; box-shadow:0 0 0 3px rgba(37,99,235,0.1); }
        .form-text { font-size:0.75rem; color:#9ca3af; margin-top:4px; }
        .section-divider { font-size:0.75rem; font-weight:600; color:#9ca3af; text-transform:uppercase; letter-spacing:0.5px; border-bottom:1px solid #f3f4f6; padding-bottom:8px; margin-bottom:20px; margin-top:8px; }
        .btn-save { background:#2563eb; color:white; border:none; border-radius:8px; padding:10px 24px; font-size:0.88rem; font-weight:600; cursor:pointer; }
        .btn-save:hover { background:#1d4ed8; }
        .btn-cancel { background:#f3f4f6; color:#374151; border:none; border-radius:8px; padding:10px 20px; font-size:0.88rem; text-decoration:none; }
        .btn-cancel:hover { background:#e5e7eb; }
        .foto-preview { width:100px; height:100px; border-radius:50%; object-fit:cover; border:3px solid #e5e7eb; }
        .foto-placeholder { width:100px; height:100px; border-radius:50%; background:#e5e7eb; display:flex; align-items:center; justify-content:center; font-size:2.5rem; color:#9ca3af; border:3px solid #e5e7eb; }
        .alert-success { background:#f0fdf4; border:1px solid #bbf7d0; color:#15803d; border-radius:8px; font-size:0.88rem; padding:10px 16px; margin-bottom:20px; }
        .error-box { background:#fef2f2; border:1px solid #fecaca; border-radius:8px; padding:12px 16px; margin-bottom:20px; }
        .error-box ul { margin:0; padding-left:18px; }
        .error-box ul li { font-size:0.83rem; color:#b91c1c; }
        .role-badge-admin { padding:2px 8px; border-radius:20px; font-size:0.72rem; font-weight:600; background:#eff6ff; color:#2563eb; }
        .role-badge-user  { padding:2px 8px; border-radius:20px; font-size:0.72rem; font-weight:600; background:#f0fdf4; color:#16a34a; }
    </style>
</head>
<body>

<!-- SIDEBAR -->
<?php
$sidebar_active = 'profile';
$sidebar_base   = '../';
include '../includes/sidebar_user.php';
?>

<!-- KONTEN UTAMA -->
<div class="main-content">

    <div class="page-header">
        <h4>Edit Profil</h4>
        <p>Perbarui informasi akun dan foto profil Anda</p>
    </div>

    <div class="form-card">

        <?php if (!empty($success)): ?>
            <div class="alert-success">
                <i class="bi bi-check-circle me-1"></i> <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="error-box">
                <ul>
                    <?php foreach ($errors as $e): ?>
                        <li><?= htmlspecialchars($e) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Form dengan enctype multipart untuk upload file -->
        <form method="POST" action="profile.php" enctype="multipart/form-data" novalidate>

            <!-- Foto Profil -->
            <div class="section-divider">Foto Profil</div>
            <div class="d-flex align-items-center gap-4 mb-4">
                <!-- Preview foto saat ini -->
                <?php if (!empty($user['foto_profil']) && file_exists($user['foto_profil'])): ?>
                    <img src="<?= htmlspecialchars($user['foto_profil']) ?>"
                         alt="Foto Profil" class="foto-preview" id="preview">
                <?php else: ?>
                    <div class="foto-placeholder" id="preview-placeholder">
                        <i class="bi bi-person"></i>
                    </div>
                    <img src="" alt="" class="foto-preview d-none" id="preview">
                <?php endif; ?>
                <div>
                    <label class="form-label">Upload Foto Baru</label>
                    <input type="file" class="form-control" name="foto" id="foto"
                           accept="image/jpg,image/jpeg,image/png,image/gif"
                           onchange="previewFoto(this)">
                    <div class="form-text">Format: JPG, PNG, GIF. Maks 2MB.</div>
                </div>
            </div>

            <!-- Informasi Pribadi -->
            <div class="section-divider">Informasi Pribadi</div>

            <div class="mb-3">
                <label class="form-label">Username</label>
                <!-- Username tidak bisa diubah -->
                <input type="text" class="form-control" value="<?= htmlspecialchars($user['username']) ?>" disabled>
                <div class="form-text">Username tidak dapat diubah.</div>
            </div>

            <div class="mb-3">
                <label class="form-label">Nama Lengkap</label>
                <input type="text" class="form-control" name="nama_lengkap"
                    placeholder="Masukkan nama lengkap"
                    value="<?= htmlspecialchars($user['nama_lengkap'] ?? '') ?>">
            </div>

            <!-- Ganti Password -->
            <div class="section-divider mt-4">Ganti Password</div>
            <p style="font-size:0.82rem;color:#6b7280;margin-bottom:16px;">
                Kosongkan jika tidak ingin mengganti password.
            </p>

            <div class="mb-3">
                <label class="form-label">Password Baru</label>
                <input type="password" class="form-control" name="password_baru"
                    placeholder="Minimal 6 karakter">
            </div>

            <div class="mb-4">
                <label class="form-label">Konfirmasi Password Baru</label>
                <input type="password" class="form-control" name="konfirmasi"
                    placeholder="Ulangi password baru">
            </div>

            <div class="d-flex gap-2">
                <button type="submit" name="submit" value="1" class="btn-save">
                    Simpan Perubahan
                </button>
                <a href="<?= $dashboard_url ?>" class="btn-cancel">Batal</a>
            </div>

        </form>
    </div>
</div>

<script>
// Preview foto sebelum diupload
function previewFoto(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            // Tampilkan preview gambar
            var preview = document.getElementById('preview');
            var placeholder = document.getElementById('preview-placeholder');
            preview.src = e.target.result;
            preview.classList.remove('d-none');
            if (placeholder) placeholder.classList.add('d-none');
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
