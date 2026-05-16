<?php
/*
 * ============================================================
 * FILE    : dashboard_user.php
 * FUNGSI  : Halaman utama untuk user biasa — menampilkan
 *           ringkasan peminjaman aktif milik user yang login
 * BNSP    : Mengimplementasikan User Interface,
 *           Menggunakan Struktur Data,
 *           Mengimplementasikan Pemrograman Terstruktur
 * ============================================================
 */

session_start();

// --- Auth_Guard: pastikan user sudah login ---
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php?redirect=1");
    exit();
}

// --- Role_Guard: halaman ini hanya untuk role 'user' ---
if ($_SESSION['role'] !== 'user') {
    header("Location: ../admin/dashboard.php");
    exit();
}

require_once "../config/koneksi.php";

// ID user yang sedang login (dari session)
$user_id = (int)$_SESSION['user_id'];

// Query peminjaman aktif milik user ini
// JOIN dengan tabel books untuk mendapatkan judul dan penulis
$sql = "SELECT p.id, p.tanggal_pinjam, b.judul, b.penulis
        FROM peminjaman p
        JOIN books b ON p.book_id = b.id
        WHERE p.user_id = $user_id AND p.status = 'dipinjam'
        ORDER BY p.tanggal_pinjam DESC";
$result_pinjam = mysqli_query($conn, $sql);
$total_pinjam  = mysqli_num_rows($result_pinjam);

$username_aktif = htmlspecialchars($_SESSION['username']);

// Sidebar config
$sidebar_active = 'dashboard';
$sidebar_base   = '../';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Sistem Perpustakaan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: #f0f2f5; font-family: 'Segoe UI', sans-serif; }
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
        .sidebar-nav a i { font-size:1rem; }
        .sidebar-footer { padding:16px 12px; border-top:1px solid rgba(255,255,255,0.08); }
        .sidebar-footer .user-info { display:flex; align-items:center; gap:10px; padding:8px; margin-bottom:8px; }
        .sidebar-footer .avatar { width:32px; height:32px; background:#16a34a; border-radius:50%; display:flex; align-items:center; justify-content:center; color:white; font-size:0.85rem; font-weight:600; flex-shrink:0; }
        .sidebar-footer .user-name { font-size:0.85rem; color:white; font-weight:500; }
        .sidebar-footer a.logout-btn { display:flex; align-items:center; gap:8px; padding:8px 12px; border-radius:8px; color:rgba(255,255,255,0.55); text-decoration:none; font-size:0.85rem; }
        .sidebar-footer a.logout-btn:hover { background:rgba(239,68,68,0.15); color:#f87171; }
        .main-content { margin-left:240px; padding:32px; }
        .page-header { margin-bottom:28px; }
        .page-header h4 { font-size:1.25rem; font-weight:700; color:#111827; margin:0; }
        .page-header p { font-size:0.85rem; color:#6b7280; margin:4px 0 0; }
        .stat-card { background:white; border-radius:12px; padding:22px 24px; border:1px solid #e5e7eb; display:flex; align-items:center; gap:16px; }
        .stat-icon { width:48px; height:48px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:1.3rem; flex-shrink:0; }
        .stat-icon.green { background:#f0fdf4; color:#16a34a; }
        .stat-value { font-size:1.6rem; font-weight:700; color:#111827; line-height:1; }
        .stat-label { font-size:0.8rem; color:#6b7280; margin-top:4px; }
        .table-card { background:white; border-radius:12px; border:1px solid #e5e7eb; overflow:hidden; }
        .table-card-header { padding:18px 24px; border-bottom:1px solid #f3f4f6; display:flex; justify-content:space-between; align-items:center; }
        .table-card-header h6 { font-size:0.92rem; font-weight:600; color:#111827; margin:0; }
        .table thead th { background:#f9fafb; font-size:0.75rem; text-transform:uppercase; letter-spacing:0.5px; color:#6b7280; font-weight:600; border-bottom:1px solid #e5e7eb; padding:12px 16px; }
        .table tbody td { font-size:0.88rem; color:#374151; padding:12px 16px; vertical-align:middle; border-bottom:1px solid #f3f4f6; }
        .table tbody tr:last-child td { border-bottom:none; }
        .role-badge { padding:2px 8px; border-radius:20px; font-size:0.72rem; font-weight:600; background:#f0fdf4; color:#16a34a; }
    </style>
</head>
<body>

<?php include '../includes/sidebar_user.php'; ?>

<!-- KONTEN UTAMA -->
<div class="main-content">

    <div class="page-header">
        <h4>Dashboard</h4>
        <p>Selamat datang, <?= $username_aktif ?>. Berikut ringkasan peminjaman Anda.</p>
    </div>

    <!-- STAT CARD: peminjaman aktif -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-icon green"><i class="bi bi-book"></i></div>
                <div>
                    <div class="stat-value"><?= $total_pinjam ?></div>
                    <div class="stat-label">Buku Sedang Dipinjam</div>
                </div>
            </div>
        </div>
        <div class="col-md-8 d-flex align-items-center">
            <div>
                <p class="mb-1" style="font-size:0.9rem;color:#374151;">Ingin meminjam buku baru?</p>
                <a href="catalog.php" class="btn btn-primary btn-sm" style="border-radius:8px;font-size:0.85rem;">
                    <i class="bi bi-search"></i> Lihat Katalog Buku
                </a>
            </div>
        </div>
    </div>

    <!-- TABEL BUKU YANG SEDANG DIPINJAM -->
    <div class="table-card">
        <div class="table-card-header">
            <h6>Buku yang Sedang Dipinjam</h6>
            <a href="loans/my_loans.php" class="btn btn-sm btn-outline-primary" style="font-size:0.8rem;border-radius:7px;">
                Lihat Semua
            </a>
        </div>
        <div class="table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>Judul Buku</th>
                        <th>Penulis</th>
                        <th>Tanggal Pinjam</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($total_pinjam > 0): ?>
                        <?php while ($p = mysqli_fetch_assoc($result_pinjam)): ?>
                            <tr>
                                <td style="font-weight:500"><?= htmlspecialchars($p['judul']) ?></td>
                                <td><?= htmlspecialchars($p['penulis']) ?></td>
                                <td><?= $p['tanggal_pinjam'] ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted py-4" style="font-size:0.85rem;">
                                Anda belum meminjam buku. <a href="catalog.php">Lihat katalog</a>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
