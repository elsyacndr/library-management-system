<?php
/*
 * ============================================================
 * FILE    : users/index.php
 * FUNGSI  : Halaman manajemen user untuk admin
 *           - Tampilkan semua user terdaftar
 *           - Tombol hapus hanya untuk role 'user' (bukan admin)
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

require_once "../../config/koneksi.php";

// Query semua user dengan jumlah peminjaman aktif per user
// Subquery menghitung peminjaman aktif (status = 'dipinjam') untuk setiap user
$sql = "SELECT u.id, u.username, u.role, u.nama_lengkap,
               (SELECT COUNT(*) FROM peminjaman p
                WHERE p.user_id = u.id AND p.status = 'dipinjam') AS pinjam_aktif
        FROM users u
        ORDER BY u.role ASC, u.username ASC";
$result     = mysqli_query($conn, $sql);
$total_user = mysqli_num_rows($result);

$username_aktif = htmlspecialchars($_SESSION['username']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen User — Sistem Perpustakaan</title>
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
        .page-header { margin-bottom:24px; display:flex; justify-content:space-between; align-items:flex-start; }
        .page-header h4 { font-size:1.25rem; font-weight:700; color:#111827; margin:0; }
        .page-header p { font-size:0.85rem; color:#6b7280; margin:4px 0 0; }
        .table-card { background:white; border-radius:12px; border:1px solid #e5e7eb; overflow:hidden; }
        .table thead th { background:#f9fafb; font-size:0.75rem; text-transform:uppercase; letter-spacing:0.5px; color:#6b7280; font-weight:600; border-bottom:1px solid #e5e7eb; padding:12px 16px; }
        .table tbody td { font-size:0.88rem; color:#374151; padding:12px 16px; vertical-align:middle; border-bottom:1px solid #f3f4f6; }
        .table tbody tr:last-child td { border-bottom:none; }
        .table tbody tr:hover { background:#fafafa; }
        .role-badge-admin { padding:3px 10px; border-radius:20px; font-size:0.78rem; font-weight:600; background:#eff6ff; color:#2563eb; }
        .role-badge-user  { padding:3px 10px; border-radius:20px; font-size:0.78rem; font-weight:600; background:#f0fdf4; color:#16a34a; }
        .role-badge       { padding:2px 8px; border-radius:20px; font-size:0.72rem; font-weight:600; background:#eff6ff; color:#2563eb; }
        .btn-hapus { background:#fef2f2; color:#dc2626; border:none; border-radius:7px; padding:5px 12px; font-size:0.82rem; font-weight:600; cursor:pointer; transition:background 0.15s; text-decoration:none; display:inline-block; }
        .btn-hapus:hover { background:#fee2e2; color:#b91c1c; }
        .table-footer { padding:12px 20px; border-top:1px solid #f3f4f6; font-size:0.8rem; color:#9ca3af; }
        .alert-success { background:#f0fdf4; border:1px solid #bbf7d0; color:#15803d; border-radius:8px; font-size:0.88rem; padding:10px 16px; margin-bottom:16px; }
        .alert-danger  { background:#fef2f2; border:1px solid #fecaca; color:#b91c1c; border-radius:8px; font-size:0.88rem; padding:10px 16px; margin-bottom:16px; }
    </style>
</head>
<body>

<!-- SIDEBAR ADMIN -->
<?php $sidebar_active='users'; $sidebar_base='../../'; include '../../includes/sidebar_admin.php'; ?>

<!-- KONTEN UTAMA -->
<div class="main-content">

    <div class="page-header">
        <div>
            <h4>Manajemen User</h4>
            <p>Total <strong><?= $total_user ?></strong> user terdaftar di sistem</p>
        </div>
    </div>

    <!-- Alert sukses/error -->
    <?php if (isset($_GET['success']) && $_GET['success'] === 'hapus'): ?>
        <div class="alert-success">
            <i class="bi bi-check-circle me-1"></i> User berhasil dihapus.
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <div class="alert-danger">
            <i class="bi bi-exclamation-circle me-1"></i>
            <?php
            $err_msg = [
                'hapus'       => 'Gagal menghapus user.',
                'admin_hapus' => 'Akun admin tidak dapat dihapus.',
            ];
            echo $err_msg[$_GET['error']] ?? 'Terjadi kesalahan.';
            ?>
        </div>
    <?php endif; ?>

    <!-- TABEL USER -->
    <div class="table-card">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th width="5%">ID</th>
                        <th>Username</th>
                        <th>Nama Lengkap</th>
                        <th width="10%">Role</th>
                        <th width="15%">Pinjaman Aktif</th>
                        <th width="10%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($total_user > 0): ?>
                        <?php while ($u = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td style="color:#9ca3af"><?= $u['id'] ?></td>
                                <td style="font-weight:500"><?= htmlspecialchars($u['username']) ?></td>
                                <td><?= $u['nama_lengkap'] ? htmlspecialchars($u['nama_lengkap']) : '<span style="color:#9ca3af">—</span>' ?></td>
                                <td>
                                    <!-- Badge role berbeda warna untuk admin dan user -->
                                    <?php if ($u['role'] === 'admin'): ?>
                                        <span class="role-badge-admin">Admin</span>
                                    <?php else: ?>
                                        <span class="role-badge-user">User</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($u['pinjam_aktif'] > 0): ?>
                                        <span style="color:#d97706;font-weight:600"><?= $u['pinjam_aktif'] ?> buku</span>
                                    <?php else: ?>
                                        <span style="color:#9ca3af">Tidak ada</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($u['role'] !== 'admin'): ?>
                                        <!-- Tombol hapus hanya untuk role 'user', bukan admin -->
        <a href="delete.php?id=<?= $u['id'] ?>"
                                           class="btn-hapus"
                                           onclick="return confirm('Hapus user <?= htmlspecialchars($u['username']) ?>? Semua data peminjaman terkait juga akan dihapus.')">
                                            <i class="bi bi-trash"></i> Hapus
                                        </a>
                                    <?php else: ?>
                                        <!-- Admin tidak bisa dihapus -->
                                        <span style="font-size:0.78rem;color:#9ca3af;">Dilindungi</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4" style="font-size:0.85rem;">
                                Belum ada user terdaftar.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="table-footer">
            Total: <strong><?= $total_user ?></strong> user terdaftar
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
