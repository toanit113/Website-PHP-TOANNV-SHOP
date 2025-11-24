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
    $name = trim($_POST['name']);
    $price = (float)$_POST['price'];
    $quantity = (int)$_POST['quantity'];
    $category_id = (int)$_POST['category_id'];
    $description = $_POST['description'];
    
    // Biến lưu tên file ảnh
    $image_file_name = null;

    // XỬ LÝ UPLOAD ẢNH
    if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
        $target_dir = "../images/"; // Thư mục lưu ảnh (Nằm ngoài thư mục admin/)
        $image_file_name = time() . '_' . basename($_FILES["image"]["name"]); // Tạo tên file độc nhất
        $target_file = $target_dir . $image_file_name;
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        // Kiểm tra định dạng file
        if ($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg") {
            header("Location: add_product.php?error=" . urlencode("Chỉ cho phép file JPG, JPEG, PNG."));
            exit();
        }

        // Thực hiện upload
        if (!move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
            header("Location: add_product.php?error=" . urlencode("Lỗi khi tải ảnh lên."));
            exit();
        }
    } else {
        header("Location: add_product.php?error=" . urlencode("Vui lòng chọn ảnh sản phẩm."));
        exit();
    }
    
    // CHÈN DỮ LIỆU VÀO CSDL (Dùng Prepared Statements)
    $sql = "INSERT INTO Products (Name, Description, Price, Quantity, Image, Category_Id, Create_at) 
            VALUES (?, ?, ?, ?, ?, ?, NOW())";
    
    // Sửa lỗi: Nếu Price trong CSDL là DECIMAL(10,2), dùng 'd'
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssdiis", $name, $description, $price, $quantity, $image_file_name, $category_id);
    
    if ($stmt->execute()) {
        $stmt->close();
        $conn->close();
        header("Location: product_list.php?msg=" . urlencode("Thêm sản phẩm thành công!"));
        exit();
    } else {
        $error = "Lỗi CSDL: " . $stmt->error;
        $stmt->close();
        $conn->close();
        header("Location: add_product.php?error=" . urlencode($error));
        exit();
    }
} else {
    header("Location: add_product.php");
    exit();
}
?>