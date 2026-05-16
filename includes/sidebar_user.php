<?php
/*
 * FILE    : includes/sidebar_user.php
 * FUNGSI  : Sidebar user/member dengan foto profil dinamis
 * CARA PAKAI:
 *   $sidebar_active = 'dashboard'; // dashboard|catalog|loans|profile
 *   $sidebar_base   = '../';       // path ke root dari file yang include
 *   include '../includes/sidebar_user.php';
 */

$_s_conn = mysqli_connect("localhost", "root", "", "perpustakaan");
$_s_user = null;
if ($_s_conn) {
    $uid     = (int)$_SESSION['user_id'];
    $res     = mysqli_query($_s_conn, "SELECT foto_profil, nama_lengkap FROM users WHERE id=$uid LIMIT 1");
    if ($res) $_s_user = mysqli_fetch_assoc($res);
}

$_s_foto_url = '';
if (!empty($_s_user['foto_profil'])) {
    $abs = str_replace('/', DIRECTORY_SEPARATOR,
        $_SERVER['DOCUMENT_ROOT'] . '/Sistem Perpustakaan Mini/' . $_s_user['foto_profil']
    );
    if (file_exists($abs)) {
        $_s_foto_url = $sidebar_base . $_s_user['foto_profil'];
    }
}

$_s_nama = !empty($_s_user['nama_lengkap'])
    ? htmlspecialchars($_s_user['nama_lengkap'])
    : htmlspecialchars($_SESSION['username']);
?>
<div class="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon"><i class="bi bi-journal-text"></i></div>
        <h6>Sistem Perpustakaan</h6>
        <small>Portal Anggota</small>
    </div>
    <div class="sidebar-nav">
        <div class="nav-label">Menu</div>
        <a href="<?= $sidebar_base ?>member/dashboard.php"
           <?= ($sidebar_active??'')==='dashboard' ? 'class="active"' : '' ?>>
            <i class="bi bi-grid-1x2"></i> Dashboard
        </a>
        <a href="<?= $sidebar_base ?>member/catalog.php"
           <?= ($sidebar_active??'')==='catalog' ? 'class="active"' : '' ?>>
            <i class="bi bi-search"></i> Katalog Buku
        </a>
        <a href="<?= $sidebar_base ?>member/loans/my_loans.php"
           <?= ($sidebar_active??'')==='loans' ? 'class="active"' : '' ?>>
            <i class="bi bi-bookmark-check"></i> Peminjaman Saya
        </a>
        <a href="<?= $sidebar_base ?>member/profile.php"
           <?= ($sidebar_active??'')==='profile' ? 'class="active"' : '' ?>>
            <i class="bi bi-person-circle"></i> Edit Profil
        </a>
    </div>
    <div class="sidebar-footer">
        <div class="user-info">
            <?php if (!empty($_s_foto_url)): ?>
                <img src="<?= htmlspecialchars($_s_foto_url) ?>"
                     alt="Foto"
                     style="width:32px;height:32px;border-radius:50%;object-fit:cover;flex-shrink:0;border:2px solid rgba(255,255,255,0.3)">
            <?php else: ?>
                <div style="width:32px;height:32px;background:#16a34a;border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-size:0.85rem;font-weight:600;flex-shrink:0">
                    <?= strtoupper(substr($_SESSION['username'], 0, 1)) ?>
                </div>
            <?php endif; ?>
            <div>
                <div style="font-size:0.85rem;color:white;font-weight:500"><?= $_s_nama ?></div>
                <span style="padding:2px 8px;border-radius:20px;font-size:0.72rem;font-weight:600;background:#f0fdf4;color:#16a34a">User</span>
            </div>
        </div>
        <a href="<?= $sidebar_base ?>logout.php"
           style="display:flex;align-items:center;gap:8px;padding:8px 12px;border-radius:8px;color:rgba(255,255,255,0.55);text-decoration:none;font-size:0.85rem"
           onmouseover="this.style.background='rgba(239,68,68,0.15)';this.style.color='#f87171'"
           onmouseout="this.style.background='';this.style.color='rgba(255,255,255,0.55)'">
            <i class="bi bi-box-arrow-left"></i> Keluar
        </a>
    </div>
</div>
