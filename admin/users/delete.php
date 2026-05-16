<?php
/*
 * FILE    : admin/users/delete.php
 * FUNGSI  : Handler hapus user dan peminjaman terkait (admin only)
 */
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php?redirect=1");
    exit();
}
if ($_SESSION['role'] !== 'admin') {
    header("Location: ../../member/dashboard.php");
    exit();
}

$conn = mysqli_connect("localhost", "root", "", "perpustakaan");
if (!$conn) {
    header("Location: index.php?error=sistem");
    exit();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { header("Location: index.php?error=invalid"); exit(); }

$cek = mysqli_query($conn, "SELECT id, username, role FROM users WHERE id=$id LIMIT 1");
if (!$cek || mysqli_num_rows($cek) === 0) { header("Location: index.php?error=hapus"); exit(); }

$user = mysqli_fetch_assoc($cek);
if ($user['role'] === 'admin') { header("Location: index.php?error=admin_hapus"); exit(); }

mysqli_query($conn, "DELETE FROM peminjaman WHERE user_id=$id");
$del = mysqli_query($conn, "DELETE FROM users WHERE id=$id");

if ($del) {
    header("Location: index.php?success=hapus");
} else {
    header("Location: index.php?error=hapus");
}
exit();
?>
