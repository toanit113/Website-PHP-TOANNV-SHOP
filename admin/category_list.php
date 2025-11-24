<?php
// ********** KIỂM TRA QUYỀN TRUY CẬP ADMIN **********
include '../db_connect.php'; 

if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}
// ****************************************************

// XỬ LÝ HÀNH ĐỘNG THÊM/SỬA/XÓA (CRUD Categories)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST['action'] ?? '';
    $name = trim($_POST['name'] ?? '');

    try {
        if ($action == 'add' && !empty($name)) {
            // THÊM DANH MỤC
            $stmt = $conn->prepare("INSERT INTO Categories (Name) VALUES (?)");
            $stmt->bind_param("s", $name);
            $stmt->execute();
            $stmt->close();
            $message = "Thêm danh mục '$name' thành công!";
        } elseif ($action == 'edit' && isset($_POST['id']) && !empty($name)) {
            // SỬA DANH MỤC
            $id = (int)$_POST['id'];
            $stmt = $conn->prepare("UPDATE Categories SET Name = ? WHERE Category_Id = ?");
            $stmt->bind_param("si", $name, $id);
            $stmt->execute();
            $stmt->close();
            $message = "Sửa danh mục #$id thành '$name' thành công!";
        }
    } catch (Exception $e) {
        $error = "Lỗi khi thực hiện thao tác: " . $e->getMessage();
    }
}

if (isset($_GET['action']) && $_GET['action'] == 'delete') {
    $id = (int)$_GET['id'] ?? 0;
    try {
        // KIỂM TRA XEM CÓ SẢN PHẨM NÀO THUỘC DANH MỤC NÀY KHÔNG
        $stmt_check = $conn->prepare("SELECT COUNT(*) AS count FROM Products WHERE Category_Id = ?");
        $stmt_check->bind_param("i", $id);
        $stmt_check->execute();
        $count = $stmt_check->get_result()->fetch_assoc()['count'];
        $stmt_check->close();

        if ($count > 0) {
            $error = "Không thể xóa danh mục này vì có $count sản phẩm đang thuộc về nó.";
        } else {
            // XÓA DANH MỤC
            $stmt_delete = $conn->prepare("DELETE FROM Categories WHERE Category_Id = ?");
            $stmt_delete->bind_param("i", $id);
            $stmt_delete->execute();
            $stmt_delete->close();
            $message = "Xóa danh mục #$id thành công.";
        }
    } catch (Exception $e) {
        $error = "Lỗi khi xóa danh mục: " . $e->getMessage();
    }
    // Chuyển hướng để xóa action=delete khỏi URL
    header("Location: category_list.php?msg=" . urlencode($message ?? '') . "&error=" . urlencode($error ?? ''));
    exit();
}


// TẢI DANH SÁCH DANH MỤC
$sql_categories = "SELECT c.*, COUNT(p.Product_Id) AS ProductCount 
                   FROM Categories c
                   LEFT JOIN Products p ON c.Category_Id = p.Category_Id
                   GROUP BY c.Category_Id
                   ORDER BY c.Category_Id ASC";
$categories = $conn->query($sql_categories)->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Admin - Quản lý Danh mục</title>
    <link rel="stylesheet" href="../css/style.css"> 
    <style> 
        .admin-layout { padding: 20px; background-color: #1a1a1a; min-height: 100vh; color: white; }
        .category-form input[type="text"] { padding: 8px; margin-right: 10px; background: #333; color: white; border: 1px solid #444; border-radius: 4px; }
        .category-form button { padding: 8px 15px; background-color: #00bcd4; color: #1f1f1f; font-weight: bold; border: none; cursor: pointer; }
        .admin-table { width: 100%; border-collapse: collapse; margin-top: 20px; color: white; }
        .admin-table th, .admin-table td { padding: 10px; border: 1px solid #444; text-align: left; }
        .admin-table th { background-color: #ff416c; color: #1f1f1f; }
        .btn-action { padding: 5px 10px; background-color: #00bcd4; color: #1f1f1f; text-decoration: none; border-radius: 4px; display: inline-block; margin-right: 5px; }
    </style>
</head>
<body>
    <header class="main-header" style="background-color: #000; padding: 10px; text-align: center;">
        <h2 style="color: #ff416c;">ADMIN DASHBOARD</h2>
    </header>
    <main class="admin-layout">
        <h1>🗂️ Quản lý Danh mục Sản phẩm</h1>

        <?php if (!empty($message ?? $_GET['msg'] ?? '')): ?><p style="color: green;"><?php echo htmlspecialchars($message ?? $_GET['msg']); ?></p><?php endif; ?>
        <?php if (!empty($error ?? $_GET['error'] ?? '')): ?><p style="color: red;"><?php echo htmlspecialchars($error ?? $_GET['error']); ?></p><?php endif; ?>

        <div class="category-form">
            <h2><?php echo isset($_GET['edit_id']) ? 'Sửa Danh mục' : 'Thêm Danh mục Mới'; ?></h2>
            <?php 
                $edit_id = (int)($_GET['edit_id'] ?? 0);
                $edit_name = '';
                if ($edit_id > 0) {
                    $category_to_edit = array_filter($categories, fn($cat) => $cat['Category_Id'] == $edit_id);
                    if (!empty($category_to_edit)) {
                        $edit_name = current($category_to_edit)['Name'];
                    }
                }
            ?>
            <form method="POST" action="category_list.php">
                <input type="hidden" name="action" value="<?php echo $edit_id > 0 ? 'edit' : 'add'; ?>">
                <?php if ($edit_id > 0): ?>
                    <input type="hidden" name="id" value="<?php echo $edit_id; ?>">
                <?php endif; ?>
                
                <input type="text" name="name" placeholder="Tên Danh mục" value="<?php echo htmlspecialchars($edit_name); ?>" required>
                <button type="submit"><?php echo $edit_id > 0 ? 'Cập nhật' : 'Thêm mới'; ?></button>
                <?php if ($edit_id > 0): ?>
                    <a href="category_list.php" class="btn-action" style="background-color: gray;">Hủy</a>
                <?php endif; ?>
            </form>
        </div>

        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên Danh mục</th>
                    <th>Số lượng Sản phẩm</th>
                    <th>Hành động</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $cat): ?>
                <tr>
                    <td><?php echo $cat['Category_Id']; ?></td>
                    <td><?php echo htmlspecialchars($cat['Name']); ?></td>
                    <td><?php echo $cat['ProductCount']; ?></td>
                    <td>
                        <a href="category_list.php?edit_id=<?php echo $cat['Category_Id']; ?>" class="btn-action" style="background-color: orange;">Sửa</a>
                        <a href="category_list.php?action=delete&id=<?php echo $cat['Category_Id']; ?>" 
                           class="btn-action" style="background-color: red;" 
                           onclick="return confirm('Bạn chắc chắn muốn xóa danh mục <?php echo htmlspecialchars($cat['Name']); ?>? (Chỉ xóa được khi không còn sản phẩm nào thuộc danh mục này)');">
                           Xóa
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </main>
</body>
</html>