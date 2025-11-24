<?php
// ********** KIỂM TRA QUYỀN TRUY CẬP ADMIN **********
// Đường dẫn: ../db_connect.php vì file này nằm trong thư mục con (admin/)
include '../db_connect.php'; 

if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') {
    // Chuyển hướng người dùng không có quyền
    header("Location: ../index.php?error=" . urlencode("Bạn không có quyền truy cập trang Quản trị."));
    exit();
}
// ****************************************************

// CẤU HÌNH PHÂN TRANG (Tối đa 20 sản phẩm/trang theo yêu cầu phi chức năng )
$limit = 20; 
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$current_page = max(1, $current_page); // Đảm bảo trang >= 1
$offset = ($current_page - 1) * $limit;

// 1. Đếm tổng số bản ghi
$sql_count = "SELECT COUNT(Product_Id) AS total FROM Products";
$total_result = $conn->query($sql_count)->fetch_assoc();
$total_products = $total_result['total'] ?? 0;
$total_pages = ceil($total_products / $limit);

// 2. Truy vấn sản phẩm (Dùng Prepared Statements)
$sql = "SELECT p.*, c.Name AS CategoryName 
        FROM Products p 
        JOIN Categories c ON p.Category_Id = c.Category_Id
        ORDER BY Create_at DESC 
        LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $limit, $offset);
$stmt->execute();
$products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Admin - Quản lý Sản phẩm</title>
    <link rel="stylesheet" href="../css/style.css"> 
    <style> 
        .admin-layout { padding: 20px; background-color: #1a1a1a; min-height: 100vh; color: white; }
        .admin-table { width: 100%; border-collapse: collapse; margin-top: 20px; color: white; }
        .admin-table th, .admin-table td { padding: 10px; border: 1px solid #444; text-align: left; }
        .admin-table th { background-color: #ff416c; color: #1f1f1f; }
        .btn-action { padding: 5px 10px; background-color: #00bcd4; color: #1f1f1f; text-decoration: none; border-radius: 4px; display: inline-block; margin-right: 5px; font-weight: bold; }
        .pagination a { color: white; }
    </style>
</head>
<body>
    <header class="main-header" style="background-color: #000; padding: 10px; text-align: center;">
        <h2 style="color: #ff416c;">ADMIN DASHBOARD</h2>
        <p style="color: white;">Xin chào, <?php echo htmlspecialchars($_SESSION['fullname'] ?? 'Admin'); ?> | <a href="../logout.php" style="color: #00bcd4;">Đăng Xuất</a></p>
    </header>
    <main class="admin-layout">
        <h1>🛠️ Quản lý Sản phẩm (<?php echo $total_products; ?>)</h1>
        <a href="add_product.php" class="btn-action" style="background-color: #00bcd4;">+ Thêm Sản phẩm Mới</a>
        <a href="order_list.php" class="btn-action" style="background-color: orange;">Quản lý Đơn hàng</a>
        <a href="reports.php" class="btn-action" style="background-color: green;">Báo cáo Doanh thu</a>
        
        <p style="color: green; margin-top: 15px;"><?php echo htmlspecialchars($_GET['msg'] ?? ''); ?></p>

        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên sản phẩm</th>
                    <th>Danh mục</th>
                    <th>Giá (VNĐ)</th>
                    <th>Tồn kho</th>
                    <th>Lượt xem</th>
                    <th>Hành động</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($products)): ?>
                    <?php foreach ($products as $product): ?>
                    <tr>
                        <td><?php echo $product['Product_Id']; ?></td>
                        <td><?php echo htmlspecialchars($product['Name']); ?></td>
                        <td><?php echo htmlspecialchars($product['CategoryName']); ?></td>
                        <td><?php echo number_format($product['Price'], 0, ',', '.'); ?></td>
                        <td><?php echo $product['Quantity']; ?></td>
                        <td><?php echo $product['View']; ?></td>
                        <td>
                            <a href="edit_product.php?id=<?php echo $product['Product_Id']; ?>" class="btn-action" style="background-color: orange;">Sửa</a>
                            <a href="delete_product.php?id=<?php echo $product['Product_Id']; ?>" class="btn-action" style="background-color: red;" onclick="return confirm('Bạn chắc chắn muốn xóa sản phẩm này?');">Xóa</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="7" style="text-align: center; color: #aaa;">Không tìm thấy sản phẩm nào.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="pagination" style="text-align: center; margin-top: 30px;">
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <a href="?page=<?php echo $i; ?>" 
                   style="padding: 8px 15px; margin: 0 5px; border: 1px solid #333; background-color: <?php echo ($i == $current_page) ? '#ff416c' : '#2c2c2c'; ?>; color: white; border-radius: 4px; text-decoration: none;">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>
        </div>
        
    </main>
    <footer class="main-footer" style="padding: 10px; text-align: center; color: #777;">
        &copy; 2025 Gaming Store Admin
    </footer>
</body>
</html>