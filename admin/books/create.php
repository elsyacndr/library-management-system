<?php
/*
 * FILE    : books/create.php
 * FUNGSI  : Form tambah buku baru (admin only)
 * BNSP    : Mengimplementasikan Pemrograman Terstruktur, Melakukan Debugging
 */
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php?redirect=1");
    exit();
}

if ($_SESSION['role'] !== 'admin') {
    header("Location: ../../dashboard.php?error=akses_ditolak");
    exit();
}

require_once "../../config/koneksi.php";

$errors = [];
$data   = ['kode_buku'=>'','judul'=>'','penulis'=>'','penerbit'=>'','tahun'=>'','stok'=>''];

if (isset($_POST['submit'])) {
    $data['kode_buku'] = trim($_POST['kode_buku']);
    $data['judul']     = trim($_POST['judul']);
    $data['penulis']   = trim($_POST['penulis']);
    $data['penerbit']  = trim($_POST['penerbit']);
    $data['tahun']     = trim($_POST['tahun']);
    $data['stok']      = trim($_POST['stok']);

    if (empty($data['kode_buku'])) $errors[] = "Kode buku wajib diisi.";
    if (empty($data['judul']))     $errors[] = "Judul buku wajib diisi.";
    if (empty($data['penulis']))   $errors[] = "Penulis wajib diisi.";
    if (empty($data['penerbit']))  $errors[] = "Penerbit wajib diisi.";
    if (empty($data['tahun']) || !is_numeric($data['tahun'])) $errors[] = "Tahun tidak valid.";
    if ($data['stok'] === '' || !is_numeric($data['stok']) || $data['stok'] < 0) $errors[] = "Stok tidak valid.";

    if (empty($errors)) {
        $kode_safe = mysqli_real_escape_string($conn, $data['kode_buku']);
        $cek = mysqli_query($conn, "SELECT id FROM books WHERE kode_buku='$kode_safe'");
        if (mysqli_num_rows($cek) > 0) $errors[] = "Kode buku sudah digunakan.";
    }

    if (empty($errors)) {
        $k = mysqli_real_escape_string($conn, $data['kode_buku']);
        $j = mysqli_real_escape_string($conn, $data['judul']);
        $p = mysqli_real_escape_string($conn, $data['penulis']);
        $pb = mysqli_real_escape_string($conn, $data['penerbit']);
        $t = (int)$data['tahun'];
        $s = (int)$data['stok'];

        $sql = "INSERT INTO books (kode_buku, judul, penulis, penerbit, tahun, stok) VALUES ('$k','$j','$p','$pb',$t,$s)";
        if (mysqli_query($conn, $sql)) {
            header("Location: index.php?success=tambah");
            exit();
        } else {
            $errors[] = "Gagal menyimpan data.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Buku — Sistem Perpustakaan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: #f0f2f5; font-family: 'Segoe UI', sans-serif; }

        .sidebar {
            width: 240px; min-height: 100vh; background: #1a3c6e;
            position: fixed; top: 0; left: 0;
            display: flex; flex-direction: column; z-index: 100;
        }

        .sidebar-brand { padding: 24px 20px; border-bottom: 1px solid rgba(255,255,255,0.08); }
        .sidebar-brand h6 { color: white; font-weight: 700; font-size: 0.95rem; margin: 0; }
        .sidebar-brand small { color: rgba(255,255,255,0.45); font-size: 0.72rem; }
        .sidebar-brand .brand-icon {
            width: 38px; height: 38px; background: #2563eb; border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            color: white; font-size: 1.1rem; margin-bottom: 12px;
        }

        .sidebar-nav { padding: 16px 12px; flex: 1; }
        .sidebar-nav .nav-label {
            font-size: 0.68rem; text-transform: uppercase; letter-spacing: 1px;
            color: rgba(255,255,255,0.35); padding: 0 8px; margin-bottom: 6px; margin-top: 16px;
        }
        .sidebar-nav a {
            display: flex; align-items: center; gap: 10px;
            padding: 9px 12px; border-radius: 8px;
            color: rgba(255,255,255,0.65); text-decoration: none;
            font-size: 0.88rem; transition: all 0.15s; margin-bottom: 2px;
        }
        .sidebar-nav a:hover, .sidebar-nav a.active { background: rgba(255,255,255,0.1); color: white; }
        .sidebar-nav a.active { background: #2563eb; }
        .sidebar-nav a i { font-size: 1rem; }

        .sidebar-footer { padding: 16px 12px; border-top: 1px solid rgba(255,255,255,0.08); }
        .sidebar-footer .user-info { display: flex; align-items: center; gap: 10px; padding: 8px; margin-bottom: 8px; }
        .sidebar-footer .avatar {
            width: 32px; height: 32px; background: #2563eb; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            color: white; font-size: 0.85rem; font-weight: 600; flex-shrink: 0;
        }
        .sidebar-footer .user-name { font-size: 0.85rem; color: white; font-weight: 500; }
        .sidebar-footer .user-role { font-size: 0.72rem; color: rgba(255,255,255,0.4); }
        .sidebar-footer a.logout-btn {
            display: flex; align-items: center; gap: 8px;
            padding: 8px 12px; border-radius: 8px;
            color: rgba(255,255,255,0.55); text-decoration: none; font-size: 0.85rem;
        }
        .sidebar-footer a.logout-btn:hover { background: rgba(239,68,68,0.15); color: #f87171; }

        .main-content { margin-left: 240px; padding: 32px; }

        .page-header { margin-bottom: 24px; }
        .page-header h4 { font-size: 1.25rem; font-weight: 700; color: #111827; margin: 0; }
        .page-header p { font-size: 0.85rem; color: #6b7280; margin: 4px 0 0; }

        .form-card {
            background: white; border-radius: 12px;
            border: 1px solid #e5e7eb; padding: 28px 32px;
            max-width: 680px;
        }

        .form-label {
            font-size: 0.8rem; font-weight: 600; color: #374151;
            text-transform: uppercase; letter-spacing: 0.4px; margin-bottom: 6px;
        }

        .form-control {
            border: 1.5px solid #e5e7eb; border-radius: 8px;
            padding: 9px 14px; font-size: 0.9rem; transition: border-color 0.2s;
        }

        .form-control:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37,99,235,0.1);
        }

        .form-text { font-size: 0.75rem; color: #9ca3af; margin-top: 4px; }

        .btn-save {
            background: #2563eb; color: white; border: none;
            border-radius: 8px; padding: 10px 24px;
            font-size: 0.88rem; font-weight: 600; cursor: pointer;
            transition: background 0.15s;
        }
        .btn-save:hover { background: #1d4ed8; }

        .btn-cancel {
            background: #f3f4f6; color: #374151; border: none;
            border-radius: 8px; padding: 10px 20px;
            font-size: 0.88rem; font-weight: 500; text-decoration: none;
            transition: background 0.15s;
        }
        .btn-cancel:hover { background: #e5e7eb; color: #111827; }

        .error-box {
            background: #fef2f2; border: 1px solid #fecaca;
            border-radius: 8px; padding: 12px 16px; margin-bottom: 20px;
        }
        .error-box p { font-size: 0.85rem; color: #b91c1c; margin: 0 0 4px; font-weight: 600; }
        .error-box ul { margin: 6px 0 0; padding-left: 18px; }
        .error-box ul li { font-size: 0.83rem; color: #b91c1c; }

        .section-divider {
            font-size: 0.75rem; font-weight: 600; color: #9ca3af;
            text-transform: uppercase; letter-spacing: 0.5px;
            border-bottom: 1px solid #f3f4f6; padding-bottom: 8px; margin-bottom: 20px;
        }
    </style>
</head>
<body>

<!-- SIDEBAR -->
<?php $sidebar_active='books_create'; $sidebar_base='../../'; include '../../includes/sidebar_admin.php'; ?>

<!-- MAIN CONTENT -->
<div class="main-content">

    <div class="page-header">
        <h4>Tambah Buku</h4>
        <p>Isi formulir berikut untuk menambahkan koleksi buku baru</p>
    </div>

    <div class="form-card">

        <?php if (!empty($errors)): ?>
            <div class="error-box">
                <p>Terdapat kesalahan pada formulir:</p>
                <ul>
                    <?php foreach ($errors as $e): ?>
                        <li><?= htmlspecialchars($e) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="create.php" novalidate>

            <div class="section-divider">Identitas Buku</div>

            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label class="form-label">Kode Buku <span style="color:#dc2626">*</span></label>
                    <input type="text" class="form-control" name="kode_buku"
                        placeholder="Contoh: BK006"
                        value="<?= htmlspecialchars($data['kode_buku']) ?>">
                    <div class="form-text">Harus unik, maks 20 karakter</div>
                </div>
                <div class="col-md-8">
                    <label class="form-label">Judul Buku <span style="color:#dc2626">*</span></label>
                    <input type="text" class="form-control" name="judul"
                        placeholder="Masukkan judul lengkap"
                        value="<?= htmlspecialchars($data['judul']) ?>">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Penulis <span style="color:#dc2626">*</span></label>
                <input type="text" class="form-control" name="penulis"
                    placeholder="Nama penulis"
                    value="<?= htmlspecialchars($data['penulis']) ?>">
            </div>

            <div class="mb-3">
                <label class="form-label">Penerbit <span style="color:#dc2626">*</span></label>
                <input type="text" class="form-control" name="penerbit"
                    placeholder="Nama penerbit"
                    value="<?= htmlspecialchars($data['penerbit']) ?>">
            </div>

            <div class="section-divider mt-4">Detail Penerbitan</div>

            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label">Tahun Terbit <span style="color:#dc2626">*</span></label>
                    <input type="number" class="form-control" name="tahun"
                        placeholder="Contoh: 2023"
                        value="<?= htmlspecialchars($data['tahun']) ?>"
                        min="1900" max="<?= date('Y') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Jumlah Stok <span style="color:#dc2626">*</span></label>
                    <input type="number" class="form-control" name="stok"
                        placeholder="0"
                        value="<?= htmlspecialchars($data['stok']) ?>"
                        min="0">
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" name="submit" value="1" class="btn-save">
                    Simpan Buku
                </button>
                <a href="index.php" class="btn-cancel">Batal</a>
            </div>

        </form>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
