<?php
/*
 * FILE    : member/loans/borrow.php
 * FUNGSI  : Handler proses peminjaman buku oleh user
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
if (!isset($_POST['submit'])) {
    header("Location: ../catalog.php");
    exit();
}

$conn = mysqli_connect("localhost", "root", "", "perpustakaan");
if (!$conn) {
    header("Location: ../catalog.php?error=sistem");
    exit();
}

$book_id = isset($_POST['book_id']) ? (int)$_POST['book_id'] : 0;
$user_id = (int)$_SESSION['user_id'];

if ($book_id <= 0) {
    header("Location: ../catalog.php?error=invalid");
    exit();
}

$cek_buku = mysqli_query($conn, "SELECT id, judul, stok FROM books WHERE id=$book_id LIMIT 1");
if (!$cek_buku || mysqli_num_rows($cek_buku) === 0) {
    header("Location: ../catalog.php?error=invalid");
    exit();
}

$buku = mysqli_fetch_assoc($cek_buku);
if ($buku['stok'] <= 0) {
    header("Location: ../catalog.php?error=stok_habis");
    exit();
}

$sql_insert = "INSERT INTO peminjaman (user_id, book_id, tanggal_pinjam, batas_kembali, status)
               VALUES ($user_id, $book_id, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 7 DAY), 'dipinjam')";
$insert = mysqli_query($conn, $sql_insert);

if (!$insert) {
    error_log("INSERT peminjaman gagal: " . mysqli_error($conn));
    header("Location: ../catalog.php?error=sistem");
    exit();
}

mysqli_query($conn, "UPDATE books SET stok = stok - 1 WHERE id=$book_id");

header("Location: my_loans.php?success=pinjam");
exit();
?>
