<?php
// Header này sẽ được include SAU auth_check.php

// Mặc định cho trang Admin
$page_title = $page_title ?? "Admin Dashboard";
$admin_username = $_SESSION['username'] ?? "Admin";

// Đây là một cấu trúc HTML/CSS rất đơn giản, bạn có thể tùy chỉnh thêm
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> | Admin Panel</title>
    <style>
        /* CSS Cơ bản cho Admin */
        body { font-family: Arial, sans-serif; background-color: #f4f7f6; margin: 0; display: flex; }
        .admin-sidebar { width: 250px; background-color: #2c3e50; color: white; height: 100vh; padding-top: 20px; box-shadow: 2px 0 5px rgba(0,0,0,0.1); flex-shrink: 0; }
        .admin-sidebar h2 { text-align: center; margin-bottom: 30px; color: #1abc9c; }
        .admin-sidebar a { display: block; padding: 15px 20px; color: #ecf0f1; text-decoration: none; border-left: 5px solid transparent; transition: all 0.2s; }
        .admin-sidebar a:hover, .admin-sidebar a.active { background-color: #34495e; border-left-color: #1abc9c; color: white; }
        .admin-main-content { flex-grow: 1; padding: 30px; }
        .admin-topbar { background-color: white; padding: 15px 30px; margin-bottom: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); display: flex; justify-content: space-between; align-items: center; }
        .admin-topbar .welcome { font-weight: bold; color: #34495e; }
        .admin-logout a { color: #e74c3c; text-decoration: none; font-weight: bold; }
        .admin-box { background-color: white; padding: 20px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); margin-bottom: 20px; }
        /* Thêm style cho bảng nếu cần */
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; border: 1px solid #ddd; text-align: left; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>

    <div class="admin-sidebar">
        <h2>ADMIN PANEL</h2>
        <a href="dashboard.php" class="<?php echo ($page_title == 'Dashboard') ? 'active' : ''; ?>">📊 Dashboard</a>
        <a href="products.php" class="<?php echo ($page_title == 'Quản lý Sản phẩm') ? 'active' : ''; ?>">📦 Sản phẩm</a>
        <a href="orders.php" class="<?php echo ($page_title == 'Quản lý Đơn hàng') ? 'active' : ''; ?>">🛒 Đơn hàng</a>
        <a href="users.php" class="<?php echo ($page_title == 'Quản lý Người dùng') ? 'active' : ''; ?>">👥 Người dùng</a>
        <a href="categories.php" class="<?php echo ($page_title == 'Quản lý Danh mục') ? 'active' : ''; ?>">🗂️ Danh mục</a>
    </div>
    
    <div class="admin-main-content">
        <div class="admin-topbar">
            <div class="welcome">Xin chào, <?php echo htmlspecialchars($admin_username); ?>!</div>
            <div class="admin-logout">
                <a href="../logout.php">Đăng xuất</a> |
                <a href="../index.php" style="color: #2c3e50;">Về Website</a>
            </div>
        </div>
        <li>
    <a href="messages.php">
        <i class="fa fa-envelope"></i> Tin nhắn
    </a>
</li>
