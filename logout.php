<?php
// ============================================
// FILE: logout.php
// FUNGSI: Menghapus session dan keluar dari sistem
// ALUR:
//   1. User klik tombol Logout
//   2. File ini dijalankan
//   3. Session dihapus semua
//   4. User diarahkan ke halaman login
// ============================================

session_start(); // Mulai session agar bisa dihapus

// Hapus semua data session yang tersimpan
session_unset();

// Hancurkan session sepenuhnya
session_destroy();

// Arahkan kembali ke halaman login
header("Location: login.php");
exit();
?>
