<?php
// ============================================
// FILE: config/koneksi.php
// FUNGSI: Menghubungkan PHP ke database MySQL
// Semua file yang butuh database wajib include file ini
// ============================================

$host     = "localhost";   // Alamat server database
$user     = "root";        // Username MySQL (default XAMPP: root)
$password = "";            // Password MySQL (default XAMPP: kosong)
$database = "perpustakaan"; // Nama database yang digunakan

// Membuat koneksi ke MySQL menggunakan mysqli
$conn = mysqli_connect($host, $user, $password, $database);

// Cek apakah koneksi berhasil
if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

// Set charset agar karakter Indonesia tampil benar
mysqli_set_charset($conn, "utf8");
