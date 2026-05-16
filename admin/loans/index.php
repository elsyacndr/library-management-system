<?php
/*
 * ============================================================
 * FILE    : loans/index.php
 * FUNGSI  : Halaman laporan semua transaksi peminjaman (admin)
 *           - Tampilkan semua peminjaman dengan JOIN user & buku
 *           - Filter berdasarkan status (dipinjam/dikembalikan)
 *           - Ringkasan statistik di atas tabel
 * BNSP    : Mengimplementasikan User Interface,
 *           Menggunakan Struktur Data,
 *           Mengimplementasikan Pemrograman Terstruktur
 * ============================================================
 */

session_start();

// --- Auth_Guard: pastikan user sudah login ---
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php?redirect=1");
    exit();
}

// --- Role_Guard: hanya admin yang boleh akses ---
if ($_SESSION['role'] !== 'admin') {
    header("Location: ../../member/dashboard.php");
    exit();
}

// --- Koneksi ke database ---
require_once "../../config/koneksi.php";

// --- Hitung statistik ringkasan ---
$r = mysqli_query($conn, "SELECT COUNT(*) AS total FROM peminjaman WHERE status = 'dipinjam'");
$total_aktif = mysqli_fetch_assoc($r)['total'];

$r = mysqli_query($conn, "SELECT COUNT(*) AS total FROM peminjaman WHERE status = 'dikembalikan'");
$total_selesai = mysqli_fetch_assoc($r)['total'];

// --- Filter status dari URL (?filter=dipinjam atau ?filter=dikembalikan) ---
$filter = isset($_GET['filter']) ? trim($_GET['filter']) : '';

// Validasi nilai filter agar hanya menerima nilai yang diizinkan
if (!in_array($filter, ['dipinjam', 'dikembalikan'])) {
    $filter = ''; // Tampilkan semua jika filter tidak valid
}

// --- Query laporan peminjaman dengan JOIN ---
$where = '';
if (!empty($filter)) {
    $filter_safe = mysqli_real_escape_string($conn, $filter);
    $where = "WHERE p.status = '$filter_safe'";
}

$sql = "SELECT p.id, p.tanggal_pinjam, p.batas_kembali, p.tanggal_kembali, p.status, p.denda,
               u.username, b.judul, b.kode_buku
        FROM peminjaman p
        JOIN users u ON p.user_id = u.id
        JOIN books b ON p.book_id = b.id
        $where
        ORDER BY p.tanggal_pinjam DESC";
$result = mysqli_query($conn, $sql);
$total  = mysqli_num_rows($result);

$username_aktif = htmlspecialchars($_SESSION['username']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Peminjaman — Sistem Perpustakaan</title>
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
        .sidebar-footer .avatar { width:32px; height:32px; background:#2563eb; border-radius:50%; display:flex; align-items:center; justify-content:center; color:white; font-size:0.85rem; font-weight:600; flex-shrink:0; }
        .sidebar-footer .user-name { font-size:0.85rem; color:white; font-weight:500; }
        .sidebar-footer a.logout-btn { display:flex; align-items:center; gap:8px; padding:8px 12px; border-radius:8px; color:rgba(255,255,255,0.55); text-decoration:none; font-size:0.85rem; }
        .sidebar-footer a.logout-btn:hover { background:rgba(239,68,68,0.15); color:#f87171; }
        .main-content { margin-left:240px; padding:32px; }
        .page-header { margin-bottom:24px; }
        .page-header h4 { font-size:1.25rem; font-weight:700; color:#111827; margin:0; }
        .page-header p { font-size:0.85rem; color:#6b7280; margin:4px 0 0; }
        .stat-card { background:white; border-radius:12px; padding:18px 22px; border:1px solid #e5e7eb; display:flex; align-items:center; gap:14px; }
        .stat-icon { width:42px; height:42px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:1.2rem; flex-shrink:0; }
        .stat-icon.amber  { background:#fffbeb; color:#d97706; }
        .stat-icon.green  { background:#f0fdf4; color:#16a34a; }
        .stat-value { font-size:1.4rem; font-weight:700; color:#111827; line-height:1; }
        .stat-label { font-size:0.78rem; color:#6b7280; margin-top:3px; }
        .filter-card { background:white; border-radius:12px; border:1px solid #e5e7eb; padding:14px 20px; margin-bottom:16px; display:flex; align-items:center; gap:10px; }
        .table-card { background:white; border-radius:12px; border:1px solid #e5e7eb; overflow:hidden; }
        .table thead th { background:#f9fafb; font-size:0.75rem; text-transform:uppercase; letter-spacing:0.5px; color:#6b7280; font-weight:600; border-bottom:1px solid #e5e7eb; padding:12px 16px; }
        .table tbody td { font-size:0.88rem; color:#374151; padding:12px 16px; vertical-align:middle; border-bottom:1px solid #f3f4f6; }
        .table tbody tr:last-child td { border-bottom:none; }
        .badge-status { padding:3px 10px; border-radius:20px; font-size:0.78rem; font-weight:600; }
        .badge-status.dipinjam    { background:#fffbeb; color:#d97706; }
        .badge-status.dikembalikan { background:#f0fdf4; color:#16a34a; }
        .kode-badge { background:#f3f4f6; color:#374151; padding:2px 8px; border-radius:5px; font-size:0.78rem; font-family:monospace; }
        .table-footer { padding:12px 20px; border-top:1px solid #f3f4f6; font-size:0.8rem; color:#9ca3af; }
        .role-badge { padding:2px 8px; border-radius:20px; font-size:0.72rem; font-weight:600; background:#eff6ff; color:#2563eb; }
    </style>
</head>
<body>

<!-- SIDEBAR ADMIN -->
<?php $sidebar_active='loans'; $sidebar_base='../../'; include '../../includes/sidebar_admin.php'; ?>

<!-- KONTEN UTAMA -->
<div class="main-content">

    <div class="page-header">
        <h4>Laporan Peminjaman</h4>
        <p>Semua transaksi peminjaman buku di perpustakaan</p>
    </div>

    <!-- RINGKASAN STATISTIK -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon amber"><i class="bi bi-book"></i></div>
                <div>
                    <div class="stat-value"><?= $total_aktif ?></div>
                    <div class="stat-label">Sedang Dipinjam</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon green"><i class="bi bi-check-circle"></i></div>
                <div>
                    <div class="stat-value"><?= $total_selesai ?></div>
                    <div class="stat-label">Sudah Dikembalikan</div>
                </div>
            </div>
        </div>
    </div>

    <!-- FILTER STATUS -->
    <div class="filter-card">
        <span style="font-size:0.85rem;color:#374151;font-weight:600;">Filter:</span>
        <a href="index.php"
           class="btn btn-sm <?= empty($filter) ? 'btn-primary' : 'btn-outline-secondary' ?>"
           style="border-radius:7px;font-size:0.82rem;">
            Semua
        </a>
        <a href="index.php?filter=dipinjam"
           class="btn btn-sm <?= $filter === 'dipinjam' ? 'btn-warning' : 'btn-outline-secondary' ?>"
           style="border-radius:7px;font-size:0.82rem;">
            Dipinjam
        </a>
        <a href="index.php?filter=dikembalikan"
           class="btn btn-sm <?= $filter === 'dikembalikan' ? 'btn-success' : 'btn-outline-secondary' ?>"
           style="border-radius:7px;font-size:0.82rem;">
            Dikembalikan
        </a>
    </div>

    <!-- TABEL LAPORAN -->
    <div class="table-card">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th width="4%">No</th>
                        <th>Peminjam</th>
                        <th>Judul Buku</th>
                        <th width="11%">Tgl Pinjam</th>
                        <th width="11%">Batas Kembali</th>
                        <th width="11%">Tgl Kembali</th>
                        <th width="12%">Status</th>
                        <th width="10%">Denda</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($total > 0): ?>
                        <?php $no = 1; while ($p = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td style="color:#9ca3af"><?= $no++ ?></td>
                                <td style="font-weight:500"><?= htmlspecialchars($p['username']) ?></td>
                                <td>
                                    <?= htmlspecialchars($p['judul']) ?>
                                    <br><span class="kode-badge"><?= htmlspecialchars($p['kode_buku']) ?></span>
                                </td>
                                <td><?= $p['tanggal_pinjam'] ?></td>
                                <td>
                                    <?= $p['batas_kembali'] ?? '—' ?>
                                    <?php
                                    // Tandai jika terlambat
                                    if ($p['status'] === 'dipinjam' && !empty($p['batas_kembali'])) {
                                        $hari_ini = new DateTime();
                                        $batas    = new DateTime($p['batas_kembali']);
                                        if ($hari_ini > $batas) {
                                            $telat = $hari_ini->diff($batas)->days;
                                            echo "<br><small style='color:#dc2626;font-weight:600'>$telat hari terlambat</small>";
                                        }
                                    }
                                    ?>
                                </td>
                                <td><?= $p['tanggal_kembali'] ?? '<span style="color:#9ca3af">—</span>' ?></td>
                                <td>
                                    <span class="badge-status <?= $p['status'] ?>">
                                        <?= $p['status'] === 'dipinjam' ? 'Dipinjam' : 'Dikembalikan' ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($p['denda'] > 0): ?>
                                        <span style="color:#dc2626;font-weight:600;font-size:0.82rem">
                                            Rp <?= number_format($p['denda'], 0, ',', '.') ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color:#9ca3af;font-size:0.78rem">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5" style="font-size:0.88rem;">
                                Tidak ada data peminjaman<?= !empty($filter) ? ' dengan status "' . htmlspecialchars($filter) . '"' : '' ?>.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="table-footer">
            Menampilkan <strong><?= $total ?></strong> transaksi
            <?= !empty($filter) ? '(filter: <strong>' . htmlspecialchars($filter) . '</strong>)' : '' ?>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
