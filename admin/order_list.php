<?php
// ********** KIỂM TRA QUYỀN TRUY CẬP ADMIN **********
include '../db_connect.php'; 

if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}
// ****************************************************

// XỬ LÝ CẬP NHẬT TRẠNG THÁI (Nếu có form POST)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_status'])) {
    $order_id = (int)$_POST['order_id'];
    $new_status = $_POST['status'];
    
    $stmt = $conn->prepare("UPDATE Orders SET Status = ? WHERE Order_Id = ?");
    $stmt->bind_param("si", $new_status, $order_id);
    $stmt->execute();
    $stmt->close();
    header("Location: order_list.php?msg=" . urlencode("Cập nhật trạng thái đơn hàng #$order_id thành công."));
    exit();
}

// TẢI DANH SÁCH ĐƠN HÀNG (Dùng LEFT JOIN để lấy tên người dùng)
$sql = "SELECT o.*, u.FullName 
        FROM Orders o 
        LEFT JOIN Users u ON o.User_Id = u.User_Id
        ORDER BY o.Order_date DESC";
$orders = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Admin - Quản lý Đơn hàng</title>
    <link rel="stylesheet" href="../css/style.css"> 
    <style> 
        /* ... CSS tương tự product_list.php ... */
        .status-pending { color: orange; font-weight: bold; }
        .status-delivered { color: green; font-weight: bold; }
        .status-cancelled { color: red; font-weight: bold; }
    </style>
</head>
<body>
    <header class="main-header"></header>
    <main class="admin-layout">
        <h1>📦 Quản lý Đơn hàng</h1>
        <p style="color: green;"><?php echo htmlspecialchars($_GET['msg'] ?? ''); ?></p>

        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Khách hàng</th>
                    <th>Ngày đặt</th>
                    <th>Tổng tiền</th>
                    <th>Địa chỉ giao</th>
                    <th>Trạng thái</th>
                    <th>Hành động</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                <tr>
                    <td><?php echo $order['Order_Id']; ?></td>
                    <td><?php echo htmlspecialchars($order['FullName'] ?? 'Khách vãng lai'); ?></td>
                    <td><?php echo date('d/m/Y', strtotime($order['Order_date'])); ?></td>
                    <td><?php echo number_format($order['Total_Amount'], 0, ',', '.'); ?></td>
                    <td><?php echo htmlspecialchars($order['Shipping_Address']); ?></td>
                    <td><span class="status-<?php echo strtolower($order['Status']); ?>"><?php echo htmlspecialchars($order['Status']); ?></span></td>
                    <td>
                        <form method="POST" action="order_list.php" style="display: flex; gap: 5px;">
                            <input type="hidden" name="order_id" value="<?php echo $order['Order_Id']; ?>">
                            <select name="status" style="padding: 5px; background: #333; color: white;">
                                <option value="Pending" <?php echo ($order['Status'] == 'Pending') ? 'selected' : ''; ?>>Pending</option>
                                <option value="Processing" <?php echo ($order['Status'] == 'Processing') ? 'selected' : ''; ?>>Processing</option>
                                <option value="Delivered" <?php echo ($order['Status'] == 'Delivered') ? 'selected' : ''; ?>>Delivered</option>
                                <option value="Cancelled" <?php echo ($order['Status'] == 'Cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                            <button type="submit" name="update_status" class="btn-action" style="background-color: #ff416c;">Cập nhật</button>
                        </form>
                        <a href="order_detail.php?id=<?php echo $order['Order_Id']; ?>" class="btn-action" style="background-color: gray; margin-top: 5px;">Chi tiết</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </main>
    <footer class="main-footer"></footer>
</body>
</html>