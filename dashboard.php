<?php
/*
 * FILE    : dashboard.php
 * FUNGSI  : Router role — redirect ke folder admin/ atau member/
 */
session_start();

if (!isset($_SESSION['user_id'])) {
    if (isset($_SESSION['admin_login']) && $_SESSION['admin_login'] === true) {
        $_SESSION['user_id']  = $_SESSION['admin_id'] ?? 1;
        $_SESSION['username'] = $_SESSION['admin_username'] ?? 'admin';
        $_SESSION['role']     = 'admin';
    } else {
        header("Location: login.php?redirect=1");
        exit();
    }
}

$role = $_SESSION['role'] ?? 'user';

if ($role === 'admin') {
    header("Location: admin/dashboard.php");
} else {
    header("Location: member/dashboard.php");
}
exit();
?>
