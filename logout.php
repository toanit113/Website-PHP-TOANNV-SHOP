<?php
// Bắt đầu session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Hủy bỏ tất cả các biến session
$_SESSION = array();

// 2. Hủy session trên máy chủ
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
session_destroy();

// (Tùy chọn) Đặt thông báo thành công
$_SESSION['success_message'] = "Bạn đã đăng xuất thành công!";

// 3. Chuyển hướng về trang chủ
header("Location: index.php");
exit();
?>