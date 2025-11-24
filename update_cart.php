<?php
// Bắt đầu session để truy cập vào giỏ hàng
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Kiểm tra xem dữ liệu POST hợp lệ và có chứa mảng số lượng (qty) hay không
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['qty']) && is_array($_POST['qty'])) {
    
    // Lấy mảng số lượng từ POST (key là product_id, value là quantity)
    $new_quantities = $_POST['qty'];
    
    // Khởi tạo giỏ hàng nếu chưa có
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    // Mở kết nối database để kiểm tra tồn kho (quan trọng)
    include 'db_connect.php'; 
    $db_connection_needed = true; 

    $update_count = 0;
    
    foreach ($new_quantities as $product_id_str => $quantity_str) {
        
        $product_id = (int)$product_id_str;
        $new_quantity = (int)$quantity_str;
        
        // --- XỬ LÝ KIỂM TRA TỒN KHO (Tối ưu) ---
        // Bạn chỉ nên kiểm tra tồn kho khi có thay đổi số lượng
        
        if ($new_quantity > 0) {
            
            // 2. Lấy số lượng tồn kho hiện tại từ Database
            // (Chỉ truy vấn nếu sản phẩm có trong giỏ, hoặc nếu bạn muốn cập nhật)
            $stmt = $conn->prepare("SELECT Stock_Quantity FROM Products WHERE Product_Id = ?");
            $stmt->bind_param("i", $product_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $product_data = $result->fetch_assoc();
            $stmt->close();
            
            if ($product_data) {
                $max_stock = $product_data['Stock_Quantity'];
                
                // 3. Giới hạn số lượng không vượt quá tồn kho
                if ($new_quantity > $max_stock) {
                    $new_quantity = $max_stock; // Giới hạn số lượng
                    // (Tùy chọn) Lưu thông báo lỗi vào Session
                    $_SESSION['error_message'] = "Đã giới hạn số lượng sản phẩm #$product_id do vượt quá tồn kho ($max_stock).";
                }
                
                // 4. Cập nhật số lượng mới vào Session giỏ hàng
                $_SESSION['cart'][$product_id] = $new_quantity;
                $update_count++;

            } else {
                // Sản phẩm không tồn tại trong DB, xóa khỏi giỏ
                 unset($_SESSION['cart'][$product_id]);
            }
        
        } elseif ($new_quantity <= 0 && isset($_SESSION['cart'][$product_id])) {
            // 5. Nếu số lượng là 0 (hoặc âm), xóa sản phẩm khỏi giỏ hàng
            unset($_SESSION['cart'][$product_id]);
            $update_count++;
        }
    }
    
    // Đóng kết nối DB sau khi xử lý xong
    if ($db_connection_needed) {
        $conn->close();
    }
    
    if ($update_count > 0 && !isset($_SESSION['error_message'])) {
        $_SESSION['success_message'] = "Giỏ hàng đã được cập nhật thành công.";
    }

} else {
    // Xử lý nếu truy cập không hợp lệ
    $_SESSION['error_message'] = "Lỗi: Dữ liệu cập nhật giỏ hàng không hợp lệ.";
}

// Chuyển hướng người dùng trở lại trang Giỏ hàng
header('Location: cart.php');
exit();
?>