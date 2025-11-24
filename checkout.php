<?php
// === 1. LOGIC PHP & KẾT NỐI DB ===
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db_connect.php'; 

// Kiểm tra giỏ hàng
if (empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit();
}

$page_title = 'Thanh Toán - LOGO GAMING';
$error_msg = '';

// Tính tổng tiền trước để hiển thị và lưu DB
$cart_total = 0;
foreach ($_SESSION['cart'] as $item) {
    $cart_total += $item['price'] * $item['quantity'];
}

// XỬ LÝ ĐẶT HÀNG
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_btn'])) {
    $fullname = trim($_POST['fullname']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $note = trim($_POST['note']);
    $payment_method = $_POST['payment_method'];
    
    // Validate cơ bản
    if (empty($fullname) || empty($phone) || empty($address)) {
        $error_msg = "Vui lòng điền đầy đủ thông tin nhận hàng.";
    } else {
        $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : NULL;
        
        // 1. Insert Orders
        $sql_order = "INSERT INTO Orders (User_Id, Order_Date, Total_Amount, Shipping_Address, Phone_Number, Recipient_Name, Payment_Method, Status, Notes) 
                      VALUES (?, NOW(), ?, ?, ?, ?, ?, 'Pending', ?)";
        
        $stmt = $conn->prepare($sql_order);
        if ($stmt) {
            $stmt->bind_param("idsssss", $user_id, $cart_total, $address, $phone, $fullname, $payment_method, $note);
            
            if ($stmt->execute()) {
                $order_id = $conn->insert_id;
                $stmt->close();

                // 2. Insert Order_Details
                $sql_detail = "INSERT INTO Order_Details (Order_Id, Product_Id, Quantity, Price_At_Order) VALUES (?, ?, ?, ?)";
                $stmt_detail = $conn->prepare($sql_detail);
                
                if ($stmt_detail) {
                    foreach ($_SESSION['cart'] as $item) {
                        $stmt_detail->bind_param("iiid", $order_id, $item['id'], $item['quantity'], $item['price']);
                        $stmt_detail->execute();
                    }
                    $stmt_detail->close();
                }
                
                // 3. Xóa giỏ hàng & Chuyển hướng
                unset($_SESSION['cart']);
                header("Location: order_success.php?id=" . $order_id);
                exit();
            } else {
                $error_msg = "Lỗi tạo đơn hàng: " . $stmt->error;
            }
        } else {
            $error_msg = "Lỗi hệ thống: " . $conn->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    
    <link rel="stylesheet" href="css/style.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet"> 

    <style>
        /* === GLOBAL STYLES (Đồng bộ với Cart) === */
        body { background-color: #121212; color: #e0e0e0; font-family: 'Open Sans', sans-serif; }
        .checkout-wrapper { max-width: 1200px; margin: 30px auto; padding: 0 15px; }

        /* Progress Bar */
        .progress-steps { display: flex; justify-content: center; margin-bottom: 40px; }
        .step { display: flex; align-items: center; gap: 10px; color: #555; font-weight: 600; font-family: 'Poppins', sans-serif; }
        .step.active { color: #ff2e63; }
        .step.completed { color: #08d9d6; } /* Bước đã qua */
        .step span { width: 30px; height: 30px; border-radius: 50%; background: #333; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 14px; border: 2px solid #555; }
        .step.active span { background: #ff2e63; border-color: #ff2e63; }
        .step.completed span { background: #08d9d6; border-color: #08d9d6; color: #000; }
        .step-line { width: 60px; height: 2px; background: #333; margin: 0 15px; }

        /* Layout 2 Cột */
        .checkout-layout { display: flex; gap: 30px; flex-wrap: wrap; }
        .checkout-form-col { flex: 2; min-width: 500px; }
        .checkout-summary-col { flex: 1; min-width: 350px; }

        /* Form Styles */
        .form-card { background: #1e1e1e; padding: 30px; border-radius: 8px; border: 1px solid #333; }
        .section-header { font-family: 'Poppins', sans-serif; font-size: 1.2em; border-bottom: 1px solid #333; padding-bottom: 15px; margin-bottom: 25px; color: #fff; display: flex; align-items: center; gap: 10px; }
        
        .form-group { margin-bottom: 20px; }
        .form-label { display: block; margin-bottom: 8px; font-weight: 600; color: #ccc; }
        .form-control { width: 100%; padding: 12px; background: #121212; border: 1px solid #444; border-radius: 4px; color: #fff; font-size: 1em; box-sizing: border-box; transition: 0.3s; }
        .form-control:focus { border-color: #ff2e63; outline: none; box-shadow: 0 0 5px rgba(255, 46, 99, 0.3); }
        textarea.form-control { resize: vertical; min-height: 80px; }

        /* Payment Methods */
        .payment-option { display: flex; align-items: center; gap: 10px; padding: 15px; border: 1px solid #444; border-radius: 6px; cursor: pointer; margin-bottom: 10px; transition: 0.2s; background: #252525; }
        .payment-option:hover { border-color: #08d9d6; }
        .payment-option input { accent-color: #08d9d6; transform: scale(1.2); }
        
        /* Summary Card (Sticky) */
        .summary-card { background: #1e1e1e; padding: 25px; border-radius: 8px; border: 1px solid #333; position: sticky; top: 20px; border-top: 3px solid #ff2e63; }
        .summary-item { display: flex; justify-content: space-between; margin-bottom: 15px; color: #ccc; font-size: 0.95em; align-items: center; }
        .summary-item-img { width: 50px; height: 50px; object-fit: cover; border-radius: 4px; border: 1px solid #444; margin-right: 10px; }
        .summary-item-info { display: flex; align-items: center; }
        .divider { height: 1px; background: #333; margin: 15px 0; }
        
        .total-row { display: flex; justify-content: space-between; font-size: 1.3em; font-weight: bold; color: #ff2e63; margin-top: 10px; }
        
        .btn-order { display: block; width: 100%; background: #28a745; color: white; text-align: center; padding: 15px; border: none; border-radius: 6px; font-weight: bold; text-transform: uppercase; margin-top: 25px; cursor: pointer; transition: 0.3s; font-size: 1.1em; }
        .btn-order:hover { background: #218838; box-shadow: 0 0 15px rgba(40, 167, 69, 0.4); }

        .error-alert { background: rgba(220, 53, 69, 0.1); border: 1px solid #dc3545; color: #ff6b6b; padding: 15px; border-radius: 6px; margin-bottom: 20px; }

        @media (max-width: 768px) {
            .checkout-layout { flex-direction: column; }
            .checkout-form-col, .checkout-summary-col { min-width: 100%; }
        }
    </style>
</head>
<body>

    <?php include 'header.php'; ?>

    <main class="checkout-wrapper">
        <div class="progress-steps">
            <div class="step completed"><span class="fas fa-check"></span> Giỏ hàng</div>
            <div class="step-line" style="background: #08d9d6;"></div>
            <div class="step active"><span>2</span> Thanh toán</div>
            <div class="step-line"></div>
            <div class="step"><span>3</span> Hoàn tất</div>
        </div>

        <form action="checkout.php" method="POST" class="checkout-layout">
            
            <div class="checkout-form-col">
                <?php if ($error_msg): ?>
                    <div class="error-alert">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error_msg; ?>
                    </div>
                <?php endif; ?>

                <div class="form-card">
                    <div class="section-header">
                        <i class="fas fa-map-marker-alt" style="color: #08d9d6;"></i> THÔNG TIN GIAO HÀNG
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Họ và tên người nhận (*)</label>
                        <input type="text" name="fullname" class="form-control" placeholder="Ví dụ: Nguyễn Văn A" required value="<?php echo isset($_POST['fullname']) ? htmlspecialchars($_POST['fullname']) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Số điện thoại liên hệ (*)</label>
                        <input type="text" name="phone" class="form-control" placeholder="Ví dụ: 0912 345 678" required value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Địa chỉ giao hàng chi tiết (*)</label>
                        <textarea name="address" class="form-control" rows="3" placeholder="Số nhà, Tên đường, Phường/Xã, Quận/Huyện..." required><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?></textarea>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Ghi chú đơn hàng (Tùy chọn)</label>
                        <textarea name="note" class="form-control" rows="2" placeholder="Ví dụ: Giao hàng giờ hành chính, gọi trước khi giao..."><?php echo isset($_POST['note']) ? htmlspecialchars($_POST['note']) : ''; ?></textarea>
                    </div>
                </div>

                <div class="form-card" style="margin-top: 30px;">
                    <div class="section-header">
                        <i class="fas fa-credit-card" style="color: #ffc107;"></i> PHƯƠNG THỨC THANH TOÁN
                    </div>
                    
                    <label class="payment-option">
                        <input type="radio" name="payment_method" value="COD" checked>
                        <span>
                            <div style="font-weight:bold; color:white;">Thanh toán khi nhận hàng (COD)</div>
                            <div style="font-size:0.85em; color:#999;">Bạn chỉ phải thanh toán khi shipper giao hàng đến.</div>
                        </span>
                    </label>

                    <label class="payment-option">
                        <input type="radio" name="payment_method" value="Chuyển Khoản Ngân Hàng">
                        <span>
                            <div style="font-weight:bold; color:white;">Chuyển khoản Ngân hàng (VietQR)</div>
                            <div style="font-size:0.85em; color:#999;">Quét mã QR để thanh toán nhanh chóng, an toàn.</div>
                        </span>
                    </label>
                </div>
            </div>

            <div class="checkout-summary-col">
                <div class="summary-card">
                    <div class="section-header" style="border-bottom:none; margin-bottom:10px;">
                        ĐƠN HÀNG CỦA BẠN
                    </div>
                    <div class="divider"></div>
                    
                    <div style="max-height: 300px; overflow-y: auto; padding-right: 5px;">
                        <?php foreach ($_SESSION['cart'] as $item): ?>
                            <div class="summary-item">
                                <div class="summary-item-info">
                                    <img src="<?php echo htmlspecialchars($item['image'] ?? 'images/no-image.png'); ?>" class="summary-item-img">
                                    <div>
                                        <div style="font-weight:bold; color:white; line-height:1.2;"><?php echo htmlspecialchars($item['name']); ?></div>
                                        <div style="color:#999; font-size:0.85em;">SL: <?php echo $item['quantity']; ?></div>
                                    </div>
                                </div>
                                <div style="font-weight:bold;"><?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?>₫</div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="divider"></div>
                    
                    <div class="summary-item">
                        <span>Tạm tính</span>
                        <span><?php echo number_format($cart_total, 0, ',', '.'); ?>₫</span>
                    </div>
                    <div class="summary-item">
                        <span>Phí vận chuyển</span>
                        <span style="color:#08d9d6;">Miễn phí</span>
                    </div>
                    
                    <div class="divider"></div>
                    
                    <div class="total-row">
                        <span>Tổng cộng</span>
                        <span><?php echo number_format($cart_total, 0, ',', '.'); ?>₫</span>
                    </div>

                    <button type="submit" name="order_btn" class="btn-order">
                        ĐẶT HÀNG NGAY <i class="fas fa-arrow-right"></i>
                    </button>
                    
                    <div style="text-align:center; margin-top:15px; font-size:0.85em; color:#777;">
                        <i class="fas fa-shield-alt"></i> Thông tin của bạn được bảo mật tuyệt đối.
                    </div>
                </div>
            </div>

        </form>
    </main>

    <?php include 'footer.php'; ?>

</body>
</html>