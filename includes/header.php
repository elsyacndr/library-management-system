<?php
// ============================================
// FILE: includes/header.php
// FUNGSI: Bagian atas halaman (navbar + HTML head)
// Di-include di setiap halaman agar tampilan konsisten
// ============================================

// Cek apakah session sudah dimulai, kalau belum mulai session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Jika belum login, arahkan ke halaman login
if (!isset($_SESSION['admin_login'])) {
    header("Location: ../login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perpustakaan Mini</title>
    <!-- Bootstrap 5 CSS via CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons via CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        /* Warna sidebar/navbar kustom */
        .navbar-brand { font-weight: bold; }
        body { background-color: #f8f9fa; }
        .card { border-radius: 10px; }
    </style>
</head>
<body>

<!-- NAVBAR ATAS -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
        <!-- Logo / Nama Aplikasi -->
        <a class="navbar-brand" href="../dashboard.php">
            <i class="bi bi-book-half"></i> Perpustakaan Mini
        </a>

        <!-- Tombol toggle untuk mobile -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMenu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Menu navigasi -->
        <div class="collapse navbar-collapse" id="navbarMenu">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="../dashboard.php">
                        <i class="bi bi-speedometer2"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="../books/index.php">
                        <i class="bi bi-journal-bookmark"></i> Data Buku
                    </a>
                </li>
            </ul>

            <!-- Info user yang login + tombol logout -->
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <span class="navbar-text text-white me-3">
                        <i class="bi bi-person-circle"></i>
                        Halo, <?= htmlspecialchars($_SESSION['admin_username']) ?>
                    </span>
                </li>
                <li class="nav-item">
                    <a class="btn btn-outline-light btn-sm" href="../logout.php">
                        <i class="bi bi-box-arrow-right"></i> Logout
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- Konten halaman dimulai di sini -->
<div class="container mt-4">
