<?php
// ===============================================
// PASSWORD HANDLER - reset_password_handler.php
// ===============================================

// BẢO VỆ SESSION VÀ KẾT NỐI DB
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Kiểm tra phương thức POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: change_password.php');
    exit;
}

// 1. Kiểm tra trạng thái đăng nhập và lấy ID người dùng
// Căn cứ vào user_profile.php, chúng ta cần 'loggedin' và 'user_id'
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || !isset($_SESSION['user_id'])) { 
    $_SESSION['message'] = "❌ Bạn cần đăng nhập để thực hiện chức năng này.";
    header('Location: login.php');
    exit;
}

// === CẤU HÌNH HỆ THỐNG DỰA TRÊN CSDL CỦA BẠN ===
include '../db_connect.php'; 
$user_id = $_SESSION['user_id'];
$table_name = 'Users'; // Tên bảng người dùng theo user_profile.php
// =======================================================


// Lấy dữ liệu từ form
$current_password = $_POST['current_password'] ?? '';
$new_password = $_POST['new_password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';


// 2. Kiểm tra dữ liệu đầu vào
if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
    $_SESSION['message'] = "❌ Vui lòng điền đầy đủ các trường.";
    header('Location: forgot_password.php');
    exit;
}

if ($new_password !== $confirm_password) {
    $_SESSION['message'] = "❌ Mật khẩu mới và xác nhận mật khẩu không khớp.";
    header('Location: forgot_password.php');
    exit;
}

if (strlen($new_password) < 6) {
    $_SESSION['message'] = "❌ Mật khẩu mới phải chứa ít nhất 6 ký tự.";
    header('Location: forgot_password.php');
    exit;
}


// 3. Xác thực mật khẩu cũ và Cập nhật mật khẩu mới
try {
    // 3.1. Lấy mật khẩu HASH hiện tại từ CSDL
    // **Đảm bảo cột mật khẩu trong bảng Users có tên là 'password'**
    $sql_fetch = "SELECT password FROM {$table_name} WHERE User_Id = ?";
    $stmt_fetch = $conn->prepare($sql_fetch);
    $stmt_fetch->bind_param("i", $user_id);
    $stmt_fetch->execute();
    $result = $stmt_fetch->get_result();
    $user = $result->fetch_assoc();
    $stmt_fetch->close();

    if (!$user) {
        $_SESSION['message'] = "❌ Lỗi bảo mật: Không tìm thấy người dùng.";
        header('Location: forgot_password.php');
        exit;
    }

    $hashed_password = $user['password'];

    // 3.2. So sánh mật khẩu hiện tại (RẤT QUAN TRỌNG: Mật khẩu phải được HASH)
    if (!password_verify($current_password, $hashed_password)) {
        $_SESSION['message'] = "❌ Mật khẩu hiện tại không đúng.";
        header('Location: forgot_password.php');
        exit;
    }

    // 3.3. Hash mật khẩu mới và Cập nhật vào CSDL
    $new_hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    
    // **Đảm bảo cột mật khẩu trong bảng Users có tên là 'password'**
    $sql_update = "UPDATE {$table_name} SET password = ? WHERE User_Id = ?";
    $stmt_update = $conn->prepare($sql_update);
    $stmt_update->bind_param("si", $new_hashed_password, $user_id);
    
    if ($stmt_update->execute()) {
        $_SESSION['message'] = "✅ Đổi mật khẩu thành công!";
    } else {
        $_SESSION['message'] = "❌ Lỗi SQL: Không thể cập nhật mật khẩu. Lỗi: " . $conn->error;
    }
    
    $stmt_update->close();

} catch (\Exception $e) {
    $_SESSION['message'] = "❌ Đã xảy ra lỗi hệ thống: " . $e->getMessage();
} finally {
    if (isset($conn)) {
        $conn->close();
    }
    // Chuyển hướng về trang giao diện để hiển thị kết quả
    header('Location: forgot_password.php');
    exit;
}
?>