<?php
/*
 * FILE    : admin/books/delete.php
 * FUNGSI  : Proses hapus buku (admin only)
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
$id   = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) { header("Location: index.php"); exit(); }

$result = mysqli_query($conn, "DELETE FROM books WHERE id=$id");

if ($result && mysqli_affected_rows($conn) > 0) {
    header("Location: index.php?success=hapus");
} else {
    header("Location: index.php?error=hapus");
}
exit();
?>
