<?php
// KIỂM TRA TRUY CẬP ADMIN
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php?error=" . urlencode("Bạn không có quyền truy cập trang quản trị."));
    exit();
}

$page_title = "Thêm Tin Tức Mới";
$error = $_GET['error'] ?? '';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - <?php echo $page_title; ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        /* CSS tối giản cho form */
        .admin-form { max-width: 800px; margin: 30px auto; padding: 20px; background-color: #1e1e1e; border-radius: 8px; }
        .admin-form input[type="text"], 
        .admin-form textarea,
        .admin-form input[type="file"] {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            background-color: #333;
            border: 1px solid #555;
            color: white;
            border-radius: 4px;
            box-sizing: border-box;
        }
        .admin-form textarea { min-height: 300px; }
        .btn-submit { background-color: var(--color-secondary); color: var(--color-dark); padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; }
        .error-message { color: red; background-color: #333; padding: 10px; border-radius: 4px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <header style="background-color: var(--color-primary); padding: 15px; color: white; text-align: center;">
        ADMIN PANEL | <?php echo $page_title; ?>
    </header>

    <div class="admin-form">
        <h1><?php echo $page_title; ?></h1>
        
        <?php if (!empty($error)): ?>
            <p class="error-message"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>

        <form action="news_process.php?action=add" method="POST" enctype="multipart/form-data">
            
            <label for="title">Tiêu đề Tin Tức:</label>
            <input type="text" id="title" name="title" required>

            <label for="author">Tác giả (Mặc định là Admin):</label>
            <input type="text" id="author" name="author" value="<?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?>">

            <label for="image">Ảnh đại diện (Upload):</label>
            <input type="file" id="image" name="image" accept="image/*" required>

            <label for="content">Nội dung (Hỗ trợ định dạng HTML cơ bản nếu cần):</label>
            <textarea id="content" name="content" required></textarea>

            <button type="submit" class="btn-submit">Đăng Tin Tức</button>
            <a href="news_list.php" style="color: var(--color-secondary); margin-left: 20px;">Hủy bỏ</a>
        </form>
    </div>
</body>
</html>