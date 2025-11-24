<?php
// === LOGIC FORM THÊM/SỬA SẢN PHẨM ===

include 'auth_check.php'; 
$page_title = 'Thêm/Sửa Sản phẩm';

$product_data = [];
$categories = [];
$error_message = '';
$success_message = '';
$is_editing = false;
$edit_id = $_GET['edit_id'] ?? null;

// --- 1. Lấy danh sách Danh mục ---
$result_cat = $conn->query("SELECT Category_Id, Name FROM Categories ORDER BY Name ASC");
if ($result_cat) {
    $categories = $result_cat->fetch_all(MYSQLI_ASSOC);
}

// --- 2. Xử lý logic SỬA (Lấy dữ liệu sản phẩm hiện tại) ---
if ($edit_id && is_numeric($edit_id)) {
    $is_editing = true;
    $page_title = 'Sửa Sản phẩm';
    
    $stmt = $conn->prepare("SELECT * FROM Products WHERE Product_Id = ?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $product_data = $result->fetch_assoc();
    $stmt->close();

    if (!$product_data) {
        $error_message = "Không tìm thấy sản phẩm cần sửa.";
        $is_editing = false;
        $edit_id = null;
    }
}


// --- 3. Xử lý Form Submit (Thêm / Cập nhật) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && (isset($_POST['add_product']) || isset($_POST['update_product']))) {
    
    // Thu thập dữ liệu
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $stock_quantity = intval($_POST['stock_quantity'] ?? 0);
    $category_id = intval($_POST['category_id'] ?? 0);
    $current_image = $_POST['current_image'] ?? 'images/default.jpg';
    $is_editing_post = isset($_POST['update_product']);
    $product_id_post = intval($_POST['product_id'] ?? 0);

    // Xác thực cơ bản
    if (empty($name) || $price <= 0 || $stock_quantity < 0 || $category_id <= 0) {
        $error_message = "Vui lòng điền đầy đủ Tên, Giá, Tồn kho và chọn Danh mục hợp lệ.";
        goto end_processing;
    }

    $image_path = $current_image;
    
    // --- 4. Xử lý Upload Ảnh ---
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "../images/"; // Thư mục images trong thư mục gốc
        $file_name = uniqid('prod_') . '_' . basename($_FILES["image"]["name"]);
        $target_file = $target_dir . $file_name;
        $upload_ok = 1;
        $image_file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        
        // Kiểm tra kích thước và loại file
        if ($_FILES["image"]["size"] > 5000000) { // Max 5MB
            $error_message = "File quá lớn (Tối đa 5MB).";
            $upload_ok = 0;
        } elseif ($image_file_type != "jpg" && $image_file_type != "png" && $image_file_type != "jpeg") {
            $error_message = "Chỉ chấp nhận JPG, JPEG, PNG.";
            $upload_ok = 0;
        }
        
        if ($upload_ok) {
            if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
                // Đường dẫn lưu vào DB (tương đối từ thư mục gốc của web)
                $image_path = 'images/' . $file_name; 
                
                // Nếu đang SỬA và có ảnh cũ, xóa ảnh cũ (trừ ảnh default)
                if ($is_editing_post && $current_image !== 'images/default.jpg' && file_exists('../' . $current_image)) {
                    unlink('../' . $current_image);
                }
            } else {
                $error_message = "Lỗi khi di chuyển file ảnh.";
                goto end_processing;
            }
        } else {
            goto end_processing;
        }
    }


    // --- 5. Thực thi vào Database ---
    if ($is_editing_post) {
        // CẬP NHẬT
        $stmt = $conn->prepare("
            UPDATE Products 
            SET Name = ?, Description = ?, Price = ?, Stock_Quantity = ?, Category_Id = ?, Image_Path = ? 
            WHERE Product_Id = ?
        ");
        $stmt->bind_param("ssdissi", $name, $description, $price, $stock_quantity, $category_id, $image_path, $product_id_post);
        
        if ($stmt->execute()) {
            $success_message = "Cập nhật sản phẩm ID #$product_id_post thành công!";
            // Tải lại dữ liệu sau khi update
            header("Location: products.php"); 
            exit();
        } else {
            $error_message = "Lỗi khi cập nhật sản phẩm: " . $conn->error;
        }
    } else {
        // THÊM MỚI
        $stmt = $conn->prepare("
            INSERT INTO Products (Name, Description, Price, Stock_Quantity, Category_Id, Image_Path) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("ssdiss", $name, $description, $price, $stock_quantity, $category_id, $image_path);
        
        if ($stmt->execute()) {
            $new_id = $conn->insert_id;
            $success_message = "Đã thêm sản phẩm '$name' thành công! ID: #$new_id";
            // Làm mới form (unset POST)
            header("Location: product_form.php"); 
            exit();
        } else {
            $error_message = "Lỗi khi thêm sản phẩm: " . $conn->error;
        }
    }
    $stmt->close();
}

end_processing:
// Dùng lại dữ liệu POST nếu có lỗi để tránh mất dữ liệu nhập
$form_data = $_POST ?? $product_data;


include 'header.php'; 
?>

    <h1 style="color: #2c3e50;"><?php echo $is_editing ? 'Sửa Sản phẩm' : 'Thêm Sản phẩm mới'; ?></h1>
    
    <div style="margin-bottom: 20px;">
        <a href="products.php" style="color: #3498db; text-decoration: none;">&lt; Quay lại Danh sách Sản phẩm</a>
    </div>

    <?php if ($error_message): ?>
        <div style="background-color: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin-bottom: 20px;"><?php echo $error_message; ?></div>
    <?php endif; ?>
    <?php if ($success_message): ?>
        <div style="background-color: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin-bottom: 20px;"><?php echo $success_message; ?></div>
    <?php endif; ?>

    <div class="admin-box" style="border-top: 3px solid #3498db;">
        
        <form action="product_form.php" method="POST" enctype="multipart/form-data">
            
            <?php if ($is_editing): ?>
                <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($product_data['Product_Id']); ?>">
                <input type="hidden" name="current_image" value="<?php echo htmlspecialchars($product_data['Image_Path'] ?? 'images/default.jpg'); ?>">
            <?php endif; ?>

            <div style="display: flex; gap: 20px; margin-bottom: 15px;">
                <div style="flex: 2;">
                    <label style="display: block; margin-bottom: 5px; font-weight: bold;">Tên Sản phẩm <span style="color: red;">*</span>:</label>
                    <input type="text" name="name" value="<?php echo htmlspecialchars($form_data['Name'] ?? ''); ?>" required 
                           style="width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px;">
                </div>
                <div style="flex: 1;">
                    <label style="display: block; margin-bottom: 5px; font-weight: bold;">Danh mục <span style="color: red;">*</span>:</label>
                    <select name="category_id" required style="width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px;">
                        <option value="">-- Chọn danh mục --</option>
                        <?php 
                        $selected_cat = $form_data['Category_Id'] ?? ($product_data['Category_Id'] ?? null);
                        foreach ($categories as $cat): 
                        ?>
                            <option value="<?php echo htmlspecialchars($cat['Category_Id']); ?>"
                                <?php echo ($selected_cat == $cat['Category_Id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['Name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div style="display: flex; gap: 20px; margin-bottom: 15px;">
                <div style="flex: 1;">
                    <label style="display: block; margin-bottom: 5px; font-weight: bold;">Giá (VNĐ) <span style="color: red;">*</span>:</label>
                    <input type="number" name="price" value="<?php echo htmlspecialchars($form_data['Price'] ?? 0); ?>" min="1" step="any" required 
                           style="width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px;">
                </div>
                <div style="flex: 1;">
                    <label style="display: block; margin-bottom: 5px; font-weight: bold;">Số lượng Tồn kho <span style="color: red;">*</span>:</label>
                    <input type="number" name="stock_quantity" value="<?php echo htmlspecialchars($form_data['Stock_Quantity'] ?? 0); ?>" min="0" required 
                           style="width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px;">
                </div>
            </div>
            
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Mô tả:</label>
                <textarea name="description" rows="5" style="width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px;"><?php echo htmlspecialchars($form_data['Description'] ?? ''); ?></textarea>
            </div>
            
            <div style="display: flex; gap: 20px; margin-bottom: 30px;">
                <div style="flex: 1;">
                    <label style="display: block; margin-bottom: 5px; font-weight: bold;">Tải lên Ảnh sản phẩm:</label>
                    <input type="file" name="image" <?php echo !$is_editing ? 'required' : ''; ?> style="width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px; background-color: #f9f9f9;">
                    <?php if ($is_editing): ?>
                        <small style="color: #777;">Chỉ tải lên nếu muốn thay đổi ảnh hiện tại.</small>
                    <?php endif; ?>
                </div>
                
                <?php if ($is_editing && $product_data['Image_Path']): ?>
                <div style="flex: 1; text-align: center;">
                    <p style="margin-bottom: 5px; font-weight: bold;">Ảnh hiện tại:</p>
                    <img src="../<?php echo htmlspecialchars($product_data['Image_Path']); ?>" alt="Current Image" style="width: 100px; height: 100px; object-fit: cover; border: 1px solid #ddd; border-radius: 4px;">
                </div>
                <?php endif; ?>
            </div>

            <button type="submit" name="<?php echo $is_editing ? 'update_product' : 'add_product'; ?>" 
                    style="padding: 12px 25px; background-color: #3498db; color: white; border: none; border-radius: 4px; font-size: 1.1em; cursor: pointer;">
                <?php echo $is_editing ? 'CẬP NHẬT SẢN PHẨM' : 'THÊM SẢN PHẨM'; ?>
            </button>
        </form>
    </div>

<?php
include 'footer.php'; 
// Đóng kết nối DB (đã đóng trong logic)
?>