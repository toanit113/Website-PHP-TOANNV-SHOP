<?php
include '../db_connect.php'; 

// ********** KIỂM TRA QUYỀN TRUY CẬP ADMIN **********
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}
// ****************************************************

$product_id = (int)$_GET['id'] ?? 0;

if ($product_id == 0) {
    header("Location: product_list.php?error=" . urlencode("ID sản phẩm không hợp lệ."));
    exit();
}

// BẮT ĐẦU TRANSACTION để đảm bảo tính toàn vẹn (ví dụ: nếu sản phẩm có trong Order_detail, bạn có thể cân nhắc xóa hoặc đặt khóa ngoại RESTRICT)
$conn->begin_transaction();
try {
    
    // 1. TẢI TÊN ẢNH ĐỂ XÓA FILE VẬT LÝ SAU
    $stmt_img = $conn->prepare("SELECT Image FROM Products WHERE Product_Id = ?");
    $stmt_img->bind_param("i", $product_id);
    $stmt_img->execute();
    $result = $stmt_img->get_result();
    $product = $result->fetch_assoc();
    $image_to_delete = $product['Image'] ?? null;
    $stmt_img->close();

    // 2. XÓA SẢN PHẨM TRONG BẢNG PRODUCTS (và các bảng liên quan như Cart, Comment nếu chưa có FOREIGN KEY ON DELETE CASCADE)
    // Lưu ý: Nếu CSDL của bạn có khóa ngoại ON DELETE CASCADE (ví dụ: xóa sản phẩm trong Cart, Order_detail), chỉ cần xóa Products.
    
    // Giả định bạn cần xóa thủ công Cart và Comment trước Products
    $conn->query("DELETE FROM Cart WHERE product_id = $product_id");
    $conn->query("DELETE FROM Comments WHERE product_id = $product_id");
    
    $stmt_delete = $conn->prepare("DELETE FROM Products WHERE Product_Id = ?");
    $stmt_delete->bind_param("i", $product_id);
    
    if (!$stmt_delete->execute()) {
        throw new Exception("Lỗi khi xóa sản phẩm khỏi CSDL.");
    }
    $stmt_delete->close();
    
    // 3. XÓA FILE ẢNH VẬT LÝ
    $target_dir = "../images/";
    if (!empty($image_to_delete) && file_exists($target_dir . $image_to_delete)) {
        unlink($target_dir . $image_to_delete);
    }

    $conn->commit();
    $conn->close();
    header("Location: product_list.php?msg=" . urlencode("Xóa sản phẩm #$product_id thành công."));
    exit();

} catch (Exception $e) {
    $conn->rollback();
    $conn->close();
    header("Location: product_list.php?error=" . urlencode("Xóa thất bại: " . $e->getMessage()));
    exit();
}
?>