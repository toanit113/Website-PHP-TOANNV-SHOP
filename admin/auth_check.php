<?php
// === KIỂM TRA PHÂN QUYỀN ADMIN ===

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Giả định: Role_Id = 1 là Admin
$ADMIN_ROLE_ID = 1; 

// 1. Kiểm tra đã đăng nhập chưa
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    $_SESSION['error_message'] = "Vui lòng đăng nhập để truy cập khu vực quản trị.";
    header('Location: ../login.php'); // Chuyển hướng về trang đăng nhập công cộng
    exit();
}

// 2. Kiểm tra vai trò (Role_Id)
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != $ADMIN_ROLE_ID) {
    $_SESSION['error_message'] = "Bạn không có quyền truy cập vào khu vực này.";
    header('Location: ../index.php'); // Chuyển hướng về trang chủ
    exit();
}

// Nếu qua được cả hai bước, người dùng là Admin và được phép tiếp tục.

// Bạn có thể thêm các file cần thiết (như db_connect) vào đây để tiện sử dụng
include '../db_connect.php'; 
?>