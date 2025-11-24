<?php
// === LOGIC TRANG DANH SÁCH SẢN PHẨM ADMIN ===

include 'auth_check.php'; 
$page_title = 'Quản lý Sản phẩm';
$products = [];
$error_message = '';
$success_message = '';

// --- Xử lý Xóa Sản phẩm ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_product'])) {
    $product_id = $_POST['delete_id'] ?? null;
    $image_path = $_POST['image_path'] ?? null;

    if ($product_id && is_numeric($product_id)) {
        
        // Bắt đầu Transaction để đảm bảo tính toàn vẹn
        $conn->autocommit(FALSE);
        $delete_successful = true;

        try {
            // 1. Xóa chi tiết đơn hàng liên quan (ON DELETE CASCADE nên có thể không cần)
            // Lệnh này có thể bỏ qua nếu khóa ngoại được cấu hình đúng:
            // $conn->query("DELETE FROM Order_Details WHERE Product_Id = $product_id"); 

            // 2. Xóa sản phẩm
            $stmt = $conn->prepare("DELETE FROM Products WHERE Product_Id = ?");
            $stmt->bind_param("i", $product_id);
            if (!$stmt->execute()) {
                throw new Exception("Lỗi khi xóa sản phẩm chính.");
            }
            $stmt->close();

            // 3. Xóa ảnh sản phẩm (Tùy chọn, cần xử lý đường dẫn tương đối)
            if ($image_path && file_exists('../' . $image_path) && $image_path !== 'images/default.jpg') {
                unlink('../' . $image_path);
            }
            
            $conn->commit();
            $success_message = "Đã xóa sản phẩm ID #$product_id thành công!";
            
        } catch (Exception $e) {
            $conn->rollback();
            $error_message = "Lỗi khi xóa sản phẩm: " . $e->getMessage();
            $delete_successful = false;
        } finally {
            $conn->autocommit(TRUE);
        }
    } else {
        $error_message = "ID sản phẩm cần xóa không hợp lệ.";
    }
}


// --- Lấy danh sách Sản phẩm để hiển thị ---
$sql_products = "
    SELECT 
        P.*, 
        C.Name AS CategoryName
    FROM 
        Products P
    LEFT JOIN 
        Categories C ON P.Category_Id = C.Category_Id
    ORDER BY 
        P.Product_Id DESC
";
$result_products = $conn->query($sql_products);

if ($result_products) {
    $products = $result_products->fetch_all(MYSQLI_ASSOC);
}


include 'header.php'; 
?>

    <h1 style="color: #2c3e50;">Quản lý Sản phẩm</h1>
    
    <div style="margin-bottom: 20px; text-align: right;">
        <a href="product_form.php" style="background-color: #1abc9c; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; font-weight: bold;">
            ➕ Thêm Sản phẩm mới
        </a>
    </div>

    <?php if ($error_message): ?>
        <div style="background-color: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin-bottom: 20px;"><?php echo $error_message; ?></div>
    <?php endif; ?>
    <?php if ($success_message): ?>
        <div style="background-color: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin-bottom: 20px;"><?php echo $success_message; ?></div>
    <?php endif; ?>

    <div class="admin-box">
        <div style="max-height: 70vh; overflow-y: auto;">
        <table>
            <thead>
                <tr>
                    <th style="width: 50px;">ID</th>
                    <th style="width: 80px;">Ảnh</th>
                    <th style="width: 250px;">Tên Sản phẩm</th>
                    <th style="width: 150px;">Danh mục</th>
                    <th style="width: 100px; text-align: right;">Giá</th>
                    <th style="width: 100px; text-align: center;">Tồn kho</th>
                    <th style="width: 150px;">Hành Động</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($products)): ?>
                    <?php foreach ($products as $p): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($p['Product_Id']); ?></td>
                        <td>
                            <img src="../<?php echo htmlspecialchars($p['Image_Path']); ?>" alt="<?php echo htmlspecialchars($p['Name']); ?>" style="width: 60px; height: 60px; object-fit: cover; border-radius: 4px;">
                        </td>
                        <td><?php echo htmlspecialchars($p['Name']); ?></td>
                        <td><?php echo htmlspecialchars($p['CategoryName'] ?? 'Chưa gán'); ?></td>
                        <td style="text-align: right; font-weight: bold; color: #e74c3c;"><?php echo number_format($p['Price'], 0, ',', '.'); ?> VNĐ</td>
                        <td style="text-align: center; color: <?php echo $p['Stock_Quantity'] < 5 ? '#e74c3c' : '#2980b9'; ?>; font-weight: bold;"><?php echo htmlspecialchars($p['Stock_Quantity']); ?></td>
                        <td>
                            <a href="product_form.php?edit_id=<?php echo htmlspecialchars($p['Product_Id']); ?>" style="color: #f39c12; margin-right: 10px;">Sửa</a>
                            
                            <form method="POST" action="products.php" style="display: inline;" onsubmit="return confirm('Xóa sản phẩm này sẽ xóa tất cả dữ liệu liên quan (chi tiết đơn hàng). Bạn có chắc chắn?');">
                                <input type="hidden" name="delete_id" value="<?php echo htmlspecialchars($p['Product_Id']); ?>">
                                <input type="hidden" name="image_path" value="<?php echo htmlspecialchars($p['Image_Path']); ?>">
                                <button type="submit" name="delete_product" style="color: #e74c3c; background: none; border: none; cursor: pointer; padding: 0;">Xóa</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="7" style="text-align: center;">Chưa có sản phẩm nào.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>

<?php
include 'footer.php'; 
?>