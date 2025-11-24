<?php
// BẮT ĐẦU SESSION
session_start();

// Thiết lập giỏ hàng nếu chưa có
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Kiểm tra xem có nhận được Product_Id không
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $product_id = intval($_GET['id']);
    
    // Số lượng mặc định là 1 (có thể thay đổi)
    $quantity = 1;
    
    // --- Xử lý Logic Thêm Sản phẩm ---
    
    $found = false;
    // 1. Nếu sản phẩm đã có trong giỏ, tăng số lượng
    foreach ($_SESSION['cart'] as $key => &$item) {
        if ($item['product_id'] == $product_id) {
            $item['quantity'] += $quantity;
            $found = true;
            break;
        }
    }
    
    // 2. Nếu sản phẩm chưa có trong giỏ, thêm mới
    if (!$found) {
        $_SESSION['cart'][] = [
            'product_id' => $product_id,
            'quantity' => $quantity
        ];
    }
    
    // Chuyển hướng người dùng về trang Giỏ hàng hoặc trang Chi tiết sản phẩm
    // Tùy chọn: Gửi kèm thông báo thành công nếu cần
    header('Location: cart.php'); 
    exit();
    
} else {
    // Nếu không có ID, chuyển hướng về trang chủ
    header('Location: index.php');
    exit();
}
?>