<?php
/*
 * FILE    : admin/profile.php
 * FUNGSI  : Halaman edit profil untuk admin
 */
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php?redirect=1");
    exit();
}
if ($_SESSION['role'] !== 'admin') {
    header("Location: ../member/dashboard.php");
    exit();
}

$conn    = mysqli_connect("localhost", "root", "", "perpustakaan");
$user_id = (int)$_SESSION['user_id'];

$r    = mysqli_query($conn, "SELECT * FROM users WHERE id=$user_id LIMIT 1");
$user = mysqli_fetch_assoc($r);

$errors  = [];
$success = "";

if (isset($_POST['submit'])) {
    $nama_lengkap  = trim($_POST['nama_lengkap']);
    $password_baru = trim($_POST['password_baru']);
    $konfirmasi    = trim($_POST['konfirmasi']);
    $foto_profil   = $user['foto_profil'];

    if (!empty($_FILES['foto']['name'])) {
        $file     = $_FILES['foto'];
        $ekstensi = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed  = ['jpg','jpeg','png','gif'];

        if (!in_array($ekstensi, $allowed)) {
            $errors[] = "Format foto tidak didukung. Gunakan JPG, PNG, atau GIF.";
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $errors[] = "Ukuran foto maksimal 2MB.";
        } else {
            $nama_file = "user_" . $user_id . "_" . time() . "." . $ekstensi;
            $tujuan    = "../uploads/profil/" . $nama_file;
            if (move_uploaded_file($file['tmp_name'], $tujuan)) {
                if (!empty($user['foto_profil']) && file_exists("../" . $user['foto_profil'])) {
                    unlink("../" . $user['foto_profil']);
                }
                $foto_profil = "uploads/profil/" . $nama_file;
            } else {
                $errors[] = "Gagal mengupload foto.";
            }
        }
    }

    if (!empty($password_baru)) {
        if (strlen($password_baru) < 6) $errors[] = "Password baru minimal 6 karakter.";
        elseif ($password_baru !== $konfirmasi) $errors[] = "Konfirmasi password tidak cocok.";
    }

    if (empty($errors)) {
        $nama_safe = mysqli_real_escape_string($conn, $nama_lengkap);
        $foto_safe = mysqli_real_escape_string($conn, $foto_profil);

        if (!empty($password_baru)) {
            $hash = md5($password_baru);
            $sql  = "UPDATE users SET nama_lengkap='$nama_safe', foto_profil='$foto_safe', password='$hash' WHERE id=$user_id";
        } else {
            $sql = "UPDATE users SET nama_lengkap='$nama_safe', foto_profil='$foto_safe' WHERE id=$user_id";
        }

        if (mysqli_query($conn, $sql)) {
            $success = "Profil berhasil diperbarui.";
            $r    = mysqli_query($conn, "SELECT * FROM users WHERE id=$user_id LIMIT 1");
            $user = mysqli_fetch_assoc($r);
        } else {
            $errors[] = "Gagal menyimpan perubahan.";
        }
    }
}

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
        body{background:#f0f2f5;font-family:'Segoe UI',sans-serif}
        .sidebar{width:240px;min-height:100vh;background:#1a3c6e;position:fixed;top:0;left:0;display:flex;flex-direction:column;z-index:100}
        .sidebar-brand{padding:24px 20px;border-bottom:1px solid rgba(255,255,255,.08)}
        .sidebar-brand h6{color:#fff;font-weight:700;font-size:.95rem;margin:0}
        .sidebar-brand small{color:rgba(255,255,255,.45);font-size:.72rem}
        .sidebar-brand .brand-icon{width:38px;height:38px;background:#2563eb;border-radius:10px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:1.1rem;margin-bottom:12px}
        .sidebar-nav{padding:16px 12px;flex:1}
        .sidebar-nav .nav-label{font-size:.68rem;text-transform:uppercase;letter-spacing:1px;color:rgba(255,255,255,.35);padding:0 8px;margin-bottom:6px;margin-top:16px}
        .sidebar-nav a{display:flex;align-items:center;gap:10px;padding:9px 12px;border-radius:8px;color:rgba(255,255,255,.65);text-decoration:none;font-size:.88rem;transition:all .15s;margin-bottom:2px}
        .sidebar-nav a:hover,.sidebar-nav a.active{background:rgba(255,255,255,.1);color:#fff}
        .sidebar-nav a.active{background:#2563eb}
        .sidebar-footer{padding:16px 12px;border-top:1px solid rgba(255,255,255,.08)}
        .sidebar-footer .user-info{display:flex;align-items:center;gap:10px;padding:8px;margin-bottom:8px}
        .sidebar-footer .avatar{width:32px;height:32px;background:#2563eb;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-size:.85rem;font-weight:600;flex-shrink:0}
        .sidebar-footer .user-name{font-size:.85rem;color:#fff;font-weight:500}
        .sidebar-footer a.logout-btn{display:flex;align-items:center;gap:8px;padding:8px 12px;border-radius:8px;color:rgba(255,255,255,.55);text-decoration:none;font-size:.85rem}
        .sidebar-footer a.logout-btn:hover{background:rgba(239,68,68,.15);color:#f87171}
        .main-content{margin-left:240px;padding:32px}
        .page-header{margin-bottom:24px}
        .page-header h4{font-size:1.25rem;font-weight:700;color:#111827;margin:0}
        .page-header p{font-size:.85rem;color:#6b7280;margin:4px 0 0}
        .form-card{background:#fff;border-radius:12px;border:1px solid #e5e7eb;padding:28px 32px;max-width:600px}
        .form-label{font-size:.8rem;font-weight:600;color:#374151;text-transform:uppercase;letter-spacing:.4px;margin-bottom:6px}
        .form-control{border:1.5px solid #e5e7eb;border-radius:8px;padding:9px 14px;font-size:.9rem}
        .form-control:focus{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.1)}
        .form-text{font-size:.75rem;color:#9ca3af;margin-top:4px}
        .section-divider{font-size:.75rem;font-weight:600;color:#9ca3af;text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid #f3f4f6;padding-bottom:8px;margin-bottom:20px;margin-top:8px}
        .btn-save{background:#2563eb;color:#fff;border:none;border-radius:8px;padding:10px 24px;font-size:.88rem;font-weight:600;cursor:pointer}
        .btn-save:hover{background:#1d4ed8}
        .btn-cancel{background:#f3f4f6;color:#374151;border:none;border-radius:8px;padding:10px 20px;font-size:.88rem;text-decoration:none}
        .foto-preview{width:100px;height:100px;border-radius:50%;object-fit:cover;border:3px solid #e5e7eb}
        .foto-placeholder{width:100px;height:100px;border-radius:50%;background:#e5e7eb;display:flex;align-items:center;justify-content:center;font-size:2.5rem;color:#9ca3af;border:3px solid #e5e7eb}
        .alert-success{background:#f0fdf4;border:1px solid #bbf7d0;color:#15803d;border-radius:8px;font-size:.88rem;padding:10px 16px;margin-bottom:20px}
        .error-box{background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:12px 16px;margin-bottom:20px}
        .error-box ul{margin:0;padding-left:18px}
        .error-box ul li{font-size:.83rem;color:#b91c1c}
        .role-badge{padding:2px 8px;border-radius:20px;font-size:.72rem;font-weight:600;background:#eff6ff;color:#2563eb}
    </style>
</head>
<body>
<?php $sidebar_active='profile'; $sidebar_base='../'; include '../includes/sidebar_admin.php'; ?>

<div class="main-content">
    <div class="page-header">
        <h4>Edit Profil</h4>
        <p>Perbarui informasi akun dan foto profil Anda</p>
    </div>

    <div class="form-card">
        <?php if (!empty($success)): ?>
            <div class="alert-success"><i class="bi bi-check-circle me-1"></i> <?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <?php if (!empty($errors)): ?>
            <div class="error-box"><ul><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>

        <form method="POST" action="profile.php" enctype="multipart/form-data" novalidate>
            <div class="section-divider">Foto Profil</div>
            <div class="d-flex align-items-center gap-4 mb-4">
                <?php if (!empty($user['foto_profil']) && file_exists("../" . $user['foto_profil'])): ?>
                    <img src="../<?= htmlspecialchars($user['foto_profil']) ?>" alt="Foto Profil" class="foto-preview" id="preview">
                <?php else: ?>
                    <div class="foto-placeholder" id="preview-placeholder"><i class="bi bi-person"></i></div>
                    <img src="" alt="" class="foto-preview d-none" id="preview">
                <?php endif; ?>
                <div>
                    <label class="form-label">Upload Foto Baru</label>
                    <input type="file" class="form-control" name="foto" id="foto" accept="image/*" onchange="previewFoto(this)">
                    <div class="form-text">Format: JPG, PNG, GIF. Maks 2MB.</div>
                </div>
            </div>

            <div class="section-divider">Informasi Pribadi</div>
            <div class="mb-3">
                <label class="form-label">Username</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($user['username']) ?>" disabled>
            </div>
            <div class="mb-3">
                <label class="form-label">Nama Lengkap</label>
                <input type="text" class="form-control" name="nama_lengkap" placeholder="Masukkan nama lengkap" value="<?= htmlspecialchars($user['nama_lengkap'] ?? '') ?>">
            </div>

            <div class="section-divider mt-4">Ganti Password</div>
            <p style="font-size:.82rem;color:#6b7280;margin-bottom:16px">Kosongkan jika tidak ingin mengganti password.</p>
            <div class="mb-3">
                <label class="form-label">Password Baru</label>
                <input type="password" class="form-control" name="password_baru" placeholder="Minimal 6 karakter">
            </div>
            <div class="mb-4">
                <label class="form-label">Konfirmasi Password Baru</label>
                <input type="password" class="form-control" name="konfirmasi" placeholder="Ulangi password baru">
            </div>

            <div class="d-flex gap-2">
                <button type="submit" name="submit" value="1" class="btn-save">Simpan Perubahan</button>
                <a href="dashboard.php" class="btn-cancel">Batal</a>
            </div>
        </form>
    </div>
</div>

<script>
function previewFoto(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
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
