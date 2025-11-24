<?php
// === LOGIC XỬ LÝ THANH TOÁN ===

// Bắt đầu session và kiểm tra phương thức POST
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header('Location: index.php');
    exit();
}

// Kiểm tra giỏ hàng trống
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    $_SESSION['error_message'] = "Giỏ hàng trống, không thể thanh toán.";
    header('Location: cart.php');
    exit();
}

// 1. Kết nối Database và Bắt đầu Transaction
include 'db_connect.php'; 

// Thiết lập chế độ tự động commit = FALSE để bắt đầu transaction
$conn->autocommit(FALSE);
$transaction_successful = true;

// 2. Lấy dữ liệu POST từ form
$shipping_name = trim($_POST['name'] ?? '');
$shipping_phone = trim($_POST['phone'] ?? '');
$shipping_address = trim($_POST['address'] ?? '');
$payment_method = $_POST['payment_method'] ?? 'COD';
$notes = trim($_POST['notes'] ?? '');

// Kiểm tra dữ liệu bắt buộc (có thể thêm kiểm tra regex cho phone)
if (empty($shipping_name) || empty($shipping_phone) || empty($shipping_address)) {
    $_SESSION['error_message'] = "Vui lòng điền đầy đủ Họ tên, Số điện thoại và Địa chỉ.";
    $transaction_successful = false;
    goto end_transaction; // Chuyển đến phần kết thúc transaction
}

// 3. Lấy thông tin chi tiết sản phẩm và tính tổng tiền
$cart_items = $_SESSION['cart'];
$total_amount = 0;
$products_data = [];
$product_ids = array_keys($cart_items);
$placeholders = str_repeat('?,', count($product_ids) - 1) . '?';

try {
    // Truy vấn thông tin sản phẩm (Giá và Tồn kho)
    $sql_products = "SELECT Product_Id, Price, Stock_Quantity FROM Products WHERE Product_Id IN ($placeholders)";
    $stmt_products = $conn->prepare($sql_products);
    $types = str_repeat('i', count($product_ids));
    $stmt_products->bind_param($types, ...$product_ids);
    $stmt_products->execute();
    $result_products = $stmt_products->get_result();

    if ($result_products->num_rows != count($product_ids)) {
        // Có sản phẩm trong giỏ không còn tồn tại trong DB
        throw new Exception("Có lỗi xảy ra: Sản phẩm trong giỏ không hợp lệ.");
    }

    while ($row = $result_products->fetch_assoc()) {
        $product_id = $row['Product_Id'];
        $quantity = $cart_items[$product_id];
        
        // Kiểm tra tồn kho lần cuối
        if ($quantity > $row['Stock_Quantity']) {
            throw new Exception("Lỗi: Sản phẩm 'ID: $product_id' không đủ hàng. Tồn kho hiện tại: " . $row['Stock_Quantity']);
        }
        
        $price_at_order = $row['Price'];
        $subtotal = $price_at_order * $quantity;
        $total_amount += $subtotal;
        
        $products_data[] = [
            'id' => $product_id,
            'qty' => $quantity,
            'price' => $price_at_order,
            'subtotal' => $subtotal
        ];
    }
    $stmt_products->close();
    
    // 4. Lưu vào bảng Orders (Bước 1 của Transaction)
    $user_id = $_SESSION['user_id'] ?? null; // Lấy User_Id nếu đã đăng nhập
    $total_final = $total_amount; // Giả định phí ship = 0
    $status_id = 1; // 1 = Mới

    $stmt_order = $conn->prepare("
        INSERT INTO Orders (User_Id, Total_Amount, Status_Id, Shipping_Name, Shipping_Phone, Shipping_Address, Payment_Method, Notes) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt_order->bind_param(
        "idsissss", 
        $user_id, 
        $total_final, 
        $status_id, 
        $shipping_name, 
        $shipping_phone, 
        $shipping_address, 
        $payment_method, 
        $notes
    );
    if (!$stmt_order->execute()) {
        throw new Exception("Lỗi khi tạo đơn hàng chính.");
    }
    $order_id = $conn->insert_id; // Lấy Order_Id vừa tạo
    $stmt_order->close();

    // 5. Lưu vào bảng Order_Details và Cập nhật Tồn kho (Bước 2 của Transaction)
    foreach ($products_data as $item) {
        
        // --- Lưu vào Order_Details ---
        $stmt_detail = $conn->prepare("
            INSERT INTO Order_Details (Order_Id, Product_Id, Quantity, Price_At_Order, Subtotal) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt_detail->bind_param(
            "iidds", 
            $order_id, 
            $item['id'], 
            $item['qty'], 
            $item['price'],
            $item['subtotal']
        );
        if (!$stmt_detail->execute()) {
            throw new Exception("Lỗi khi lưu chi tiết đơn hàng.");
        }
        $stmt_detail->close();

        // --- Cập nhật tồn kho (Trừ Stock_Quantity) ---
        $stmt_stock = $conn->prepare("
            UPDATE Products SET Stock_Quantity = Stock_Quantity - ? WHERE Product_Id = ?
        ");
        $stmt_stock->bind_param("ii", $item['qty'], $item['id']);
        if (!$stmt_stock->execute()) {
            throw new Exception("Lỗi khi cập nhật tồn kho.");
        }
        $stmt_stock->close();
    }

    // 6. Nếu tất cả thành công, Commit Transaction và xóa giỏ hàng
    $conn->commit();
    
    // Xóa giỏ hàng khỏi Session
    unset($_SESSION['cart']); 
    
    // Chuyển hướng đến trang thành công
    $_SESSION['success_message'] = "Đơn hàng #$order_id của bạn đã được đặt thành công!";
    $_SESSION['last_order_id'] = $order_id; // Lưu ID đơn hàng để hiển thị
    header('Location: order_success.php');
    exit();

} catch (Exception $e) {
    // Nếu có bất kỳ lỗi nào, Rollback Transaction
    $conn->rollback();
    $_SESSION['error_message'] = "Lỗi Thanh toán: " . $e->getMessage() . " Đơn hàng chưa được ghi nhận.";
    $transaction_successful = false;
}

end_transaction:
// Đặt lại chế độ tự động commit và đóng kết nối
$conn->autocommit(TRUE);
$conn->close();

if (!$transaction_successful) {
    header('Location: checkout.php');
    exit();
}
?>