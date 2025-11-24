<?php
// === LOGIC TRANG DANH SÁCH ĐƠN HÀNG CỦA MỘT USER CỤ THỂ ===

include 'auth_check.php'; 
$page_title = 'Đơn hàng của Khách hàng';

$user_id_filter = $_GET['user_id'] ?? null;
$orders = [];
$user_info = null;
$error_message = '';

// 1. Kiểm tra User ID
if (!$user_id_filter || !is_numeric($user_id_filter)) {
    $_SESSION['error_message'] = "ID người dùng không hợp lệ.";
    header('Location: users.php');
    exit();
}

// 2. Lấy thông tin người dùng
$stmt_user = $conn->prepare("SELECT Username, Email FROM Users WHERE User_Id = ?");
$stmt_user->bind_param("i", $user_id_filter);
$stmt_user->execute();
$result_user = $stmt_user->get_result();
$user_info = $result_user->fetch_assoc();
$stmt_user->close();

if (!$user_info) {
    $error_message = "Không tìm thấy người dùng có ID #$user_id_filter.";
    // Tiếp tục hiển thị trang với lỗi
}

// 3. Lấy danh sách Đơn hàng của người dùng này
$sql = "
    SELECT 
        O.Order_Id, 
        O.Order_Date, 
        O.Total_Amount, 
        O.Status_Id,
        OS.Status_Name
    FROM 
        Orders O
    LEFT JOIN
        Order_Statuses OS ON O.Status_Id = OS.Status_Id
    WHERE 
        O.User_Id = ?
    ORDER BY 
        O.Order_Id DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id_filter);
$stmt->execute();
$result = $stmt->get_result();
$orders = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();


include 'header.php'; 
?>

    <h1 style="color: #2c3e50;">
        🛒 Đơn hàng của Khách hàng: <?php echo htmlspecialchars($user_info['Username'] ?? 'ID: ' . $user_id_filter); ?>
    </h1>
    
    <div style="margin-bottom: 20px;">
        <a href="users.php" style="color: #3498db; text-decoration: none;">&lt; Quay lại Quản lý Người dùng</a>
    </div>

    <?php if ($error_message): ?>
        <div style="background-color: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin-bottom: 20px;"><?php echo $error_message; ?></div>
    <?php endif; ?>

    <?php if ($user_info): ?>
    <div class="admin-box" style="margin-bottom: 20px;">
        <h3 style="margin-top: 0; color: #34495e;">Thông tin Khách hàng</h3>
        <p><strong>Username:</strong> <?php echo htmlspecialchars($user_info['Username']); ?></p>
        <p><strong>Email:</strong> <?php echo htmlspecialchars($user_info['Email']); ?></p>
    </div>

    <div class="admin-box">
        <h3 style="color: #34495e; border-bottom: 1px solid #ccc; padding-bottom: 10px;">
            Danh sách Đơn hàng (Tổng cộng: <?php echo count($orders); ?> đơn)
        </h3>
        
        <div style="max-height: 50vh; overflow-y: auto;">
        <table>
            <thead>
                <tr>
                    <th style="width: 70px;">Mã ĐH</th>
                    <th style="width: 180px;">Ngày Đặt</th>
                    <th style="width: 150px; text-align: right;">Tổng Tiền</th>
                    <th style="width: 150px;">Trạng Thái</th>
                    <th style="width: 100px;">Hành Động</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($orders)): ?>
                    <?php foreach ($orders as $order): ?>
                    <tr>
                        <td style="font-weight: bold;">#<?php echo htmlspecialchars($order['Order_Id']); ?></td>
                        <td><?php echo date('H:i d/m/Y', strtotime($order['Order_Date'])); ?></td>
                        <td style="text-align: right; font-weight: bold; color: #e74c3c;">
                            <?php echo number_format($order['Total_Amount'], 0, ',', '.') . ' VNĐ'; ?>
                        </td>
                        <td>
                            <span style="font-weight: bold; color: <?php 
                                if ($order['Status_Id'] == 3) echo '#2ecc71'; 
                                else if ($order['Status_Id'] == 4) echo '#e74c3c'; 
                                else if ($order['Status_Id'] == 1) echo '#f1c40f'; 
                                else echo '#3498db'; 
                            ?>;">
                                <?php echo htmlspecialchars($order['Status_Name'] ?? 'Không rõ'); ?>
                            </span>
                        </td>
                        <td>
                            <a href="order_detail.php?id=<?php echo htmlspecialchars($order['Order_Id']); ?>" style="color: #3498db;">Xem chi tiết</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5" style="text-align: center;">Khách hàng này chưa có đơn hàng nào.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
    <?php endif; ?>

<?php
include 'footer.php'; 
$conn->close(); 
?>