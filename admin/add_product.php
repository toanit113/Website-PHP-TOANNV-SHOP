<?php
// ********** KIỂM TRA QUYỀN TRUY CẬP ADMIN **********
include '../db_connect.php'; 

if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}
// ****************************************************

// TẢI DANH MỤC SẢN PHẨM ĐỂ ĐƯA VÀO DROPDOWN
$sql_categories = "SELECT Category_Id, Name FROM Categories ORDER BY Name ASC";
$categories = $conn->query($sql_categories)->fetch_all(MYSQLI_ASSOC);
$conn->close();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Admin - Thêm Sản phẩm</title>
    <link rel="stylesheet" href="../css/style.css"> 
    <style>
        .admin-layout { padding: 20px; background-color: #1a1a1a; min-height: 100vh; color: white; }
        .product-form label { display: block; margin-top: 15px; font-weight: bold; }
        .product-form input[type="text"], 
        .product-form input[type="number"], 
        .product-form select, 
        .product-form textarea {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            background: #333;
            color: white;
            border: 1px solid #444;
            border-radius: 4px;
        }
        .product-form button { margin-top: 20px; padding: 10px 20px; background-color: #ff416c; color: white; border: none; cursor: pointer; }
    </style>
</head>
<body>
    <header class="main-header" style="background-color: #000; padding: 10px; text-align: center;">
        <h2 style="color: #ff416c;">ADMIN DASHBOARD</h2>
    </header>
    <main class="admin-layout">
        <a href="product_list.php" style="color: #00bcd4;">← Quay lại Danh sách Sản phẩm</a>
        <h1>➕ Thêm Sản phẩm Mới</h1>
        
        <?php if (isset($_GET['error'])): ?><p style="color: red;"><?php echo htmlspecialchars($_GET['error']); ?></p><?php endif; ?>

        <form action="add_product_process.php" method="POST" enctype="multipart/form-data" class="product-form">
            
            <label for="name">Tên sản phẩm:</label>
            <input type="text" id="name" name="name" required>
            
            <label for="price">Giá (VNĐ):</label>
            <input type="number" id="price" name="price" step="0.01" min="0" required>
            
            <label for="quantity">Số lượng tồn kho:</label>
            <input type="number" id="quantity" name="quantity" min="0" required>
            
            <label for="category_id">Danh mục:</label>
            <select id="category_id" name="category_id" required>
                <option value="">-- Chọn Danh mục --</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat['Category_Id']; ?>"><?php echo htmlspecialchars($cat['Name']); ?></option>
                <?php endforeach; ?>
            </select>
            
            <label for="image">Ảnh sản phẩm (File):</label>
            <input type="file" id="image" name="image" accept="image/*" required>
            
            <label for="description">Mô tả chi tiết:</label>
            <textarea id="description" name="description" rows="6"></textarea>
            
            <button type="submit">THÊM SẢN PHẨM</button>
        </form>
    </main>
</body>
</html>