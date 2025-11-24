<?php
// Thiết lập thông tin kết nối CSDL
$servername = "localhost";
$username = "root"; // Thay bằng username CSDL của bạn trên hosting
$password = ""; // Thay bằng mật khẩu CSDL của bạn trên hosting
$dbname = "website_gaming_db"; // Tên CSDL của bạn

// Tạo kết nối
$conn = new mysqli($servername, $username, $password, $dbname);

// Kiểm tra kết nối
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Thiết lập mã hóa UTF-8
$conn->set_charset("utf8");

// Hàm bắt đầu session an toàn
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>