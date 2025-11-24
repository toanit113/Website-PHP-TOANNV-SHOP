<?php
// FILE: process_reply.php
session_start();
// Chuyển hướng nếu không phải là phương thức POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: messages.php');
    exit;
}

// !!! QUAN TRỌNG: Include file kết nối DB !!!
include 'db_connect.php'; 
// include 'auth_check.php'; // Kiểm tra quyền admin

$admin_email = "toannvpd10793@gmail.com"; // <-- THAY THẾ bằng email Admin của bạn
$admin_name = $_SESSION['username'] ?? "Admin Support";

// Lấy dữ liệu từ form
$message_id = filter_input(INPUT_POST, 'message_id', FILTER_SANITIZE_NUMBER_INT);
$recipient_email = filter_input(INPUT_POST, 'recipient_email', FILTER_SANITIZE_EMAIL);
$reply_subject = filter_input(INPUT_POST, 'reply_subject', FILTER_SANITIZE_STRING);
$reply_content = filter_input(INPUT_POST, 'reply_content', FILTER_SANITIZE_STRING);

// Kiểm tra tính hợp lệ cơ bản
if (empty($message_id) || empty($recipient_email) || empty($reply_subject) || empty($reply_content)) {
    // Chuyển hướng về trang xem tin nhắn với thông báo lỗi
    header("Location: view_message.php?id=" . $message_id . "&error=missing_fields");
    exit;
}

// 1. GỬI EMAIL (PHẦN QUAN TRỌNG NHẤT)
$mail_sent_successfully = false;

// --- PHẦN NÀY YÊU CẦU CẤU HÌNH GỬI EMAIL THỰC TẾ ---
// KHUYẾN NGHỊ DÙNG PHPMailer cho chuyên nghiệp. 
// Ví dụ dùng hàm mail() cơ bản:
$headers = 'From: ' . $admin_name . ' <' . $admin_email . ">\r\n" .
           'Reply-To: ' . $admin_email . "\r\n" .
           'X-Mailer: PHP/' . phpversion();

// Dùng nl2br để nội dung phản hồi được định dạng đẹp hơn trong email
if (mail($recipient_email, $reply_subject, $reply_content, $headers)) {
    $mail_sent_successfully = true;
} else {
    // Thường do lỗi cấu hình máy chủ.
    $mail_sent_successfully = false;
}
// ----------------------------------------------------

if ($mail_sent_successfully && isset($conn) && $conn) {
    // 2. CẬP NHẬT TRẠNG THÁI ĐÃ PHẢN HỒI trong CSDL
    $stmt = $conn->prepare("UPDATE Messages SET Is_Replied = 1 WHERE Message_Id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $message_id);
        $stmt->execute();
        $stmt->close();
    }
    $conn->close();
    
    // Chuyển hướng về trang xem tin nhắn với thông báo thành công
    header("Location: view_message.php?id=" . $message_id . "&reply_status=success");
    exit;
} else {
    // Chuyển hướng về trang xem tin nhắn với thông báo lỗi
    header("Location: view_message.php?id=" . $message_id . "&error=mail_failed");
    exit;
}
?>