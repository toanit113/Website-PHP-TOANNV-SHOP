<?php
// checkout_process.php - XỬ LÝ THANH TOÁN

// === KHỞI TẠO VÀ KẾT NỐI ===
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Giả định 'db_connect.php' tồn tại và khởi tạo biến $conn
include 'db_connect.php'; 

// --- 1. Kiểm tra Giỏ hàng và POST data ---
// Nếu không phải POST hoặc giỏ hàng trống, chuyển hướng ngay lập tức (KHÔNG dùng Header/Footer)
if ($_SERVER["REQUEST_METHOD"] != "POST" || !isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    header('Location: cart.php?error=invalid_data');
    exit();
}

// Lấy thông tin người nhận từ form
$name = $_POST['name'];
$phone = $_POST['phone'];
$address = $_POST['address'];
$notes = $_POST['notes'] ?? '';
$payment_method = $_POST['payment_method'];
$total_amount = floatval($_POST['total_amount']); 

// Lấy User ID (Nếu đã đăng nhập, nếu không thì NULL)
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;

$conn->begin_transaction();
$success = true;
$error_message = '';

try {
    // --- 2. Ghi vào bảng 'orders' ---
    // Giả định order_status_id = 1 là 'Chờ xác nhận/Chờ chuyển khoản'
    $status_id = 1; 
    
    $stmt_order = $conn->prepare("INSERT INTO orders (User_Id, Order_Date, Total_Amount, Shipping_Address, Phone_Number, Recipient_Name, Payment_Method, Order_Status_Id, Notes) VALUES (?, NOW(), ?, ?, ?, ?, ?, ?, ?)");
    
    // Sử dụng 's' cho $notes (string)
    $stmt_order->bind_param("idsssssi", $user_id, $total_amount, $address, $phone, $name, $payment_method, $status_id, $notes);
    $stmt_order->execute();
    
    $order_id = $conn->insert_id;

    // --- 3. Ghi vào bảng 'order_details' ---
    $product_ids = array_column($_SESSION['cart'], 'product_id');
    // Đảm bảo array không rỗng trước khi implode
    if (empty($product_ids)) {
         throw new Exception("Giỏ hàng rỗng một cách bất thường trong quá trình xử lý chi tiết đơn hàng.");
    }
    $ids_string = implode(',', array_map('intval', $product_ids));
    
    // Tái truy vấn giá sản phẩm chính xác
    $sql_cart_data = "SELECT Product_Id, 
                      IF(Discount_Price IS NOT NULL AND Discount_Price < Price, Discount_Price, Price) AS item_price 
                      FROM Products 
                      WHERE Product_Id IN ($ids_string)";
    
    $result_data = $conn->query($sql_cart_data);
    $products_price = [];
    if ($result_data) {
        while ($row = $result_data->fetch_assoc()) {
            $products_price[$row['Product_Id']] = $row['item_price'];
        }
    } else {
        throw new Exception("Lỗi khi truy vấn giá sản phẩm.");
    }


    $stmt_detail = $conn->prepare("INSERT INTO order_details (Order_Id, Product_Id, Quantity, Unit_Price) VALUES (?, ?, ?, ?)");
    
    foreach ($_SESSION['cart'] as $item) {
        $product_id = $item['product_id'];
        $quantity = $item['quantity'];
        
        // Kiểm tra xem giá có tồn tại không
        if (!isset($products_price[$product_id])) {
             throw new Exception("Không tìm thấy giá cho sản phẩm ID: " . $product_id);
        }
        
        $unit_price = $products_price[$product_id]; 

        $stmt_detail->bind_param("iiid", $order_id, $product_id, $quantity, $unit_price);
        $stmt_detail->execute();
    }
    
    $conn->commit();
    
    // --- 4. Xóa giỏ hàng và chuyển hướng (Thành công) ---
    unset($_SESSION['cart']);
    $_SESSION['last_order_id'] = $order_id; // Lưu ID đơn hàng để hiển thị
    
    $conn->close();
    header('Location: order_complete.php');
    exit();

} catch (Exception $e) {
    // --- 5. Xử lý Lỗi (Thất bại) ---
    $conn->rollback();
    $success = false;
    $error_message = "Đã xảy ra lỗi trong quá trình xử lý đơn hàng: " . htmlspecialchars($e->getMessage());

    // Nếu có lỗi, KHÔNG CHUYỂN HƯỚNG ngay, mà hiển thị thông báo lỗi
}

// Nếu quá trình xử lý thất bại ($success == false), hiển thị trang lỗi thân thiện
if (!$success) {
    $conn->close();
    // Khai báo biến cho Header/Footer
    $page_title = 'Lỗi Đặt Hàng';
    $current_page = 'cart';
    
    // Bao gồm header
    include 'header.php'; 
    ?>
    <main class="container" style="min-height: 50vh; padding: 40px 0;">
        <h2 class="section-title" style="color: var(--color-secondary);">
            <i class="fas fa-exclamation-triangle"></i> LỖI XỬ LÝ ĐƠN HÀNG
        </h2>
        <div class="error-message" style="margin: 30px 0; font-size: 1.1em;">
            <p>Rất tiếc, đơn hàng của bạn đã không thể được xử lý thành công.</p>
            <p>Vui lòng thử lại. Nếu lỗi này tiếp tục xảy ra, xin hãy liên hệ với bộ phận hỗ trợ của chúng tôi.</p>
            
            <p style="margin-top: 15px; font-weight: bold; color: #fff;">Chi tiết lỗi hệ thống:</p>
            <blockquote style="border-left: 5px solid var(--color-secondary); padding-left: 15px; margin-top: 10px; color: var(--color-text-dim); background-color: #1a1a1a;">
                <?php echo $error_message; ?>
            </blockquote>
        </div>
        <p style="text-align: center;">
            <a href="cart.php" class="btn-primary" style="display: inline-block; padding: 12px 25px;">
                <i class="fas fa-arrow-left"></i> Quay lại Giỏ hàng và Thử lại
            </a>
        </p>
    </main>
    <?php
    // Bao gồm footer
    include 'footer.php'; 
    exit();
}
// Mã này chỉ chạy nếu $success == false. Nếu thành công, nó đã chuyển hướng và thoát (exit) ở Try block.
?>