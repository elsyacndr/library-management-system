<?php
/*
 * FILE    : books/index.php
 * FUNGSI  : Daftar semua buku + fitur pencarian (admin only)
 * BNSP    : Mengimplementasikan User Interface, Menggunakan Struktur Data
 */
session_start();

// Auth_Guard: cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php?redirect=1");
    exit();
}

// Role_Guard: hanya admin
if ($_SESSION['role'] !== 'admin') {
    header("Location: ../../dashboard.php?error=akses_ditolak");
    exit();
}

require_once "../../config/koneksi.php";

$search = isset($_GET['search']) ? trim($_GET['search']) : "";

if (!empty($search)) {
    $keyword = "%" . mysqli_real_escape_string($conn, $search) . "%";
    $result  = mysqli_query($conn, "SELECT * FROM books WHERE judul LIKE '$keyword' OR penulis LIKE '$keyword' OR kode_buku LIKE '$keyword' ORDER BY id DESC");
} else {
    $result = mysqli_query($conn, "SELECT * FROM books ORDER BY id DESC");
}

$total = mysqli_num_rows($result);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Buku — Sistem Perpustakaan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: #f0f2f5; font-family: 'Segoe UI', sans-serif; }

        .sidebar {
            width: 240px;
            min-height: 100vh;
            background: #1a3c6e;
            position: fixed;
            top: 0; left: 0;
            display: flex;
            flex-direction: column;
            z-index: 100;
        }

        .sidebar-brand {
            padding: 24px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.08);
        }

        .sidebar-brand h6 {
            color: white;
            font-weight: 700;
            font-size: 0.95rem;
            margin: 0;
        }

        .sidebar-brand small { color: rgba(255,255,255,0.45); font-size: 0.72rem; }

        .sidebar-brand .brand-icon {
            width: 38px; height: 38px;
            background: #2563eb;
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            color: white; font-size: 1.1rem;
            margin-bottom: 12px;
        }

        .sidebar-nav { padding: 16px 12px; flex: 1; }

        .sidebar-nav .nav-label {
            font-size: 0.68rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: rgba(255,255,255,0.35);
            padding: 0 8px;
            margin-bottom: 6px;
            margin-top: 16px;
        }

        .sidebar-nav a {
            display: flex; align-items: center; gap: 10px;
            padding: 9px 12px; border-radius: 8px;
            color: rgba(255,255,255,0.65);
            text-decoration: none; font-size: 0.88rem;
            transition: all 0.15s; margin-bottom: 2px;
        }

        .sidebar-nav a:hover, .sidebar-nav a.active {
            background: rgba(255,255,255,0.1); color: white;
        }

        .sidebar-nav a.active { background: #2563eb; color: white; }
        .sidebar-nav a i { font-size: 1rem; }

        .sidebar-footer {
            padding: 16px 12px;
            border-top: 1px solid rgba(255,255,255,0.08);
        }

        .sidebar-footer .user-info {
            display: flex; align-items: center; gap: 10px;
            padding: 8px; border-radius: 8px; margin-bottom: 8px;
        }

        .sidebar-footer .avatar {
            width: 32px; height: 32px;
            background: #2563eb; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            color: white; font-size: 0.85rem; font-weight: 600; flex-shrink: 0;
        }

        .sidebar-footer .user-name { font-size: 0.85rem; color: white; font-weight: 500; }
        .sidebar-footer .user-role { font-size: 0.72rem; color: rgba(255,255,255,0.4); }

        .sidebar-footer a.logout-btn {
            display: flex; align-items: center; gap: 8px;
            padding: 8px 12px; border-radius: 8px;
            color: rgba(255,255,255,0.55);
            text-decoration: none; font-size: 0.85rem; transition: all 0.15s;
        }

        .sidebar-footer a.logout-btn:hover {
            background: rgba(239,68,68,0.15); color: #f87171;
        }

        .main-content { margin-left: 240px; padding: 32px; }

        .page-header { margin-bottom: 24px; display: flex; justify-content: space-between; align-items: flex-start; }
        .page-header h4 { font-size: 1.25rem; font-weight: 700; color: #111827; margin: 0; }
        .page-header p { font-size: 0.85rem; color: #6b7280; margin: 4px 0 0; }

        .btn-add {
            background: #2563eb; color: white; border: none;
            border-radius: 8px; padding: 9px 18px;
            font-size: 0.85rem; font-weight: 600;
            text-decoration: none; display: flex; align-items: center; gap: 6px;
            transition: background 0.15s;
        }

        .btn-add:hover { background: #1d4ed8; color: white; }

        .search-card {
            background: white; border-radius: 12px;
            border: 1px solid #e5e7eb; padding: 16px 20px; margin-bottom: 16px;
        }

        .search-card .form-control {
            border: 1.5px solid #e5e7eb; border-radius: 8px;
            font-size: 0.88rem; padding: 9px 14px;
        }

        .search-card .form-control:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37,99,235,0.1);
        }

        .table-card {
            background: white; border-radius: 12px;
            border: 1px solid #e5e7eb; overflow: hidden;
        }

        .table thead th {
            background: #f9fafb;
            font-size: 0.75rem; text-transform: uppercase;
            letter-spacing: 0.5px; color: #6b7280; font-weight: 600;
            border-bottom: 1px solid #e5e7eb; padding: 12px 16px;
        }

        .table tbody td {
            font-size: 0.88rem; color: #374151;
            padding: 12px 16px; vertical-align: middle;
            border-bottom: 1px solid #f3f4f6;
        }

        .table tbody tr:last-child td { border-bottom: none; }
        .table tbody tr:hover { background: #fafafa; }

        .kode-badge {
            background: #f3f4f6; color: #374151;
            padding: 2px 8px; border-radius: 5px;
            font-size: 0.78rem; font-family: monospace;
        }

        .badge-stok { padding: 3px 10px; border-radius: 20px; font-size: 0.78rem; font-weight: 600; }
        .badge-stok.ada   { background: #f0fdf4; color: #16a34a; }
        .badge-stok.habis { background: #fef2f2; color: #dc2626; }

        .btn-action {
            width: 30px; height: 30px; border-radius: 7px;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 0.85rem; border: none; cursor: pointer;
            text-decoration: none; transition: all 0.15s;
        }

        .btn-edit  { background: #fffbeb; color: #d97706; }
        .btn-edit:hover  { background: #fef3c7; color: #b45309; }
        .btn-hapus { background: #fef2f2; color: #dc2626; }
        .btn-hapus:hover { background: #fee2e2; color: #b91c1c; }

        .table-footer {
            padding: 12px 20px;
            border-top: 1px solid #f3f4f6;
            font-size: 0.8rem; color: #9ca3af;
        }

        .alert-success {
            background: #f0fdf4; border: 1px solid #bbf7d0;
            color: #15803d; border-radius: 8px; font-size: 0.88rem; padding: 10px 16px;
        }

        .alert-danger {
            background: #fef2f2; border: 1px solid #fecaca;
            color: #b91c1c; border-radius: 8px; font-size: 0.88rem; padding: 10px 16px;
        }
    </style>
</head>
<body>

<!-- SIDEBAR -->
<?php $sidebar_active='books'; $sidebar_base='../../'; include '../../includes/sidebar_admin.php'; ?>

<!-- MAIN CONTENT -->
<div class="main-content">

    <div class="page-header">
        <div>
            <h4>Data Buku</h4>
            <p>Kelola seluruh koleksi buku perpustakaan</p>
        </div>
        <a href="create.php" class="btn-add">
            <i class="bi bi-plus-lg"></i> Tambah Buku
        </a>
    </div>

    <!-- Alert -->
    <?php if (isset($_GET['success'])): ?>
        <?php $msg = ['tambah'=>'Data buku berhasil ditambahkan.','edit'=>'Data buku berhasil diperbarui.','hapus'=>'Data buku berhasil dihapus.']; ?>
        <div class="alert-success mb-3">
            <i class="bi bi-check-circle me-1"></i>
            <?= $msg[$_GET['success']] ?? 'Operasi berhasil.' ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <div class="alert-danger mb-3">
            <i class="bi bi-exclamation-circle me-1"></i>
            Terjadi kesalahan. Silakan coba lagi.
        </div>
    <?php endif; ?>

    <!-- Search -->
    <div class="search-card">
        <form method="GET" action="" novalidate>
            <div class="d-flex gap-2">
                <input type="text" class="form-control" name="search"
                    placeholder="Cari judul, penulis, atau kode buku..."
                    value="<?= htmlspecialchars($search) ?>">
                <button type="submit" class="btn btn-primary" style="border-radius:8px;font-size:0.85rem;padding:9px 18px;">
                    <i class="bi bi-search"></i> Cari
                </button>
                <?php if (!empty($search)): ?>
                    <a href="index.php" class="btn btn-secondary" style="border-radius:8px;font-size:0.85rem;padding:9px 16px;">
                        Reset
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Tabel -->
    <div class="table-card">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th width="4%">No</th>
                        <th width="10%">Kode</th>
                        <th>Judul</th>
                        <th>Penulis</th>
                        <th>Penerbit</th>
                        <th width="8%">Tahun</th>
                        <th width="8%">Stok</th>
                        <th width="10%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($total > 0): ?>
                        <?php $no = 1; while ($b = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td style="color:#9ca3af"><?= $no++ ?></td>
                                <td><span class="kode-badge"><?= htmlspecialchars($b['kode_buku']) ?></span></td>
                                <td style="font-weight:500"><?= htmlspecialchars($b['judul']) ?></td>
                                <td><?= htmlspecialchars($b['penulis']) ?></td>
                                <td><?= htmlspecialchars($b['penerbit']) ?></td>
                                <td><?= $b['tahun'] ?></td>
                                <td>
                                    <span class="badge-stok <?= $b['stok'] > 0 ? 'ada' : 'habis' ?>">
                                        <?= $b['stok'] ?> eks
                                    </span>
                                </td>
                                <td>
                                    <a href="edit.php?id=<?= $b['id'] ?>" class="btn-action btn-edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="delete.php?id=<?= $b['id'] ?>" class="btn-action btn-hapus"
                                        onclick="return confirm('Hapus buku ini?')">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-5" style="color:#9ca3af;font-size:0.88rem;">
                                <?= !empty($search) ? 'Tidak ada buku yang cocok dengan pencarian.' : 'Belum ada data buku.' ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="table-footer">
            Menampilkan <strong><?= $total ?></strong> data buku
            <?= !empty($search) ? 'untuk pencarian "<strong>' . htmlspecialchars($search) . '</strong>"' : '' ?>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
