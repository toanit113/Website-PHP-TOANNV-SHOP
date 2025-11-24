<?php
// === LOGIC XỬ LÝ TRANG CHI TIẾT ĐƠN HÀNG ===

$page_title = 'Chi Tiết Đơn Hàng';
$order_id = $_GET['id'] ?? null;
$order_data = null;
$order_details = [];
$error_message = '';
$delivery_fee = 0; // Giả định phí ship

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Kiểm tra đăng nhập và Order ID
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    $_SESSION['error_message'] = "Vui lòng đăng nhập để xem chi tiết đơn hàng.";
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

if (!$order_id || !is_numeric($order_id)) {
    $_SESSION['error_message'] = "Mã đơn hàng không hợp lệ.";
    header('Location: user_profile.php');
    exit();
}

include 'db_connect.php'; 

// --- 2. Lấy thông tin Đơn hàng và kiểm tra quyền sở hữu ---
$sql_order = "
    SELECT 
        O.*, 
        OS.Status_Name 
    FROM 
        Orders O
    LEFT JOIN 
        Order_Statuses OS ON O.Status_Id = OS.Status_Id
    WHERE 
        O.Order_Id = ? AND O.User_Id = ?
";
$stmt_order = $conn->prepare($sql_order);
$stmt_order->bind_param("ii", $order_id, $user_id);
$stmt_order->execute();
$result_order = $stmt_order->get_result();

if ($result_order->num_rows === 0) {
    $error_message = "Không tìm thấy đơn hàng hoặc đơn hàng không thuộc về bạn.";
    $order_data = null;
} else {
    $order_data = $result_order->fetch_assoc();
}
$stmt_order->close();


// --- 3. Lấy Chi tiết các sản phẩm trong Đơn hàng ---
if ($order_data) {
    $sql_details = "
        SELECT 
            OD.Quantity, 
            OD.Price_At_Order,
            OD.Subtotal,
            P.Name,
            P.Image_Path,
            P.Product_Id
        FROM 
            Order_Details OD
        JOIN 
            Products P ON OD.Product_Id = P.Product_Id
        WHERE 
            OD.Order_Id = ?
    ";
    $stmt_details = $conn->prepare($sql_details);
    $stmt_details->bind_param("i", $order_id);
    $stmt_details->execute();
    $result_details = $stmt_details->get_result();
    $order_details = $result_details->fetch_all(MYSQLI_ASSOC);
    $stmt_details->close();
}

$conn->close();

include 'header.php'; 
?>
    
    <main class="container" style="min-height: 70vh; padding: 40px 0;">
        <div class="breadcrumb" style="padding: 10px 0; color: #aaa;">
            <a href="index.php" style="color: #ff4d4d; text-decoration: none;">Trang Chủ</a> 
            &gt; <a href="user_profile.php" style="color: #ff4d4d; text-decoration: none;">Hồ Sơ</a>
            &gt; <span>Chi Tiết Đơn Hàng</span>
        </div>
        
        <h2 style="color: white; border-bottom: 2px solid #007bff; padding-bottom: 10px; margin-bottom: 30px;">
            📋 CHI TIẾT ĐƠN HÀNG #<?php echo htmlspecialchars($order_id); ?>
        </h2>

        <?php if ($error_message): ?>
            <div style="background-color: #dc3545; color: white; padding: 15px; border-radius: 4px; margin-bottom: 30px;"><?php echo $error_message; ?></div>
        <?php elseif ($order_data): ?>

        <div class="order-detail-layout" style="display: flex; gap: 30px; flex-wrap: wrap;">
            
            <div class="products-list" style="flex: 2; min-width: 500px;">
                <h3 style="color: #ff4d4d; border-bottom: 1px solid #333; padding-bottom: 10px; margin-bottom: 20px;">
                    Sản Phẩm Đã Đặt
                </h3>
                
                <div style="background-color: #1e1e1e; padding: 15px; border-radius: 8px;">
                    <?php 
                    $total_products_amount = 0;
                    foreach ($order_details as $item): 
                        $total_products_amount += $item['Subtotal'];
                    ?>
                    <div class="order-item" style="display: flex; align-items: center; padding: 10px 0; border-bottom: 1px dashed #333;">
                        <div style="width: 60px; height: 60px; margin-right: 15px;">
                            <img src="<?php echo htmlspecialchars($item['Image_Path']); ?>" alt="<?php echo htmlspecialchars($item['Name']); ?>" style="width: 100%; height: 100%; object-fit: cover; border-radius: 4px;">
                        </div>
                        <div style="flex-grow: 1; color: white;">
                            <a href="detail.php?id=<?php echo htmlspecialchars($item['Product_Id']); ?>" style="color: white; text-decoration: none; font-weight: bold;"><?php echo htmlspecialchars($item['Name']); ?></a>
                            <p style="color: #ccc; font-size: 0.9em; margin: 0;">Giá tại thời điểm đặt: <?php echo number_format($item['Price_At_Order'], 0, ',', '.') . ' VNĐ'; ?></p>
                        </div>
                        <div style="width: 120px; text-align: right; color: #ccc;">
                            SL: <strong style="color: #007bff;"><?php echo $item['Quantity']; ?></strong>
                        </div>
                        <div style="width: 150px; text-align: right; color: #ff4d4d; font-weight: bold;">
                            <?php echo number_format($item['Subtotal'], 0, ',', '.') . ' VNĐ'; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="total-summary-mobile" style="margin-top: 20px;">
                    <h3 style="color: white; border-bottom: 1px solid #333; padding-bottom: 10px; margin-bottom: 15px;">Tóm Tắt Thanh Toán</h3>
                    <div style="background-color: #1e1e1e; padding: 15px; border-radius: 8px;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 10px; color: #ccc;">
                            <span>Tạm tính:</span>
                            <span style="font-weight: bold;"><?php echo number_format($total_products_amount, 0, ',', '.') . ' VNĐ'; ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 10px; color: #ccc;">
                            <span>Phí vận chuyển:</span>
                            <span style="font-weight: bold; color: #4CAF50;">
                                <?php echo $delivery_fee > 0 ? number_format($delivery_fee, 0, ',', '.') . ' VNĐ' : 'Miễn phí'; ?>
                            </span>
                        </div>
                        <div style="display: flex; justify-content: space-between; padding-top: 15px; border-top: 2px solid #555; color: white; font-size: 1.3em;">
                            <span>TỔNG CỘNG:</span>
                            <span style="color: #ff4d4d; font-weight: bold;">
                                <?php echo number_format($order_data['Total_Amount'], 0, ',', '.') . ' VNĐ'; ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="shipping-info" style="flex: 1; min-width: 300px;">
                
                <div style="background-color: #1e1e1e; padding: 25px; border-radius: 8px; margin-bottom: 20px;">
                    <h3 style="color: white; border-bottom: 1px solid #333; padding-bottom: 10px; margin-bottom: 20px;">
                        Trạng Thái Đơn Hàng
                    </h3>
                    <p style="font-size: 1.2em; text-align: center; padding: 10px; border: 2px solid #4CAF50; border-radius: 5px; color: #4CAF50; font-weight: bold;">
                        <?php echo htmlspecialchars($order_data['Status_Name'] ?? 'Không rõ'); ?>
                    </p>
                    <p style="color: #ccc; margin-top: 15px; font-size: 0.9em;">Ngày đặt: <?php echo date('H:i:s d/m/Y', strtotime($order_data['Order_Date'])); ?></p>
                </div>

                <div style="background-color: #1e1e1e; padding: 25px; border-radius: 8px;">
                    <h3 style="color: white; border-bottom: 1px solid #333; padding-bottom: 10px; margin-bottom: 20px;">
                        Thông Tin Giao Nhận
                    </h3>
                    <table style="width: 100%; color: #ccc;">
                        <tr>
                            <td style="padding: 5px 0; font-weight: bold; width: 120px;">Người nhận:</td>
                            <td style="padding: 5px 0; color: white;"><?php echo htmlspecialchars($order_data['Shipping_Name']); ?></td>
                        </tr>
                        <tr>
                            <td style="padding: 5px 0; font-weight: bold;">Điện thoại:</td>
                            <td style="padding: 5px 0; color: white;"><?php echo htmlspecialchars($order_data['Shipping_Phone']); ?></td>
                        </tr>
                        <tr>
                            <td style="padding: 5px 0; font-weight: bold;">Địa chỉ:</td>
                            <td style="padding: 5px 0; color: white; word-wrap: break-word;"><?php echo htmlspecialchars($order_data['Shipping_Address']); ?></td>
                        </tr>
                        <tr>
                            <td style="padding: 5px 0; font-weight: bold;">Thanh toán:</td>
                            <td style="padding: 5px 0; color: #ff4d4d; font-weight: bold;"><?php echo htmlspecialchars($order_data['Payment_Method']); ?></td>
                        </tr>
                        <tr>
                            <td style="padding: 5px 0; font-weight: bold;">Ghi chú:</td>
                            <td style="padding: 5px 0; color: #ccc; font-style: italic;"><?php echo htmlspecialchars($order_data['Notes'] ?? 'Không có.'); ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <?php endif; ?>
    </main>
    
<?php
include 'footer.php'; 
?>