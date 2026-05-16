<?php
/*
 * FILE    : admin/dashboard.php
 * FUNGSI  : Dashboard admin — statistik sistem
 * BNSP    : Mengimplementasikan User Interface, Menggunakan Struktur Data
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

$conn = mysqli_connect("localhost", "root", "", "perpustakaan");

$r = mysqli_query($conn, "SELECT COUNT(*) AS total FROM books");
$total_buku = mysqli_fetch_assoc($r)['total'];

$r = mysqli_query($conn, "SELECT SUM(stok) AS total FROM books");
$total_stok = mysqli_fetch_assoc($r)['total'] ?? 0;

$r = mysqli_query($conn, "SELECT COUNT(*) AS total FROM users");
$total_user = mysqli_fetch_assoc($r)['total'];

$r = mysqli_query($conn, "SELECT COUNT(*) AS total FROM peminjaman WHERE status='dipinjam'");
$total_pinjam = mysqli_fetch_assoc($r)['total'];

$r = mysqli_query($conn, "SELECT COUNT(*) AS total FROM peminjaman WHERE status='dipinjam' AND batas_kembali < CURDATE()");
$total_terlambat = mysqli_fetch_assoc($r)['total'];

$result_buku    = mysqli_query($conn, "SELECT * FROM books ORDER BY id DESC LIMIT 5");
$username_aktif = htmlspecialchars($_SESSION['username']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin — Sistem Perpustakaan</title>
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
        .page-header{margin-bottom:28px}
        .page-header h4{font-size:1.25rem;font-weight:700;color:#111827;margin:0}
        .page-header p{font-size:.85rem;color:#6b7280;margin:4px 0 0}
        .stat-card{background:#fff;border-radius:12px;padding:22px 24px;border:1px solid #e5e7eb;display:flex;align-items:center;gap:16px}
        .stat-icon{width:48px;height:48px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.3rem;flex-shrink:0}
        .stat-icon.blue{background:#eff6ff;color:#2563eb}
        .stat-icon.green{background:#f0fdf4;color:#16a34a}
        .stat-icon.amber{background:#fffbeb;color:#d97706}
        .stat-icon.purple{background:#faf5ff;color:#7c3aed}
        .stat-icon.red{background:#fef2f2;color:#dc2626}
        .stat-value{font-size:1.6rem;font-weight:700;color:#111827;line-height:1}
        .stat-label{font-size:.8rem;color:#6b7280;margin-top:4px}
        .table-card{background:#fff;border-radius:12px;border:1px solid #e5e7eb;overflow:hidden}
        .table-card-header{padding:18px 24px;border-bottom:1px solid #f3f4f6;display:flex;justify-content:space-between;align-items:center}
        .table-card-header h6{font-size:.92rem;font-weight:600;color:#111827;margin:0}
        .table thead th{background:#f9fafb;font-size:.75rem;text-transform:uppercase;letter-spacing:.5px;color:#6b7280;font-weight:600;border-bottom:1px solid #e5e7eb;padding:12px 16px}
        .table tbody td{font-size:.88rem;color:#374151;padding:12px 16px;vertical-align:middle;border-bottom:1px solid #f3f4f6}
        .table tbody tr:last-child td{border-bottom:none}
        .kode-badge{background:#f3f4f6;color:#374151;padding:2px 8px;border-radius:5px;font-size:.78rem;font-family:monospace}
        .badge-stok{padding:3px 10px;border-radius:20px;font-size:.78rem;font-weight:600}
        .badge-stok.ada{background:#f0fdf4;color:#16a34a}
        .badge-stok.habis{background:#fef2f2;color:#dc2626}
        .role-badge{padding:2px 8px;border-radius:20px;font-size:.72rem;font-weight:600;background:#eff6ff;color:#2563eb}
    </style>
</head>
<body>
<?php $sidebar_active='dashboard'; $sidebar_base='../'; include '../includes/sidebar_admin.php'; ?>

<div class="main-content">
    <div class="page-header">
        <h4>Dashboard</h4>
        <p>Selamat datang, <?= $username_aktif ?>. Berikut ringkasan sistem perpustakaan.</p>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="stat-card"><div class="stat-icon blue"><i class="bi bi-journal-bookmark"></i></div><div><div class="stat-value"><?= $total_buku ?></div><div class="stat-label">Total Judul Buku</div></div></div></div>
        <div class="col-md-3"><div class="stat-card"><div class="stat-icon green"><i class="bi bi-layers"></i></div><div><div class="stat-value"><?= $total_stok ?></div><div class="stat-label">Total Stok Buku</div></div></div></div>
        <div class="col-md-3"><div class="stat-card"><div class="stat-icon amber"><i class="bi bi-people"></i></div><div><div class="stat-value"><?= $total_user ?></div><div class="stat-label">User Terdaftar</div></div></div></div>
        <div class="col-md-3"><div class="stat-card"><div class="stat-icon purple"><i class="bi bi-book"></i></div><div><div class="stat-value"><?= $total_pinjam ?></div><div class="stat-label">Peminjaman Aktif</div></div></div></div>
        <?php if ($total_terlambat > 0): ?>
        <div class="col-md-3"><div class="stat-card"><div class="stat-icon red"><i class="bi bi-exclamation-triangle"></i></div><div><div class="stat-value"><?= $total_terlambat ?></div><div class="stat-label">Terlambat Kembali</div></div></div></div>
        <?php endif; ?>
    </div>

    <div class="table-card">
        <div class="table-card-header">
            <h6>Buku Terbaru Ditambahkan</h6>
            <a href="books/index.php" class="btn btn-sm btn-outline-primary" style="font-size:.8rem;border-radius:7px">Lihat Semua</a>
        </div>
        <div class="table-responsive">
            <table class="table mb-0">
                <thead><tr><th>Kode</th><th>Judul</th><th>Penulis</th><th>Tahun</th><th>Stok</th></tr></thead>
                <tbody>
                    <?php if (mysqli_num_rows($result_buku) > 0): ?>
                        <?php while ($b = mysqli_fetch_assoc($result_buku)): ?>
                        <tr>
                            <td><span class="kode-badge"><?= htmlspecialchars($b['kode_buku']) ?></span></td>
                            <td style="font-weight:500"><?= htmlspecialchars($b['judul']) ?></td>
                            <td><?= htmlspecialchars($b['penulis']) ?></td>
                            <td><?= $b['tahun'] ?></td>
                            <td><span class="badge-stok <?= $b['stok'] > 0 ? 'ada' : 'habis' ?>"><?= $b['stok'] ?> eks</span></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="text-center text-muted py-4" style="font-size:.85rem">Belum ada data buku.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
