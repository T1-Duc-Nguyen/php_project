<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Kiểm tra đăng nhập
function is_logged_in() {
    return isset($_SESSION['user']['id']);
}

// Kiểm tra vai trò admin
function is_admin() {
    return isset($_SESSION['user']) && $_SESSION['user']['role_id'] == 1; // ID = 1 là admin
}

// Bảo vệ trang: bắt buộc đăng nhập
function require_login() {
    if (!is_logged_in()) {
        header("Location: ../../login.php");
        exit();
    }
}

// Bảo vệ trang chỉ dành cho admin
function require_admin() {
    if (!is_admin()) {
        echo "<script>alert('Chỉ admin được phép truy cập!'); window.location='../../index.php';</script>";
        exit();
    }
}
