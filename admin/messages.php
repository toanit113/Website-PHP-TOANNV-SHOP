<?php
// FILE: messages.php
session_start();
// --- KHAI BÁO BIẾN CHO HEADER & MENU ---
$page_title = 'Quản lý Tin nhắn';
$current_page = 'messages';
$admin_username = $_SESSION['username'] ?? "Admin";

// 1. KẾT NỐI DB (Giả định file này tạo ra biến $conn)
include '../db_connect.php';

// 2. KIỂM TRA ĐĂNG NHẬP (Nếu bạn có file này, hãy bỏ chú thích)
// include 'auth_check.php'; 

// --- Logic Tin nhắn: Thay thế dữ liệu MOCK bằng dữ liệu DB ---
$messages = [];
$error_message = '';

if (isset($conn) && $conn) {
    // Truy vấn tất cả các cột cần thiết từ bảng Messages
    // Sắp xếp theo thời gian gửi giảm dần (MỚI NHẤT LÊN ĐẦU)
    $sql_messages = "SELECT Message_Id, Sender_Name, Email, Subject, Sent_At, Is_Read FROM Messages ORDER BY Sent_At DESC";
    $result = $conn->query($sql_messages);
    
    if ($result) {
        $messages = $result->fetch_all(MYSQLI_ASSOC);
    } else {
        // Ghi lại lỗi truy vấn nếu có
        $error_message = "Lỗi truy vấn CSDL: " . htmlspecialchars($conn->error);
    }
    
    // Đóng kết nối DB sau khi hoàn tất truy vấn
    $conn->close();
} else {
    // Lỗi nếu không thể kết nối DB
    $error_message = "Lỗi: Không thể kết nối đến cơ sở dữ liệu. Vui lòng kiểm tra file db_connect.php.";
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
        /* CSS Cơ bản cho Admin (Đã tùy chỉnh) */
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
        
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 12px; border: 1px solid #ddd; text-align: left; }
        th { background-color: #f2f2f2; }
        .btn { padding: 8px 15px; border-radius: 5px; text-decoration: none; color: white; display: inline-block; cursor: pointer; border: none;}
        .btn-primary { background-color: #3498db; }
        .btn-danger { background-color: #e74c3c; }
        /* Dòng tin nhắn chưa đọc */
        .unread-row { background-color: #fff3cd; font-weight: bold; } 
        /* Thông báo lỗi DB */
        .db-error { padding: 15px; background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; border-radius: 5px; margin-bottom: 20px; font-weight: bold; }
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
        <a href="messages.php" class="<?php echo ($current_page == 'messages') ? 'active' : ''; ?>">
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
        
        <div class="admin-box">
            <h3>Hộp thư đến</h3>
            
            <?php if (!empty($error_message)): ?>
                <div class="db-error"><?php echo $error_message; ?></div>
            <?php endif; ?>

            <table>
                <thead>
                    <tr>
                        <th style="width: 50px;">ID</th>
                        <th style="width: 150px;">Người gửi</th>
                        <th>Tiêu đề</th>
                        <th style="width: 180px;">Ngày gửi</th>
                        <th style="width: 100px;">Trạng thái</th>
                        <th style="width: 100px;">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($messages)): foreach($messages as $msg): ?>
                        <tr class="<?php echo !$msg['Is_Read'] ? 'unread-row' : ''; ?>">
                            <td><?php echo htmlspecialchars($msg['Message_Id']); ?></td>
                            <td><?php echo htmlspecialchars($msg['Sender_Name']); ?></td>
                            <td><?php echo htmlspecialchars($msg['Subject']); ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($msg['Sent_At'])); ?></td>
                            <td style="color: <?php echo $msg['Is_Read'] ? '#2ecc71' : '#e74c3c'; ?>; font-weight: bold;">
                                <i class="fas fa-<?php echo $msg['Is_Read'] ? 'check' : 'bell'; ?>"></i>
                                <?php echo $msg['Is_Read'] ? 'Đã đọc' : 'Mới'; ?>
                            </td>
                            <td>
                                <a href="view_message.php?id=<?php echo $msg['Message_Id']; ?>" class="btn btn-primary" style="background-color: #3498db; padding: 5px 10px;">
                                    <i class="fas fa-eye"></i> Xem
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="6" style="text-align: center;">Không có tin nhắn nào.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div style="margin-top: 30px; text-align: center; color: #7f8c8d;">
            &copy; <?php echo date('Y'); ?> Admin Panel. Powered by ToanV.
        </div>
    </div>
</body>
</html>