<?php
/*
 * ============================================================
 * FILE    : loans/my_loans.php
 * FUNGSI  : Daftar peminjaman milik user + deteksi keterlambatan
 *           - Tampilkan status terlambat jika melewati batas_kembali
 *           - Hitung denda otomatis (Rp 1.000/hari)
 * BNSP    : Mengimplementasikan User Interface,
 *           Menggunakan Struktur Data,
 *           Mengimplementasikan Pemrograman Terstruktur
 * ============================================================
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php?redirect=1");
    exit();
}

if ($_SESSION['role'] !== 'user') {
    header("Location: ../../admin/dashboard.php");
    exit();
}

$conn    = mysqli_connect("localhost", "root", "", "perpustakaan");
$user_id = (int)$_SESSION['user_id'];

// Query peminjaman milik user ini
$sql = "SELECT p.id, p.tanggal_pinjam, p.batas_kembali, p.tanggal_kembali,
               p.status, p.denda, b.judul, b.penulis, b.kode_buku
        FROM peminjaman p
        JOIN books b ON p.book_id = b.id
        WHERE p.user_id = $user_id
        ORDER BY p.tanggal_pinjam DESC";
$result = mysqli_query($conn, $sql);
$total  = mysqli_num_rows($result);

// Denda per hari keterlambatan
$DENDA_PER_HARI = 1000;

$username_aktif = htmlspecialchars($_SESSION['username']);
$sidebar_active = 'loans';
$sidebar_base   = '../../';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peminjaman Saya — Sistem Perpustakaan</title>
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
        .sidebar-footer .avatar { width:32px; height:32px; background:#16a34a; border-radius:50%; display:flex; align-items:center; justify-content:center; color:white; font-size:0.85rem; font-weight:600; flex-shrink:0; }
        .sidebar-footer .user-name { font-size:0.85rem; color:white; font-weight:500; }
        .sidebar-footer a.logout-btn { display:flex; align-items:center; gap:8px; padding:8px 12px; border-radius:8px; color:rgba(255,255,255,0.55); text-decoration:none; font-size:0.85rem; }
        .sidebar-footer a.logout-btn:hover { background:rgba(239,68,68,0.15); color:#f87171; }
        .main-content { margin-left:240px; padding:32px; }
        .page-header { margin-bottom:24px; }
        .page-header h4 { font-size:1.25rem; font-weight:700; color:#111827; margin:0; }
        .page-header p { font-size:0.85rem; color:#6b7280; margin:4px 0 0; }
        .table-card { background:white; border-radius:12px; border:1px solid #e5e7eb; overflow:hidden; }
        .table thead th { background:#f9fafb; font-size:0.75rem; text-transform:uppercase; letter-spacing:0.5px; color:#6b7280; font-weight:600; border-bottom:1px solid #e5e7eb; padding:12px 16px; }
        .table tbody td { font-size:0.88rem; color:#374151; padding:12px 16px; vertical-align:middle; border-bottom:1px solid #f3f4f6; }
        .table tbody tr:last-child td { border-bottom:none; }
        .table tbody tr.terlambat { background:#fff7ed; }
        .badge-status { padding:3px 10px; border-radius:20px; font-size:0.78rem; font-weight:600; }
        .badge-status.dipinjam     { background:#fffbeb; color:#d97706; }
        .badge-status.dikembalikan { background:#f0fdf4; color:#16a34a; }
        .badge-status.terlambat    { background:#fef2f2; color:#dc2626; }
        .btn-kembali { background:#dc2626; color:white; border:none; border-radius:7px; padding:5px 12px; font-size:0.82rem; font-weight:600; cursor:pointer; }
        .btn-kembali:hover { background:#b91c1c; }
        .denda-badge { background:#fef2f2; color:#dc2626; padding:2px 8px; border-radius:5px; font-size:0.78rem; font-weight:600; }
        .table-footer { padding:12px 20px; border-top:1px solid #f3f4f6; font-size:0.8rem; color:#9ca3af; }
        .alert-success { background:#f0fdf4; border:1px solid #bbf7d0; color:#15803d; border-radius:8px; font-size:0.88rem; padding:10px 16px; margin-bottom:16px; }
        .alert-warning { background:#fffbeb; border:1px solid #fde68a; color:#92400e; border-radius:8px; font-size:0.88rem; padding:10px 16px; margin-bottom:16px; }
        .role-badge { padding:2px 8px; border-radius:20px; font-size:0.72rem; font-weight:600; background:#f0fdf4; color:#16a34a; }
    </style>
</head>
<body>

<?php include '../../includes/sidebar_user.php'; ?>

<div class="main-content">

    <div class="page-header">
        <h4>Peminjaman Saya</h4>
        <p>Riwayat dan status peminjaman buku Anda</p>
    </div>

    <?php if (isset($_GET['success'])): ?>
        <?php $pesan = ['pinjam'=>'Buku berhasil dipinjam.','kembali'=>'Buku berhasil dikembalikan.']; ?>
        <div class="alert-success">
            <i class="bi bi-check-circle me-1"></i>
            <?= htmlspecialchars($pesan[$_GET['success']] ?? 'Operasi berhasil.') ?>
        </div>
    <?php endif; ?>

    <!-- Peringatan jika ada keterlambatan -->
    <?php
    // Cek apakah ada peminjaman yang terlambat
    $cek_terlambat = mysqli_query($conn,
        "SELECT COUNT(*) AS total FROM peminjaman
         WHERE user_id=$user_id AND status='dipinjam'
         AND batas_kembali < CURDATE()"
    );
    $jml_terlambat = mysqli_fetch_assoc($cek_terlambat)['total'];
    ?>
    <?php if ($jml_terlambat > 0): ?>
        <div class="alert-warning">
            <i class="bi bi-exclamation-triangle me-1"></i>
            <strong>Perhatian!</strong> Anda memiliki <strong><?= $jml_terlambat ?></strong>
            buku yang melewati batas pengembalian. Segera kembalikan untuk menghindari denda tambahan.
        </div>
    <?php endif; ?>

    <div class="table-card">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>Judul Buku</th>
                        <th width="12%">Tgl Pinjam</th>
                        <th width="12%">Batas Kembali</th>
                        <th width="12%">Tgl Kembali</th>
                        <th width="13%">Status</th>
                        <th width="12%">Denda</th>
                        <th width="12%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($total > 0): ?>
                        <?php while ($p = mysqli_fetch_assoc($result)): ?>
                            <?php
                            // Hitung keterlambatan
                            $terlambat   = false;
                            $hari_telat  = 0;
                            $denda_total = 0;

                            if ($p['status'] === 'dipinjam' && !empty($p['batas_kembali'])) {
                                $hari_ini    = new DateTime();
                                $batas       = new DateTime($p['batas_kembali']);
                                $selisih     = $hari_ini->diff($batas);

                                if ($hari_ini > $batas) {
                                    $terlambat  = true;
                                    $hari_telat = $selisih->days;
                                    $denda_total = $hari_telat * $DENDA_PER_HARI;
                                }
                            } elseif ($p['status'] === 'dikembalikan') {
                                $denda_total = $p['denda'];
                            }
                            ?>
                            <tr class="<?= $terlambat ? 'terlambat' : '' ?>">
                                <td style="font-weight:500"><?= htmlspecialchars($p['judul']) ?></td>
                                <td><?= $p['tanggal_pinjam'] ?></td>
                                <td>
                                    <?= $p['batas_kembali'] ?? '—' ?>
                                    <?php if ($terlambat): ?>
                                        <br><small style="color:#dc2626;font-weight:600">
                                            <?= $hari_telat ?> hari terlambat
                                        </small>
                                    <?php endif; ?>
                                </td>
                                <td><?= $p['tanggal_kembali'] ?? '<span style="color:#9ca3af">—</span>' ?></td>
                                <td>
                                    <?php if ($terlambat): ?>
                                        <span class="badge-status terlambat">Terlambat</span>
                                    <?php elseif ($p['status'] === 'dipinjam'): ?>
                                        <span class="badge-status dipinjam">Dipinjam</span>
                                    <?php else: ?>
                                        <span class="badge-status dikembalikan">Dikembalikan</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($denda_total > 0): ?>
                                        <span class="denda-badge">
                                            Rp <?= number_format($denda_total, 0, ',', '.') ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color:#9ca3af;font-size:0.78rem">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($p['status'] === 'dipinjam'): ?>
                                        <form method="POST" action="return.php" novalidate style="display:inline">
                                            <input type="hidden" name="loan_id" value="<?= $p['id'] ?>">
                                            <button type="submit" name="submit" value="1" class="btn-kembali"
                                                onclick="return confirm('Kembalikan buku ini?<?= $terlambat ? " Denda: Rp " . number_format($denda_total,0,",",".") : "" ?>')">
                                                Kembalikan
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span style="font-size:0.78rem;color:#9ca3af">Selesai</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5" style="font-size:0.88rem;">
                                Belum ada riwayat peminjaman. <a href="../catalog.php">Pinjam buku sekarang</a>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="table-footer">
            Total: <strong><?= $total ?></strong> transaksi &nbsp;|&nbsp;
            Denda: Rp 1.000 per hari keterlambatan
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
