<?php
// FILE: view_message.php
session_start();
// --- KHAI BÁO BIẾN CHO HEADER & MENU ---
$page_title = 'Xem Chi tiết Tin nhắn';
$current_page = 'messages';
$admin_username = $_SESSION['username'] ?? "Admin";

// !!! QUAN TRỌNG: Include file kết nối DB và Auth Check !!!
include '../db_connect.php'; 
// include 'auth_check.php'; // Kiểm tra quyền admin

$message_id = 0;
$message = null;
$error = '';
$success = '';

// --- BƯỚC 1: Lấy ID tin nhắn từ URL và Kiểm tra tính hợp lệ ---
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $message_id = (int)$_GET['id']; 
} else {
    $error = "Lỗi: ID tin nhắn không được cung cấp hoặc không hợp lệ.";
}

// Kiểm tra xem Admin có phản hồi thành công từ form (từ process_reply.php)
if (isset($_GET['reply_status']) && $_GET['reply_status'] == 'success') {
    $success = "Phản hồi đã được gửi thành công đến khách hàng.";
}

if ($message_id > 0 && isset($conn) && $conn) {
    // Bắt đầu giao dịch (transaction) để đảm bảo cập nhật và truy vấn đồng bộ
    $conn->begin_transaction();
    
    // --- BƯỚC 3: Cập nhật cột Is_Read thành 1 (Đánh dấu đã đọc) ---
    // Sử dụng Prepared Statement để đảm bảo an toàn
    $stmt_update = $conn->prepare("UPDATE Messages SET Is_Read = 1 WHERE Message_Id = ? AND Is_Read = 0");
    if ($stmt_update) {
        $stmt_update->bind_param("i", $message_id);
        $stmt_update->execute();
        $stmt_update->close();
    }
    
    // --- BƯỚC 2: Truy vấn CSDL để lấy toàn bộ nội dung (bao gồm cả cột Content) ---
    // Giả định bảng Messages có cột Content
    $stmt_select = $conn->prepare("SELECT Message_Id, Sender_Name, Email, Subject, Content, Sent_At, Is_Read, Is_Replied FROM Messages WHERE Message_Id = ?");
    
    if ($stmt_select) {
        $stmt_select->bind_param("i", $message_id);
        $stmt_select->execute();
        $result = $stmt_select->get_result();
        
        if ($result->num_rows === 1) {
            $message = $result->fetch_assoc();
            
            // Commit giao dịch nếu thành công
            $conn->commit();
        } else {
            $error = "Không tìm thấy tin nhắn với ID: " . $message_id;
            $conn->rollback(); // Rollback nếu truy vấn thất bại
        }
        $stmt_select->close();
    } else {
        $error = "Lỗi chuẩn bị truy vấn: " . htmlspecialchars($conn->error);
        $conn->rollback();
    }
    
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> | Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        /* CSS CƠ BẢN (giữ nguyên) */
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f4f7f6; margin: 0; display: flex; }
        .admin-sidebar { width: 250px; background-color: #2c3e50; color: white; min-height: 100vh; padding-top: 20px; box-shadow: 2px 0 5px rgba(0,0,0,0.1); flex-shrink: 0; }
        .admin-sidebar h2 { text-align: center; margin-bottom: 30px; color: #1abc9c; font-size: 1.5rem; }
        .admin-sidebar a { display: flex; align-items: center; padding: 15px 20px; color: #ecf0f1; text-decoration: none; border-left: 5px solid transparent; transition: all 0.2s; }
        .admin-sidebar a i { margin-right: 10px; width: 20px; text-align: center;} 
        .admin-sidebar a:hover, .admin-sidebar a.active { background-color: #34495e; border-left-color: #1abc9c; color: white; }
        .admin-main-content { flex-grow: 1; padding: 30px; }
        .admin-topbar { background-color: white; padding: 15px 30px; margin-bottom: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); display: flex; justify-content: space-between; align-items: center; }
        .admin-topbar .welcome { font-weight: bold; color: #34495e; }
        .admin-logout a { color: #e74c3c; text-decoration: none; font-weight: bold; margin-left: 15px; }
        .admin-box { background-color: white; padding: 20px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .admin-page-title { color: #2c3e50; border-bottom: 2px solid #1abc9c; padding-bottom: 10px; margin-bottom: 30px;}
        
        /* CSS Cho View Message */
        .message-details div { margin-bottom: 15px; padding: 10px; border-left: 3px solid #1abc9c; background-color: #f9f9f9; }
        .message-details strong { display: inline-block; width: 100px; color: #2c3e50; }
        .message-content { border: 1px solid #ddd; padding: 15px; background-color: #fff; border-radius: 5px; white-space: pre-wrap; margin-top: 10px; }
        .reply-form h4 { border-bottom: 1px solid #ddd; padding-bottom: 10px; margin-bottom: 20px; color: #2c3e50; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-group input, .form-group textarea { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        .btn-success { background-color: #2ecc71; color: white; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer; }
        .alert-error { padding: 15px; background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; border-radius: 5px; margin-bottom: 20px; }
        .alert-success { padding: 15px; background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; border-radius: 5px; margin-bottom: 20px; }
        .status-badge { padding: 5px 10px; border-radius: 4px; font-weight: bold; margin-left: 10px; }
        .status-replied { background-color: #3498db; color: white; }
    </style>
</head>
<body>

    <div class="admin-sidebar">
        <h2>ADMIN PANEL</h2>
        <a href="dashboard.php" class="<?php echo ($current_page == 'dashboard') ? 'active' : ''; ?>">
            <i class="fas fa-chart-line"></i> Dashboard
        </a>
        <a href="reports.php" class="<?php echo ($current_page == 'reports') ? 'active' : ''; ?>">
            <i class="fas fa-chart-bar"></i> Báo cáo & Thống kê
        </a>
        <a href="products.php" class="<?php echo ($current_page == 'products') ? 'active' : ''; ?>">
            <i class="fas fa-box-open"></i> Sản phẩm
        </a>
        <a href="orders.php" class="<?php echo ($current_page == 'orders') ? 'active' : ''; ?>">
            <i class="fas fa-shopping-basket"></i> Đơn hàng
        </a>
        <a href="categories.php" class="<?php echo ($current_page == 'categories') ? 'active' : ''; ?>">
            <i class="fas fa-tags"></i> Danh mục
        </a>
        <a href="users.php" class="<?php echo ($current_page == 'users') ? 'active' : ''; ?>">
            <i class="fas fa-users"></i> Người dùng
        </a>
        <a href="messages.php" class="active">
            <i class="fas fa-envelope"></i> Tin nhắn
        </a>
    </div>
    
    <div class="admin-main-content">
        <div class="admin-topbar">
            <h1 class="admin-page-title" style="margin: 0; padding: 0; border: none;"><?php echo htmlspecialchars($page_title); ?></h1>
            <div class="admin-logout">
                <span class="welcome">Xin chào, <strong><?php echo htmlspecialchars($admin_username); ?></strong>!</span>
                <a href="logout.php" class="text-danger">
                    <i class="fas fa-sign-out-alt"></i> Đăng xuất
                </a>
                <a href="../index.php" style="color: #2c3e50;">
                    <i class="fas fa-home"></i> Về Website
                </a>
            </div>
        </div>
        
        <?php if ($error): ?>
            <div class="alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <?php if ($message): ?>
        <div class="admin-box">
            <h2>Chi tiết Tin nhắn #<?php echo htmlspecialchars($message['Message_Id']); ?></h2>
            <div class="message-details">
                <div>
                    <strong>Trạng thái:</strong> 
                    <?php if ($message['Is_Replied']): ?>
                        <span class="status-badge status-replied"><i class="fas fa-reply-all"></i> Đã Phản hồi</span>
                    <?php else: ?>
                        <span class="status-badge" style="background-color: #e67e22; color: white;"><i class="fas fa-hourglass-half"></i> Đang chờ Phản hồi</span>
                    <?php endif; ?>
                </div>
                <div><strong>Người gửi:</strong> <?php echo htmlspecialchars($message['Sender_Name']); ?></div>
                <div><strong>Email:</strong> <a href="mailto:<?php echo htmlspecialchars($message['Email']); ?>"><?php echo htmlspecialchars($message['Email']); ?></a></div>
                <div><strong>Ngày gửi:</strong> <?php echo date('d/m/Y H:i:s', strtotime($message['Sent_At'])); ?></div>
                <div><strong>Tiêu đề:</strong> <?php echo htmlspecialchars($message['Subject']); ?></div>
            </div>

            <h4>Nội dung Tin nhắn:</h4>
            <div class="message-content">
                <?php echo htmlspecialchars($message['Content']); ?>
            </div>
        </div>

        <div class="admin-box reply-form">
            <h4><i class="fas fa-paper-plane"></i> Phản hồi Khách hàng</h4>
            
            <?php if (!$message['Is_Replied']): ?>
            <form action="process_reply.php" method="POST">
                <input type="hidden" name="message_id" value="<?php echo $message['Message_Id']; ?>">
                <input type="hidden" name="recipient_email" value="<?php echo htmlspecialchars($message['Email']); ?>">

                <div class="form-group">
                    <label for="to_email">Đến (Email Khách hàng)</label>
                    <input type="text" id="to_email" value="<?php echo htmlspecialchars($message['Email']); ?>" disabled>
                </div>

                <div class="form-group">
                    <label for="reply_subject">Chủ đề Phản hồi</label>
                    <input type="text" id="reply_subject" name="reply_subject" value="Re: <?php echo htmlspecialchars($message['Subject']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="reply_content">Nội dung Phản hồi</label>
                    <textarea id="reply_content" name="reply_content" rows="8" required></textarea>
                </div>

                <button type="submit" class="btn-success">
                    <i class="fas fa-reply"></i> Gửi Phản hồi
                </button>
            </form>
            <?php else: ?>
                <p class="alert-success" style="text-align: center;">Tin nhắn này đã được phản hồi. Bạn không thể gửi phản hồi lần nữa.</p>
            <?php endif; ?>
        </div>

        <?php endif; ?>

        <div style="margin-top: 30px; text-align: center; color: #7f8c8d;">
            <a href="messages.php"><i class="fas fa-arrow-left"></i> Quay lại Danh sách Tin nhắn</a>
            <p>&copy; <?php echo date('Y'); ?> Admin Panel. Powered by ToanV.</p>
        </div>
    </div>
</body>
</html>