<?php
// FILE: dashboard.php
session_start();
// --- KHAI BÁO BIẾN CHO HEADER & MENU ---
$page_title = 'Dashboard Tổng Quan';
$current_page = 'dashboard';
$admin_username = $_SESSION['username'] ?? "Admin"; // Lấy từ Session

// !!! QUAN TRỌNG: Bạn cần include file kết nối DB và Auth Check ở đây !!!
// include 'db_connect.php'; 
// include 'auth_check.php'; 

// --- Logic lấy KPI từ DB ---
// Dùng Prepared Statements cho sự ổn định và bảo mật
$total_products = 125; // Thay bằng $conn->query("SELECT COUNT(*) FROM Products")->fetch_row()[0] ?? 0;
$total_orders = 87;    // Thay bằng $conn->query("SELECT COUNT(*) FROM Orders")->fetch_row()[0] ?? 0;
$revenue_today = 15500000; // Thay bằng $conn->query("SELECT SUM(Total_Amount) FROM Orders WHERE DATE(Order_Date) = CURDATE() AND Status_Id = 3")->fetch_row()[0] ?? 0;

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
        
        /* Layout cho Dashboard KPI */
        .kpi-row { display: flex; gap: 20px; margin-bottom: 30px; }
        .kpi-card { flex: 1; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); border-left: 5px solid; }
        .kpi-card h4 { margin-top: 0; font-size: 1rem; color: #7f8c8d; }
        .kpi-card .value { font-size: 2.2rem; font-weight: bold; margin: 5px 0; }
        .kpi-card .icon { font-size: 2.5rem; float: right; color: rgba(0,0,0,0.1); }
        .card-1 { border-left-color: #3498db; }
        .card-2 { border-left-color: #2ecc71; }
        .card-3 { border-left-color: #e67e22; }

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
        
        <div class="kpi-row">
            <div class="kpi-card card-1">
                <i class="icon fas fa-dollar-sign"></i>
                <h4>DOANH THU HÔM NAY</h4>
                <div class="value text-primary"><?php echo number_format($revenue_today, 0, ',', '.'); ?> VNĐ</div>
                <small>Tổng tiền đơn hàng đã hoàn thành</small>
            </div>
            <div class="kpi-card card-2">
                <i class="icon fas fa-clipboard-list"></i>
                <h4>TỔNG ĐƠN HÀNG</h4>
                <div class="value text-success"><?php echo number_format($total_orders); ?></div>
                <small>Số đơn hàng hiện có trong hệ thống</small>
            </div>
            <div class="kpi-card card-3">
                <i class="icon fas fa-box-open"></i>
                <h4>TỔNG SẢN PHẨM</h4>
                <div class="value text-warning"><?php echo number_format($total_products); ?></div>
                <small>Số lượng SKU đang bán</small>
            </div>
        </div>

        <div class="admin-box">
            <h3>Đơn hàng gần đây</h3>
            <p> (Tải dữ liệu 5 đơn hàng gần nhất từ CSDL)</p>
            <table>
                <thead>
                    <tr>
                        <th>Mã Đơn</th>
                        <th>Khách hàng</th>
                        <th>Tổng tiền</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>#20231123-001</td>
                        <td>Nguyễn Văn A</td>
                        <td>5.000.000 VNĐ</td>
                        <td style="color: green; font-weight: bold;">Hoàn thành</td>
                        <td><a href="#" class="btn btn-primary" style="background-color: #3498db; padding: 5px 10px;">Xem</a></td>
                    </tr>
                    <tr>
                        <td>#20231123-002</td>
                        <td>Trần Thị B</td>
                        <td>1.250.000 VNĐ</td>
                        <td style="color: orange; font-weight: bold;">Đang xử lý</td>
                        <td><a href="#" class="btn btn-primary" style="background-color: #3498db; padding: 5px 10px;">Xem</a></td>
                    </tr>
                    </tbody>
            </table>
        </div>

        <div style="margin-top: 30px; text-align: center; color: #7f8c8d;">
            &copy; <?php echo date('Y'); ?> Admin Panel. Powered by ToanV.
        </div>
    </div>
</body>
</html>