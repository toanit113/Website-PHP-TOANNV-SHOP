<?php
// === LOGIC TRANG QUẢN LÝ ĐƠN HÀNG ===

// Bao gồm file kiểm tra quyền Admin
include 'auth_check.php'; 
$page_title = 'Quản lý Đơn hàng';

// Lấy bộ lọc Status (nếu có)
$status_id_filter = isset($_GET['status']) ? (int)$_GET['status'] : 0;
$orders = [];

// Tải danh sách Status cho bộ lọc
$statuses = [];
$result_status = $conn->query("SELECT * FROM Order_Statuses");
if ($result_status) {
    $statuses = $result_status->fetch_all(MYSQLI_ASSOC);
}

// Xây dựng truy vấn lấy danh sách đơn hàng
$sql_orders = "SELECT 
                O.Order_Id, 
                O.Order_Date, 
                O.Total_Amount, 
                O.Recipient_Name, 
                OS.Status_Name,
                O.Status_Id
              FROM Orders O
              JOIN Order_Statuses OS ON O.Status_Id = OS.Status_Id";

if ($status_id_filter > 0) {
    $sql_orders .= " WHERE O.Status_Id = $status_id_filter";
}

$sql_orders .= " ORDER BY O.Order_Id DESC";

$result_orders = $conn->query($sql_orders);
if ($result_orders) {
    $orders = $result_orders->fetch_all(MYSQLI_ASSOC);
}

include 'header.php'; 
?>

    <h1 style="color: #2c3e50;">Quản Lý Đơn Hàng</h1>

    <!-- Bộ lọc Trạng thái -->
    <div class="admin-box" style="margin-bottom: 20px;">
        <form action="orders.php" method="GET" style="display: flex; gap: 10px; align-items: center;">
            <label for="status">Lọc theo Trạng thái:</label>
            <select name="status" id="status" style="padding: 8px; border: 1px solid #ccc; border-radius: 4px;">
                <option value="0">Tất cả trạng thái</option>
                <?php foreach ($statuses as $status): ?>
                    <option value="<?php echo $status['Status_Id']; ?>" <?php echo ($status_id_filter == $status['Status_Id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($status['Status_Name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" style="padding: 8px 15px; background-color: #3498db; color: white; border: none; border-radius: 4px; cursor: pointer;">Lọc</button>
        </form>
    </div>

    <!-- Bảng Danh sách Đơn hàng -->
    <div class="admin-box">
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="background-color: #ecf0f1;">
                    <th style="padding: 12px; border-bottom: 2px solid #bdc3c7;">Mã ĐH</th>
                    <th style="padding: 12px; border-bottom: 2px solid #bdc3c7;">Ngày Đặt</th>
                    <th style="padding: 12px; border-bottom: 2px solid #bdc3c7;">Khách Hàng</th>
                    <th style="padding: 12px; border-bottom: 2px solid #bdc3c7;">Tổng Tiền</th>
                    <th style="padding: 12px; border-bottom: 2px solid #bdc3c7;">Trạng Thái</th>
                    <th style="padding: 12px; border-bottom: 2px solid #bdc3c7;">Hành Động</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 20px; color: #7f8c8d;">Không có đơn hàng nào.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($orders as $order): ?>
                        <tr style="border-bottom: 1px solid #eee;">
                            <td style="padding: 12px; font-weight: bold;">#<?php echo $order['Order_Id']; ?></td>
                            <td style="padding: 12px;"><?php echo date('d/m/Y H:i', strtotime($order['Order_Date'])); ?></td>
                            <td style="padding: 12px;"><?php echo htmlspecialchars($order['Recipient_Name']); ?></td>
                            <td style="padding: 12px; color: #e74c3c; font-weight: bold;">
                                <?php echo number_format($order['Total_Amount'], 0, ',', '.'); ?> VNĐ
                            </td>
                            <td style="padding: 12px;">
                                <?php 
                                    $status_color = '#7f8c8d'; // Mặc định xám
                                    if ($order['Status_Id'] == 1) $status_color = '#f39c12'; // Chờ xử lý (Cam)
                                    if ($order['Status_Id'] == 2) $status_color = '#3498db'; // Đang giao (Xanh dương)
                                    if ($order['Status_Id'] == 3) $status_color = '#27ae60'; // Hoàn thành (Xanh lá)
                                    if ($order['Status_Id'] == 4) $status_color = '#c0392b'; // Hủy (Đỏ)
                                ?>
                                <span style="color: <?php echo $status_color; ?>; font-weight: bold;">
                                    <?php echo htmlspecialchars($order['Status_Name']); ?>
                                </span>
                            </td>
                            <td style="padding: 12px;">
                                <a href="order_detail.php?id=<?php echo $order['Order_Id']; ?>" style="
                                    background-color: #3498db; color: white; padding: 5px 10px; 
                                    text-decoration: none; border-radius: 4px; font-size: 0.9em;">
                                    Xem Chi Tiết
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

<?php
include 'footer.php'; 
$conn->close();
?>