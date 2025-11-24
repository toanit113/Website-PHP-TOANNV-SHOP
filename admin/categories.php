<?php
// === LOGIC QUẢN LÝ DANH MỤC ===

include 'auth_check.php'; 
$page_title = 'Quản lý Danh mục';

$error_message = '';
$success_message = '';
$categories = [];
$category_to_edit = null;

// Lấy ID danh mục cần sửa (nếu có)
$edit_id = $_GET['edit_id'] ?? null;

// Xử lý Form Submit (Thêm / Sửa / Xóa)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // --- 1. Xử lý Thêm Danh mục mới ---
    if (isset($_POST['add_category'])) {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if (empty($name)) {
            $error_message = "Tên danh mục không được để trống.";
        } else {
            $stmt = $conn->prepare("INSERT INTO Categories (Name, Description) VALUES (?, ?)");
            $stmt->bind_param("ss", $name, $description);
            if ($stmt->execute()) {
                $success_message = "Đã thêm danh mục '$name' thành công!";
            } else {
                $error_message = "Lỗi khi thêm danh mục: " . $conn->error;
            }
            $stmt->close();
        }
    }
    
    // --- 2. Xử lý Cập nhật Danh mục ---
    if (isset($_POST['update_category'])) {
        $id = $_POST['category_id'] ?? null;
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if (!$id || empty($name)) {
            $error_message = "ID hoặc Tên danh mục không hợp lệ.";
        } else {
            $stmt = $conn->prepare("UPDATE Categories SET Name = ?, Description = ? WHERE Category_Id = ?");
            $stmt->bind_param("ssi", $name, $description, $id);
            if ($stmt->execute()) {
                $success_message = "Đã cập nhật danh mục ID #$id thành công!";
                // Chuyển hướng để xóa tham số edit_id khỏi URL
                header('Location: categories.php');
                exit();
            } else {
                $error_message = "Lỗi khi cập nhật danh mục: " . $conn->error;
            }
            $stmt->close();
        }
    }
    
    // --- 3. Xử lý Xóa Danh mục ---
    if (isset($_POST['delete_category'])) {
        $id = $_POST['delete_id'] ?? null;

        if (!$id || !is_numeric($id)) {
            $error_message = "ID danh mục cần xóa không hợp lệ.";
        } else {
            // Cần xem xét cách xử lý Sản phẩm thuộc danh mục này:
            // Tùy chọn 1: Set Category_Id của các sản phẩm này về NULL
            // $conn->query("UPDATE Products SET Category_Id = NULL WHERE Category_Id = $id");
            
            // Tùy chọn 2: Nếu Khóa ngoại được set ON DELETE CASCADE, sản phẩm sẽ bị xóa (Không nên)
            
            $stmt = $conn->prepare("DELETE FROM Categories WHERE Category_Id = ?");
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                $success_message = "Đã xóa danh mục ID #$id thành công!";
            } else {
                $error_message = "Lỗi khi xóa danh mục. Có thể có Sản phẩm đang liên kết: " . $conn->error;
            }
            $stmt->close();
        }
    }
}

// --- 4. Lấy danh sách Categories để hiển thị ---
$result = $conn->query("SELECT * FROM Categories ORDER BY Category_Id DESC");
if ($result) {
    $categories = $result->fetch_all(MYSQLI_ASSOC);
}

// --- 5. Lấy thông tin Category cần sửa (nếu có edit_id) ---
if ($edit_id && is_numeric($edit_id)) {
    $stmt_edit = $conn->prepare("SELECT * FROM Categories WHERE Category_Id = ?");
    $stmt_edit->bind_param("i", $edit_id);
    $stmt_edit->execute();
    $result_edit = $stmt_edit->get_result();
    $category_to_edit = $result_edit->fetch_assoc();
    $stmt_edit->close();
    
    if (!$category_to_edit) {
        $error_message = "Không tìm thấy danh mục cần sửa.";
    }
}

include 'header.php'; 
?>

    <h1 style="color: #2c3e50;">Quản lý Danh mục Sản phẩm</h1>

    <?php if ($error_message): ?>
        <div style="background-color: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin-bottom: 20px;"><?php echo $error_message; ?></div>
    <?php endif; ?>
    <?php if ($success_message): ?>
        <div style="background-color: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin-bottom: 20px;"><?php echo $success_message; ?></div>
    <?php endif; ?>

    <div class="admin-box" style="border-top: 3px solid <?php echo $category_to_edit ? '#f39c12' : '#1abc9c'; ?>;">
        <h3 style="color: #34495e;"><?php echo $category_to_edit ? '✏️ Chỉnh Sửa Danh Mục: ' . htmlspecialchars($category_to_edit['Name']) : '➕ Thêm Danh Mục Mới'; ?></h3>
        
        <form action="categories.php" method="POST">
            <?php if ($category_to_edit): ?>
                <input type="hidden" name="category_id" value="<?php echo htmlspecialchars($category_to_edit['Category_Id']); ?>">
            <?php endif; ?>
            
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Tên Danh Mục:</label>
                <input type="text" name="name" value="<?php echo htmlspecialchars($category_to_edit['Name'] ?? ''); ?>" required 
                       style="width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px;">
            </div>
            
            <div style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Mô Tả (tùy chọn):</label>
                <textarea name="description" rows="3" style="width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px;"><?php echo htmlspecialchars($category_to_edit['Description'] ?? ''); ?></textarea>
            </div>
            
            <button type="submit" name="<?php echo $category_to_edit ? 'update_category' : 'add_category'; ?>" 
                    style="padding: 10px 20px; background-color: <?php echo $category_to_edit ? '#f39c12' : '#1abc9c'; ?>; color: white; border: none; border-radius: 4px; cursor: pointer;">
                <?php echo $category_to_edit ? 'Cập Nhật Danh Mục' : 'Thêm Danh Mục'; ?>
            </button>
            <?php if ($category_to_edit): ?>
                <a href="categories.php" style="margin-left: 10px; color: #34495e; text-decoration: none;">Hủy</a>
            <?php endif; ?>
        </form>
    </div>

    <h3 style="color: #34495e; margin-top: 40px; border-bottom: 1px solid #ccc; padding-bottom: 10px;">
        Danh Sách Danh Mục Hiện Có
    </h3>

    <div class="admin-box">
        <table>
            <thead>
                <tr>
                    <th style="width: 50px;">ID</th>
                    <th style="width: 250px;">Tên Danh Mục</th>
                    <th>Mô Tả</th>
                    <th style="width: 150px;">Hành Động</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($categories)): ?>
                    <?php foreach ($categories as $cat): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($cat['Category_Id']); ?></td>
                        <td><?php echo htmlspecialchars($cat['Name']); ?></td>
                        <td><?php echo htmlspecialchars($cat['Description'] ?? 'Không có mô tả'); ?></td>
                        <td>
                            <a href="categories.php?edit_id=<?php echo htmlspecialchars($cat['Category_Id']); ?>" style="color: #f39c12; margin-right: 10px;">Sửa</a>
                            
                            <form method="POST" action="categories.php" style="display: inline;" onsubmit="return confirm('Bạn có chắc chắn muốn xóa danh mục này?');">
                                <input type="hidden" name="delete_id" value="<?php echo htmlspecialchars($cat['Category_Id']); ?>">
                                <button type="submit" name="delete_category" style="color: #e74c3c; background: none; border: none; cursor: pointer; padding: 0;">Xóa</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="4" style="text-align: center;">Chưa có danh mục nào được thêm.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

<?php
include 'footer.php'; 
?>