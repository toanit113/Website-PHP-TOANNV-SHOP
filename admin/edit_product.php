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

// 1. TẢI THÔNG TIN SẢN PHẨM CẦN SỬA
$stmt_product = $conn->prepare("SELECT * FROM Products WHERE Product_Id = ?");
$stmt_product->bind_param("i", $product_id);
$stmt_product->execute();
$product = $stmt_product->get_result()->fetch_assoc();
$stmt_product->close();

if (!$product) {
    header("Location: product_list.php?error=" . urlencode("Sản phẩm không tồn tại."));
    exit();
}

// 2. TẢI DANH MỤC SẢN PHẨM
$sql_categories = "SELECT Category_Id, Name FROM Categories ORDER BY Name ASC";
$categories = $conn->query($sql_categories)->fetch_all(MYSQLI_ASSOC);
$conn->close();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Admin - Sửa Sản phẩm #<?php echo $product_id; ?></title>
    <link rel="stylesheet" href="../css/style.css"> 
    <style> /* Dùng lại style của add_product.php */ </style>
</head>
<body>
    <header class="main-header" style="background-color: #000; padding: 10px; text-align: center;">
        <h2 style="color: #ff416c;">ADMIN DASHBOARD</h2>
    </header>
    <main class="admin-layout">
        <a href="product_list.php" style="color: #00bcd4;">← Quay lại Danh sách Sản phẩm</a>
        <h1>✏️ Sửa Sản phẩm: <?php echo htmlspecialchars($product['Name']); ?></h1>
        
        <?php if (isset($_GET['error'])): ?><p style="color: red;"><?php echo htmlspecialchars($_GET['error']); ?></p><?php endif; ?>

        <form action="edit_product_process.php" method="POST" enctype="multipart/form-data" class="product-form">
            <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
            <input type="hidden" name="current_image" value="<?php echo htmlspecialchars($product['Image']); ?>">
            
            <label for="name">Tên sản phẩm:</label>
            <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($product['Name']); ?>" required>
            
            <label for="price">Giá (VNĐ):</label>
            <input type="number" id="price" name="price" step="0.01" min="0" value="<?php echo $product['Price']; ?>" required>
            
            <label for="quantity">Số lượng tồn kho:</label>
            <input type="number" id="quantity" name="quantity" min="0" value="<?php echo $product['Quantity']; ?>" required>
            
            <label for="category_id">Danh mục:</label>
            <select id="category_id" name="category_id" required>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat['Category_Id']; ?>" 
                            <?php echo ($cat['Category_Id'] == $product['Category_Id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat['Name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            
            <label for="image">Ảnh sản phẩm (Để trống nếu không thay đổi):</label>
            <input type="file" id="image" name="image" accept="image/*">
            <?php if (!empty($product['Image'])): ?>
                <p style="margin-top: 5px;">Ảnh hiện tại: <img src="../images/<?php echo htmlspecialchars($product['Image']); ?>" style="width: 100px; height: 100px; object-fit: cover; border: 1px solid #444;"></p>
            <?php endif; ?>
            
            <label for="description">Mô tả chi tiết:</label>
            <textarea id="description" name="description" rows="6"><?php echo htmlspecialchars($product['Description']); ?></textarea>
            
            <button type="submit">CẬP NHẬT SẢN PHẨM</button>
        </form>
    </main>
</body>
</html>