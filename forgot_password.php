<?php
// ===============================================
// CHANGE PASSWORD PAGE - change_password.php
// ===============================================

// BẢO VỆ SESSION VÀ KẾT NỐI DB (Không cần kết nối DB ở đây)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// KIỂM TRA ĐĂNG NHẬP (Dùng biến session từ user_profile.php)
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login.php");
    exit;
}

$page_title = "Đổi Mật Khẩu";
$message = ''; // Biến để hiển thị thông báo thành công/thất bại

// Lấy thông báo từ file xử lý sau khi POST
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
}

?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <style>
        /* CSS tương tự như các file trước để giữ đồng bộ */
        body { font-family: Arial, sans-serif; background-color: #121212; color: #f1f1f1; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .form-container { background: #1e1e1e; padding: 30px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.5); width: 380px; }
        h2 { text-align: center; color: #ff4d4d; margin-bottom: 25px; border-bottom: 2px solid #333; padding-bottom: 10px; }
        label { display: block; margin-bottom: 8px; font-weight: bold; color: #ccc; }
        input[type="password"] { 
            width: 100%; padding: 10px; margin-bottom: 20px; 
            border: 1px solid #333; border-radius: 4px; 
            box-sizing: border-box; background-color: #2a2a2a; 
            color: #f1f1f1;
        }
        button { background-color: #ff4d4d; color: #000; padding: 12px 20px; border: none; border-radius: 4px; cursor: pointer; width: 100%; font-size: 16px; font-weight: bold; transition: background-color 0.3s; }
        button:hover { background-color: #ff1a1a; }
        .message { padding: 10px; margin-bottom: 15px; border-radius: 4px; text-align: center; }
        .success { background-color: #4CAF50; color: white; }
        .error { background-color: #dc3545; color: white; }
        .back-link { display: block; text-align: center; margin-top: 20px; color: #007bff; text-decoration: none; }
    </style>
</head>
<body>
    <div class="form-container">
        <h2>Đổi Mật Khẩu</h2>
        
        <?php if ($message): ?>
            <div class="message <?php echo strpos($message, 'thành công') !== false ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form action="reset_password_handler.php" method="POST">
            <label for="current_password">Mật khẩu hiện tại:</label>
            <input type="password" id="current_password" name="current_password" required>

            <label for="new_password">Mật khẩu mới:</label>
            <input type="password" id="new_password" name="new_password" required pattern=".{6,}" title="Mật khẩu phải chứa ít nhất 6 ký tự">

            <label for="confirm_password">Xác nhận mật khẩu mới:</label>
            <input type="password" id="confirm_password" name="confirm_password" required>

            <button type="submit">Đổi Mật Khẩu</button>
        </form>
        
        <a href="user_profile.php" class="back-link">Quay lại Hồ sơ</a>
    </div>
</body>
</html>