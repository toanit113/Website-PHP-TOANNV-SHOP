<?php
include '../db_connect.php'; 

// ********** KIỂM TRA QUYỀN TRUY CẬP ADMIN **********
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}
// ****************************************************

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Lấy và làm sạch dữ liệu
    $product_id = (int)$_POST['product_id'];
    $name = trim($_POST['name']);
    $price = (float)$_POST['price'];
    $quantity = (int)$_POST['quantity'];
    $category_id = (int)$_POST['category_id'];
    $description = $_POST['description'];
    $current_image = $_POST['current_image']; // Tên ảnh cũ
    
    $image_file_name = $current_image; // Mặc định giữ lại ảnh cũ

    // 1. XỬ LÝ UPLOAD ẢNH MỚI (Nếu có)
    if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK && $_FILES['image']['size'] > 0) {
        $target_dir = "../images/";
        $new_image_file_name = time() . '_' . basename($_FILES["image"]["name"]);
        $target_file = $target_dir . $new_image_file_name;
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        if ($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg") {
            header("Location: edit_product.php?id=$product_id&error=" . urlencode("Chỉ cho phép file JPG, JPEG, PNG."));
            exit();
        }

        if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
            // Xóa ảnh cũ nếu upload thành công và ảnh cũ tồn tại
            if (!empty($current_image) && file_exists($target_dir . $current_image)) {
                unlink($target_dir . $current_image);
            }
            $image_file_name = $new_image_file_name;
        } else {
            header("Location: edit_product.php?id=$product_id&error=" . urlencode("Lỗi khi tải ảnh mới lên."));
            exit();
        }
    }
    
    // 2. CẬP NHẬT DỮ LIỆU VÀO CSDL (Dùng Prepared Statements)
    $sql = "UPDATE Products SET Name=?, Description=?, Price=?, Quantity=?, Image=?, Category_Id=? WHERE Product_Id=?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssdiisi", $name, $description, $price, $quantity, $image_file_name, $category_id, $product_id);
    
    if ($stmt->execute()) {
        $stmt->close();
        $conn->close();
        header("Location: product_list.php?msg=" . urlencode("Cập nhật sản phẩm #$product_id thành công!"));
        exit();
    } else {
        $error = "Lỗi CSDL: " . $stmt->error;
        $stmt->close();
        $conn->close();
        header("Location: edit_product.php?id=$product_id&error=" . urlencode($error));
        exit();
    }
} else {
    header("Location: product_list.php");
    exit();
}
?>