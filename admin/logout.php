<?php
// FILE: logout.php
session_start();

// Hủy tất cả các biến session
$_SESSION = array();

// Nếu muốn hủy session, cũng cần hủy cookie session.
// Lưu ý: Việc này sẽ hủy session, không chỉ các dữ liệu session!
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Hủy session
session_destroy();

// Chuyển hướng người dùng đến trang chủ index.html (đã thay đổi)
// Giả định file này nằm trong thư mục admin/, nên cần dùng ../ để ra ngoài.
header("Location: ../index.php");
exit();
?>