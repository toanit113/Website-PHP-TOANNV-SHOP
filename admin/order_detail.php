<?php
include 'auth_check.php'; 
$page_title = 'Chi Tiết Đơn Hàng';

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$order = null;
$order_items = [];
$statuses = [];
$update_message = '';

// 1. Xử lý Cập nhật Trạng thái
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $new_status_id = (int)$_POST['status_id'];
    if ($new_status_id > 0) {
        $stmt_update = $conn->prepare("UPDATE Orders SET Status_Id = ? WHERE Order_Id = ?");
        $stmt_update->bind_param("ii", $new_status_id, $order_id);
        if ($stmt_update->execute()) {
            $update_message = "Cập nhật trạng thái thành công!";
        } else {
            $update_message = "Lỗi cập nhật: " . $conn->error;
        }
        $stmt_update->close();
    }
}

// 2. Lấy thông tin đơn hàng
if ($order_id > 0) {
    // Thông tin chung
    $stmt = $conn->prepare("
        SELECT O.*, OS.Status_Name 
        FROM Orders O 
        JOIN Order_Statuses OS ON O.Status_Id = OS.Status_Id 
        WHERE O.Order_Id = ?
    ");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // Chi tiết sản phẩm
    $stmt_items = $conn->prepare("
        SELECT OD.*, P.Name, P.Image_Path 
        FROM Order_Details OD 
        JOIN Products P ON OD.Product_Id = P.Product_Id 
        WHERE OD.Order_Id = ?
    ");
    $stmt_items->bind_param("i", $order_id);
    $stmt_items->execute();
    $result_items = $stmt_items->get_result();
    if ($result_items) {
        $order_items = $result_items->fetch_all(MYSQLI_ASSOC);
    }
    $stmt_items->close();
}

// Lấy danh sách trạng thái cho dropdown
$result_status = $conn->query("SELECT * FROM Order_Statuses");
if ($result_status) {
    $statuses = $result_status->fetch_all(MYSQLI_ASSOC);
}

include 'header.php'; 
?>

    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h1 style="color: #2c3e50; margin: 0;">Chi Tiết Đơn Hàng #<?php echo $order_id; ?></h1>
        <a href="orders.php" style="color: #3498db; text-decoration: none; font-weight: bold;">&larr; Quay lại Danh sách</a>
    </div>

    <?php if ($update_message): ?>
        <div style="background-color: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
            <?php echo $update_message; ?>
        </div>
    <?php endif; ?>

    <?php if ($order): ?>
        <div style="display: flex; gap: 30px; flex-wrap: wrap;">
            
            <!-- Cột Trái: Thông tin & Cập nhật -->
            <div style="flex: 1; min-width: 300px;">
                
                <!-- Box: Cập nhật trạng thái -->
                <div class="admin-box" style="border-top: 3px solid #3498db;">
                    <h3 style="margin-top: 0; color: #34495e;">Cập nhật Trạng thái</h3>
                    <form action="" method="POST" style="display: flex; gap: 10px;">
                        <select name="status_id" style="flex-grow: 1; padding: 8px; border: 1px solid #ccc; border-radius: 4px;">
                            <?php foreach ($statuses as $st): ?>
                                <option value="<?php echo $st['Status_Id']; ?>" <?php echo ($order['Status_Id'] == $st['Status_Id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($st['Status_Name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" name="update_status" style="padding: 8px 15px; background-color: #2ecc71; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: bold;">Cập Nhật</button>
                    </form>
                </div>

                <!-- Box: Thông tin Khách hàng -->
                <div class="admin-box">
                    <h3 style="margin-top: 0; color: #34495e;">Thông tin Giao hàng</h3>
                    <p><strong>Người nhận:</strong> <?php echo htmlspecialchars($order['Recipient_Name']); ?></p>
                    <p><strong>Số điện thoại:</strong> <?php echo htmlspecialchars($order['Phone_Number']); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($order['Recipient_Email'] ?? 'Không có'); ?></p>
                    <p><strong>Địa chỉ:</strong> <?php echo htmlspecialchars($order['Shipping_Address']); ?></p>
                    <p><strong>Ghi chú:</strong> <?php echo htmlspecialchars($order['Notes'] ?? 'Không có'); ?></p>
                </div>

                 <!-- Box: Thông tin Thanh toán -->
                 <div class="admin-box">
                    <h3 style="margin-top: 0; color: #34495e;">Thanh toán</h3>
                    <p><strong>Phương thức:</strong> <?php echo htmlspecialchars($order['Payment_Method']); ?></p>
                    <p><strong>Tổng tiền:</strong> <span style="color: #e74c3c; font-weight: bold; font-size: 1.2em;"><?php echo number_format($order['Total_Amount'], 0, ',', '.'); ?> VNĐ</span></p>
                    <p><strong>Ngày đặt:</strong> <?php echo date('d/m/Y H:i:s', strtotime($order['Order_Date'])); ?></p>
                </div>
            </div>

            <!-- Cột Phải: Danh sách Sản phẩm -->
            <div style="flex: 2; min-width: 400px;">
                <div class="admin-box">
                    <h3 style="margin-top: 0; color: #34495e;">Sản phẩm đã đặt</h3>
                    <table style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr style="background-color: #ecf0f1;">
                                <th style="padding: 10px; border-bottom: 1px solid #bdc3c7;">Sản phẩm</th>
                                <th style="padding: 10px; border-bottom: 1px solid #bdc3c7; text-align: right;">Giá</th>
                                <th style="padding: 10px; border-bottom: 1px solid #bdc3c7; text-align: center;">SL</th>
                                <th style="padding: 10px; border-bottom: 1px solid #bdc3c7; text-align: right;">Thành tiền</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($order_items as $item): ?>
                            <tr style="border-bottom: 1px dashed #eee;">
                                <td style="padding: 10px; display: flex; align-items: center; gap: 10px;">
                                    <img src="../<?php echo htmlspecialchars($item['Image_Path']); ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px; border: 1px solid #ddd;">
                                    <?php echo htmlspecialchars($item['Name']); ?>
                                </td>
                                <td style="padding: 10px; text-align: right;"><?php echo number_format($item['Price_At_Order'], 0, ',', '.'); ?></td>
                                <td style="padding: 10px; text-align: center;"><?php echo $item['Quantity']; ?></td>
                                <td style="padding: 10px; text-align: right; font-weight: bold;">
                                    <?php echo number_format($item['Price_At_Order'] * $item['Quantity'], 0, ',', '.'); ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    <?php else: ?>
        <p>Không tìm thấy thông tin đơn hàng.</p>
    <?php endif; ?>

<?php
include 'footer.php'; 
$conn->close();
?>