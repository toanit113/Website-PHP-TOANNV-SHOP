<?php
// Bắt đầu session để truy cập vào giỏ hàng
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Lấy Product ID từ tham số GET (từ liên kết '❌' trên cart.php)
$product_id_to_remove = $_GET['id'] ?? null;

// Kiểm tra giỏ hàng và ID hợp lệ
if ($product_id_to_remove && isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
    
    // Ép kiểu ID về số nguyên để đảm bảo an toàn
    $product_id_to_remove = (int)$product_id_to_remove;
    
    // Kiểm tra xem sản phẩm có tồn tại trong giỏ hàng không
    if (isset($_SESSION['cart'][$product_id_to_remove])) {
        
        // Xóa sản phẩm khỏi giỏ hàng bằng cách hủy key trong mảng session
        unset($_SESSION['cart'][$product_id_to_remove]);
        
        // (Tùy chọn) Lưu thông báo thành công vào Session
        $_SESSION['success_message'] = "Đã xóa sản phẩm khỏi giỏ hàng thành công.";
    }
}

// Chuyển hướng người dùng trở lại trang Giỏ hàng
header('Location: cart.php');
exit();

// Bạn có thể thêm code để xử lý lỗi nếu ID không hợp lệ trước khi chuyển hướng
?>