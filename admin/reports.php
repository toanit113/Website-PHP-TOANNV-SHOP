<?php
// FILE: reports.php
session_start();
// --- KHAI BÁO BIẾN CHO HEADER & MENU ---
$page_title = 'Báo cáo & Thống kê Chi tiết';
$current_page = 'reports';
$admin_username = $_SESSION['username'] ?? "Admin";

// !!! QUAN TRỌNG: Bạn cần include file kết nối DB và Auth Check ở đây !!!
// include 'db_connect.php'; 
// include 'auth_check.php'; 

// --- Logic Báo cáo ---
// Giả định: $conn là kết nối DB đã được thiết lập.
// Giả định: Orders đã hoàn thành có Status_Id = 3.

// 1. Xử lý Lọc theo Thời gian
$filter_type = $_GET['filter'] ?? 'monthly'; 
$end_date = date('Y-m-d'); 
$start_date = '';
$time_group = '';
$label_text = '';

switch ($filter_type) {
    case 'yearly':
        $time_group = 'YEAR(Order_Date)';
        $label_text = 'Doanh thu theo Năm';
        $start_date = date('Y-m-d', strtotime('-5 years'));
        break;
    case 'monthly':
        $time_group = 'YEAR(Order_Date), MONTH(Order_Date)';
        $label_text = 'Doanh thu theo Tháng (12 tháng)';
        $start_date = date('Y-m-d', strtotime('-12 months'));
        break;
    case 'daily':
    default:
        $time_group = 'DATE(Order_Date)';
        $label_text = 'Doanh thu theo Ngày (30 ngày)';
        $start_date = date('Y-m-d', strtotime('-30 days'));
        break;
}

// 2. Lấy dữ liệu Doanh thu (Sử dụng Prepared Statements)
// ********** PHẦN NÀY CẦN KẾT NỐI DB THỰC TẾ **********
/*
$sql_revenue = "SELECT {$time_group} AS TimePeriod, SUM(Total_Amount) AS TotalRevenue
                FROM Orders 
                WHERE Status_Id = 3 AND Order_Date >= ? AND Order_Date <= ?
                GROUP BY TimePeriod ORDER BY TimePeriod ASC";

$stmt = $conn->prepare($sql_revenue);
$stmt->bind_param("ss", $start_date, $end_date);
$stmt->execute();
$revenue_data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
*/
// --- Dữ liệu MOCK để hiển thị biểu đồ nếu không có DB ---
$revenue_data = [
    ['TimePeriod' => '2025-08', 'TotalRevenue' => 125000000],
    ['TimePeriod' => '2025-09', 'TotalRevenue' => 155000000],
    ['TimePeriod' => '2025-10', 'TotalRevenue' => 180000000],
    ['TimePeriod' => '2025-11', 'TotalRevenue' => 205000000],
];
// ********************************************************

// Chuyển đổi dữ liệu sang định dạng cho Chart.js
$chart_labels = [];
$chart_revenues = [];
foreach ($revenue_data as $row) {
    $chart_labels[] = $row['TimePeriod'];
    $chart_revenues[] = $row['TotalRevenue'];
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> | Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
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
        .btn-secondary { background-color: #bdc3c7; color: #333; }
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
            <h4 style="margin-top: 0;">Bộ lọc Thời gian</h4>
            <div style="display: flex; gap: 10px;">
                <a href="?filter=daily" class="btn btn-sm <?php echo $filter_type == 'daily' ? 'btn-primary' : 'btn-secondary'; ?>">
                    <i class="fas fa-calendar-day"></i> 30 Ngày Gần nhất
                </a>
                <a href="?filter=monthly" class="btn btn-sm <?php echo $filter_type == 'monthly' ? 'btn-primary' : 'btn-secondary'; ?>">
                    <i class="fas fa-calendar-alt"></i> 12 Tháng Gần nhất
                </a>
                <a href="?filter=yearly" class="btn btn-sm <?php echo $filter_type == 'yearly' ? 'btn-primary' : 'btn-secondary'; ?>">
                    <i class="fas fa-calendar-check"></i> 5 Năm Gần nhất
                </a>
            </div>
        </div>

        <div class="admin-box" style="padding-top: 30px;">
            <h3><?php echo $label_text; ?></h3>
            <div style="height: 400px; width: 100%;">
                <canvas id="revenueChart"></canvas>
            </div>
        </div>
        
        <div class="admin-box">
            <h3>Bảng dữ liệu Chi tiết</h3>
            <table>
                <thead>
                    <tr>
                        <th>Thời điểm</th>
                        <th>Tổng Doanh thu</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $total_revenue_sum = 0;
                    if (!empty($revenue_data)): 
                        foreach($revenue_data as $row): 
                            $total_revenue_sum += $row['TotalRevenue'];
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['TimePeriod']); ?></td>
                            <td>**<?php echo number_format($row['TotalRevenue'], 0, ',', '.'); ?> VNĐ**</td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="2" style="text-align: center;">Không có dữ liệu doanh thu trong khoảng thời gian này.</td></tr>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td style="font-weight: bold;">TỔNG CỘNG</td>
                        <td style="font-weight: bold; color: #1abc9c; font-size: 1.1em;">
                            <?php echo number_format($total_revenue_sum, 0, ',', '.'); ?> VNĐ
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div style="margin-top: 30px; text-align: center; color: #7f8c8d;">
            &copy; <?php echo date('Y'); ?> Admin Panel. Powered by ToanV.
        </div>
    </div>

    <script>
    // Dữ liệu PHP được truyền vào JavaScript
    const labels = <?php echo json_encode($chart_labels); ?>;
    const data = <?php echo json_encode($chart_revenues); ?>;

    const ctx = document.getElementById('revenueChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar', // Có thể đổi thành 'line' hoặc 'bar'
        data: {
            labels: labels,
            datasets: [{
                label: 'Doanh thu (VNĐ)',
                data: data,
                backgroundColor: 'rgba(26, 188, 156, 0.8)',
                borderColor: 'rgba(26, 188, 156, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    title: { display: true, text: 'Doanh thu' },
                    ticks: {
                        // Định dạng số tiền lớn
                        callback: function(value, index, ticks) {
                            if (value >= 1000000) return (value / 1000000).toFixed(1) + ' Tr';
                            return value;
                        }
                    }
                }
            },
            plugins: {
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let label = context.dataset.label || '';
                            if (context.parsed.y !== null) {
                                label = new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' }).format(context.parsed.y);
                            }
                            return label;
                        }
                    }
                }
            }
        }
    });
    </script>
</body>
</html>