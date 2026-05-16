<?php
/*
 * ============================================================
 * FILE    : catalog.php
 * FUNGSI  : Halaman katalog buku — dapat diakses semua user
 *           yang sudah login. User biasa dapat meminjam buku.
 * BNSP    : Mengimplementasikan User Interface,
 *           Menggunakan Struktur Data,
 *           Mengimplementasikan Pemrograman Terstruktur,
 *           Menggunakan Library atau Komponen Pre-existing
 * ============================================================
 */

session_start();

// --- Auth_Guard: pastikan user sudah login ---
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php?redirect=1");
    exit();
}

require_once "../config/koneksi.php";

// Ambil role user yang sedang login
$role    = $_SESSION['role'];
$user_id = (int)$_SESSION['user_id'];

// --- Fitur pencarian ---
// Ambil keyword dari URL (?search=...), bersihkan dengan trim()
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

if (!empty($search)) {
    // Escape keyword untuk mencegah SQL Injection
    $keyword = "%" . mysqli_real_escape_string($conn, $search) . "%";
    // Filter berdasarkan judul, penulis, atau kode_buku
    $result = mysqli_query($conn,
        "SELECT * FROM books
         WHERE judul LIKE '$keyword' OR penulis LIKE '$keyword' OR kode_buku LIKE '$keyword'
         ORDER BY judul ASC"
    );
} else {
    // Tampilkan semua buku jika tidak ada pencarian
    $result = mysqli_query($conn, "SELECT * FROM books ORDER BY judul ASC");
}

$total = mysqli_num_rows($result);

// Nama user aktif untuk ditampilkan di sidebar
$username_aktif = htmlspecialchars($_SESSION['username']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog Buku — Sistem Perpustakaan</title>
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
        .sidebar-footer .avatar { width:32px; height:32px; border-radius:50%; display:flex; align-items:center; justify-content:center; color:white; font-size:0.85rem; font-weight:600; flex-shrink:0; background:<?= $role === 'admin' ? '#2563eb' : '#16a34a' ?>; }
        .sidebar-footer .user-name { font-size:0.85rem; color:white; font-weight:500; }
        .sidebar-footer a.logout-btn { display:flex; align-items:center; gap:8px; padding:8px 12px; border-radius:8px; color:rgba(255,255,255,0.55); text-decoration:none; font-size:0.85rem; }
        .sidebar-footer a.logout-btn:hover { background:rgba(239,68,68,0.15); color:#f87171; }
        .main-content { margin-left:240px; padding:32px; }
        .page-header { margin-bottom:24px; }
        .page-header h4 { font-size:1.25rem; font-weight:700; color:#111827; margin:0; }
        .page-header p { font-size:0.85rem; color:#6b7280; margin:4px 0 0; }
        .search-card { background:white; border-radius:12px; border:1px solid #e5e7eb; padding:16px 20px; margin-bottom:16px; }
        .search-card .form-control { border:1.5px solid #e5e7eb; border-radius:8px; font-size:0.88rem; padding:9px 14px; }
        .search-card .form-control:focus { border-color:#2563eb; box-shadow:0 0 0 3px rgba(37,99,235,0.1); }
        .table-card { background:white; border-radius:12px; border:1px solid #e5e7eb; overflow:hidden; }
        .table thead th { background:#f9fafb; font-size:0.75rem; text-transform:uppercase; letter-spacing:0.5px; color:#6b7280; font-weight:600; border-bottom:1px solid #e5e7eb; padding:12px 16px; }
        .table tbody td { font-size:0.88rem; color:#374151; padding:12px 16px; vertical-align:middle; border-bottom:1px solid #f3f4f6; }
        .table tbody tr:last-child td { border-bottom:none; }
        .table tbody tr:hover { background:#fafafa; }
        .kode-badge { background:#f3f4f6; color:#374151; padding:2px 8px; border-radius:5px; font-size:0.78rem; font-family:monospace; }
        .badge-stok { padding:3px 10px; border-radius:20px; font-size:0.78rem; font-weight:600; }
        .badge-stok.ada   { background:#f0fdf4; color:#16a34a; }
        .badge-stok.habis { background:#fef2f2; color:#dc2626; }
        .btn-pinjam { background:#2563eb; color:white; border:none; border-radius:7px; padding:5px 14px; font-size:0.82rem; font-weight:600; cursor:pointer; transition:background 0.15s; }
        .btn-pinjam:hover { background:#1d4ed8; }
        .table-footer { padding:12px 20px; border-top:1px solid #f3f4f6; font-size:0.8rem; color:#9ca3af; }
        .role-badge-admin { padding:2px 8px; border-radius:20px; font-size:0.72rem; font-weight:600; background:#eff6ff; color:#2563eb; }
        .role-badge-user  { padding:2px 8px; border-radius:20px; font-size:0.72rem; font-weight:600; background:#f0fdf4; color:#16a34a; }
        .alert-success { background:#f0fdf4; border:1px solid #bbf7d0; color:#15803d; border-radius:8px; font-size:0.88rem; padding:10px 16px; }
        .alert-danger  { background:#fef2f2; border:1px solid #fecaca; color:#b91c1c; border-radius:8px; font-size:0.88rem; padding:10px 16px; }
    </style>
</head>
<body>

<!-- SIDEBAR -->
<?php
$sidebar_active = 'catalog';
$sidebar_base   = '../';
include '../includes/sidebar_user.php';
?>

<!-- KONTEN UTAMA -->
<div class="main-content">

    <div class="page-header">
        <h4>Katalog Buku</h4>
        <p>Temukan buku yang ingin Anda pinjam</p>
    </div>

    <!-- Alert sukses/error dari proses pinjam -->
    <?php if (isset($_GET['error']) && $_GET['error'] === 'stok_habis'): ?>
        <div class="alert-danger mb-3">
            <i class="bi bi-exclamation-circle me-1"></i>
            Stok buku habis, tidak dapat dipinjam.
        </div>
    <?php endif; ?>

    <!-- FORM PENCARIAN -->
    <div class="search-card">
        <form method="GET" action="catalog.php" novalidate>
            <div class="d-flex gap-2">
                <input type="text" class="form-control" name="search"
                    placeholder="Cari judul, penulis, atau kode buku..."
                    value="<?= htmlspecialchars($search) ?>">
                <button type="submit" class="btn btn-primary" style="border-radius:8px;font-size:0.85rem;padding:9px 18px;">
                    <i class="bi bi-search"></i> Cari
                </button>
                <?php if (!empty($search)): ?>
                    <a href="catalog.php" class="btn btn-secondary" style="border-radius:8px;font-size:0.85rem;padding:9px 16px;">
                        Reset
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- TABEL KATALOG BUKU -->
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
                        <th width="10%">Status</th>
                        <!-- Kolom Aksi hanya tampil untuk role 'user' -->
                        <?php if ($role === 'user'): ?>
                            <th width="10%">Aksi</th>
                        <?php endif; ?>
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
                                    <!-- Badge status stok: Tersedia (hijau) atau Habis (merah) -->
                                    <?php if ($b['stok'] > 0): ?>
                                        <span class="badge-stok ada">Tersedia</span>
                                    <?php else: ?>
                                        <span class="badge-stok habis">Habis</span>
                                    <?php endif; ?>
                                </td>
                                <!-- Tombol Pinjam: hanya untuk role 'user' DAN stok > 0 -->
                                <?php if ($role === 'user'): ?>
                                    <td>
                                        <?php if ($b['stok'] > 0): ?>
                                            <!-- Form POST ke loans/borrow.php dengan book_id -->
                                            <form method="POST" action="loans/borrow.php" novalidate style="display:inline">
                                                <input type="hidden" name="book_id" value="<?= $b['id'] ?>">
                                                <button type="submit" name="submit" value="1" class="btn-pinjam">
                                                    Pinjam
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span style="font-size:0.78rem;color:#9ca3af;">Tidak tersedia</span>
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="<?= $role === 'user' ? 8 : 7 ?>" class="text-center text-muted py-5" style="font-size:0.88rem;">
                                <?= !empty($search) ? 'Tidak ada buku yang cocok dengan pencarian.' : 'Belum ada data buku.' ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="table-footer">
            Menampilkan <strong><?= $total ?></strong> buku
            <?= !empty($search) ? 'untuk pencarian "<strong>' . htmlspecialchars($search) . '</strong>"' : '' ?>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
