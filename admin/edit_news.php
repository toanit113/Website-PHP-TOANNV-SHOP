<?php
// KIỂM TRA TRUY CẬP ADMIN
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include '../db_connect.php'; 

if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php?error=" . urlencode("Bạn không có quyền truy cập trang quản trị."));
    exit();
}

$news_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$article = null;
$page_title = "Sửa Tin Tức";
$error = $_GET['error'] ?? '';

if ($news_id > 0) {
    $sql = "SELECT Title, Content, Author, Image FROM News WHERE News_Id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $news_id);
    $stmt->execute();
    $article = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$article) {
        $error = "Tin tức không tồn tại.";
    }
} else {
    $error = "Mã tin tức không hợp lệ.";
}
$conn->close();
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
        <h1><?php echo $page_title; ?>: #<?php echo $news_id; ?></h1>
        
        <?php if (!empty($error)): ?>
            <p class="error-message"><?php echo htmlspecialchars($error); ?></p>
            <a href="news_list.php" style="color: var(--color-secondary);">Quay lại Danh sách</a>
        <?php elseif ($article): ?>

            <form action="news_process.php?action=edit&id=<?php echo $news_id; ?>" method="POST" enctype="multipart/form-data">
                
                <label for="title">Tiêu đề Tin Tức:</label>
                <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($article['Title']); ?>" required>

                <label for="author">Tác giả:</label>
                <input type="text" id="author" name="author" value="<?php echo htmlspecialchars($article['Author']); ?>">
                
                <p>Ảnh hiện tại: <img src="../images/news/<?php echo htmlspecialchars($article['Image']); ?>" style="width: 150px; height: auto; margin: 10px 0; border-radius: 4px;"></p>
                <input type="hidden" name="current_image" value="<?php echo htmlspecialchars($article['Image']); ?>">

                <label for="image">Thay đổi Ảnh đại diện (Bỏ trống nếu không đổi):</label>
                <input type="file" id="image" name="image" accept="image/*">

                <label for="content">Nội dung:</label>
                <textarea id="content" name="content" required><?php echo htmlspecialchars($article['Content']); ?></textarea>

                <button type="submit" class="btn-submit">Lưu Thay Đổi</button>
                <a href="news_list.php" style="color: var(--color-secondary); margin-left: 20px;">Hủy bỏ</a>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>