<?php
/*
 * FILE    : member/loans/return.php
 * FUNGSI  : Handler proses pengembalian buku oleh user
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
    header("Location: my_loans.php");
    exit();
}

$conn    = mysqli_connect("localhost", "root", "", "perpustakaan");
$loan_id = isset($_POST['loan_id']) ? (int)$_POST['loan_id'] : 0;
$user_id = (int)$_SESSION['user_id'];

if ($loan_id <= 0) {
    header("Location: my_loans.php?error=invalid");
    exit();
}

$cek = mysqli_query($conn, "SELECT p.id, p.status, p.book_id, p.batas_kembali FROM peminjaman p WHERE p.id=$loan_id AND p.user_id=$user_id LIMIT 1");
if (!$cek || mysqli_num_rows($cek) === 0) {
    header("Location: my_loans.php?error=akses_ditolak");
    exit();
}

$pinjam = mysqli_fetch_assoc($cek);
if ($pinjam['status'] !== 'dipinjam') {
    header("Location: my_loans.php?error=sudah_kembali");
    exit();
}

$book_id = (int)$pinjam['book_id'];

// Hitung denda jika terlambat (Rp 1.000/hari)
$denda = 0;
if (!empty($pinjam['batas_kembali'])) {
    $hari_ini = new DateTime();
    $batas    = new DateTime($pinjam['batas_kembali']);
    if ($hari_ini > $batas) {
        $denda = $hari_ini->diff($batas)->days * 1000;
    }
}

$sql = "UPDATE peminjaman SET status='dikembalikan', tanggal_kembali=CURDATE(), denda=$denda WHERE id=$loan_id AND user_id=$user_id";
if (!mysqli_query($conn, $sql)) {
    error_log("UPDATE peminjaman gagal: " . mysqli_error($conn));
    header("Location: my_loans.php?error=sistem");
    exit();
}

mysqli_query($conn, "UPDATE books SET stok = stok + 1 WHERE id=$book_id");

header("Location: my_loans.php?success=kembali");
exit();
?>
