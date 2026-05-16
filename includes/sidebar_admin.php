<?php
/*
 * FILE    : includes/sidebar_admin.php
 * FUNGSI  : Sidebar admin dengan foto profil dinamis
 * CARA PAKAI:
 *   $sidebar_active = 'dashboard'; // dashboard|books|books_create|users|loans|profile
 *   $sidebar_base   = '../';       // path ke root dari file yang include
 *   include '../includes/sidebar_admin.php';
 */

// Ambil foto profil dari DB
$_s_conn = mysqli_connect("localhost", "root", "", "perpustakaan");
$_s_user = null;
if ($_s_conn) {
    $uid     = (int)$_SESSION['user_id'];
    $res     = mysqli_query($_s_conn, "SELECT foto_profil, nama_lengkap FROM users WHERE id=$uid LIMIT 1");
    if ($res) $_s_user = mysqli_fetch_assoc($res);
}

// Cek apakah file foto benar-benar ada di server
$_s_foto_url = '';
if (!empty($_s_user['foto_profil'])) {
    // Path absolut di server untuk cek keberadaan file
    $abs = str_replace('/', DIRECTORY_SEPARATOR,
        $_SERVER['DOCUMENT_ROOT'] . '/Sistem Perpustakaan Mini/' . $_s_user['foto_profil']
    );
    if (file_exists($abs)) {
        // URL relatif dari posisi file yang include sidebar ini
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
        <small>Panel Administrasi</small>
    </div>
    <div class="sidebar-nav">
        <div class="nav-label">Menu</div>
        <a href="<?= $sidebar_base ?>admin/dashboard.php"
           <?= ($sidebar_active??'')==='dashboard' ? 'class="active"' : '' ?>>
            <i class="bi bi-grid-1x2"></i> Dashboard
        </a>
        <a href="<?= $sidebar_base ?>admin/books/index.php"
           <?= in_array($sidebar_active??'',['books','books_create']) ? 'class="active"' : '' ?>>
            <i class="bi bi-journal-bookmark"></i> Data Buku
        </a>
        <a href="<?= $sidebar_base ?>admin/books/create.php"
           <?= ($sidebar_active??'')==='books_create' ? 'class="active"' : '' ?>>
            <i class="bi bi-plus-square"></i> Tambah Buku
        </a>
        <a href="<?= $sidebar_base ?>admin/users/index.php"
           <?= ($sidebar_active??'')==='users' ? 'class="active"' : '' ?>>
            <i class="bi bi-people"></i> Manajemen User
        </a>
        <a href="<?= $sidebar_base ?>admin/loans/index.php"
           <?= ($sidebar_active??'')==='loans' ? 'class="active"' : '' ?>>
            <i class="bi bi-clipboard-data"></i> Laporan Peminjaman
        </a>
        <a href="<?= $sidebar_base ?>admin/profile.php"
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
                <div class="avatar" style="width:32px;height:32px;background:#2563eb;border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-size:0.85rem;font-weight:600;flex-shrink:0">
                    <?= strtoupper(substr($_SESSION['username'], 0, 1)) ?>
                </div>
            <?php endif; ?>
            <div>
                <div class="user-name" style="font-size:0.85rem;color:white;font-weight:500"><?= $_s_nama ?></div>
                <span style="padding:2px 8px;border-radius:20px;font-size:0.72rem;font-weight:600;background:#eff6ff;color:#2563eb">Admin</span>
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
