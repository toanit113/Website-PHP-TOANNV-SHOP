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

$page_title = "Quản Lý Tin Tức";
$error = '';
$message = $_GET['msg'] ?? '';

// CẤU HÌNH PHÂN TRANG
$limit = 10;
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($current_page - 1) * $limit;

// XỬ LÝ TÌM KIẾM
$search_query = trim($_GET['q'] ?? '');
$search_sql = '';
$bind_params = [];
$bind_types = '';

if (!empty($search_query)) {
    $search_sql = " WHERE Title LIKE ?";
    $search_term = "%" . $search_query . "%";
    $bind_params[] = &$search_term;
    $bind_types .= 's';
}

// 1. Đếm tổng số bài viết
$sql_count = "SELECT COUNT(News_Id) AS total FROM News" . $search_sql;
$stmt_count = $conn->prepare($sql_count);

if (!empty($bind_params)) {
    $stmt_count->bind_param($bind_types, ...$bind_params);
}
$stmt_count->execute();
$total_articles = $stmt_count->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_articles / $limit);
$stmt_count->close();

// 2. Truy vấn lấy dữ liệu tin tức
$sql_news = "SELECT News_Id, Title, Author, Published_Date, Image FROM News" . $search_sql . " ORDER BY Published_Date DESC LIMIT ? OFFSET ?";
$stmt_news = $conn->prepare($sql_news);

// Thêm tham số phân trang vào bind_params
$bind_types .= 'ii';
$bind_params[] = &$limit;
$bind_params[] = &$offset;

$stmt_news->bind_param($bind_types, ...$bind_params);
$stmt_news->execute();
$news_list = $stmt_news->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_news->close();
$conn->close();

// TẠO HEADER ADMIN (Giả định bạn có file admin/includes/header.php)
// include 'includes/header.php'; 
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - <?php echo $page_title; ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        /* CSS dành riêng cho Admin (Có thể đặt trong base.css hoặc style.css) */
        .admin-layout { display: flex; }
        .sidebar { width: 250px; background-color: #222; min-height: 100vh; padding: 20px; }
        .main-content { flex-grow: 1; padding: 30px; }
        .admin-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .admin-table th, .admin-table td { padding: 12px; border: 1px solid #333; text-align: left; }
        .admin-table th { background-color: var(--color-primary); color: white; }
        .admin-table tr:nth-child(even) { background-color: #1a1a1a; }
        .admin-table tr:hover { background-color: #2a2a2a; }
        .btn-action { padding: 5px 10px; margin: 2px; }
        .pagination { justify-content: flex-start; } /* Override CSS chung */
    </style>
</head>
<body>
    <header style="background-color: var(--color-primary); padding: 15px; color: white;">
        ADMIN PANEL | <?php echo $page_title; ?>
        <a href="../index.php" style="color: white; float: right; margin-left: 20px;">Trang Chủ</a>
        <a href="../logout.php" style="color: white; float: right;">Đăng Xuất</a>
    </header>
    
    <div class="admin-layout">
        <div class="sidebar">
            <h3 style="color: var(--color-secondary); margin-bottom: 20px;">MENU</h3>
            <ul style="list-style: none;">
                <li><a href="product_list.php" style="color: white;">Quản lý Sản Phẩm</a></li>
                <li><a href="order_list.php" style="color: white;">Quản lý Đơn Hàng</a></li>
                <li><a href="news_list.php" style="color: var(--color-secondary);">Quản lý Tin Tức</a></li>
                </ul>
        </div>
        
        <div class="main-content">
            <h1><?php echo $page_title; ?></h1>
            
            <?php if (!empty($message)): ?>
                <p style="color: var(--color-success); background-color: #333; padding: 10px; border-radius: 4px;"><?php echo htmlspecialchars($message); ?></p>
            <?php endif; ?>
            
            <a href="add_news.php" class="btn-action" style="background-color: var(--color-secondary); color: var(--color-dark);">+ Thêm Tin Tức Mới</a>
            
            <form action="news_list.php" method="GET" style="display: inline-block; margin-left: 20px;">
                <input type="text" name="q" placeholder="Tìm kiếm theo Tiêu đề" value="<?php echo htmlspecialchars($search_query); ?>" style="padding: 8px; background-color: #333; border: 1px solid #555; color: white; border-radius: 4px;">
                <button type="submit" class="btn-action" style="background-color: #555; color: white;">Tìm</button>
            </form>

            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tiêu đề</th>
                        <th>Tác giả</th>
                        <th>Ngày đăng</th>
                        <th>Hình ảnh</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($news_list)): ?>
                        <?php foreach ($news_list as $news): ?>
                            <tr>
                                <td><?php echo $news['News_Id']; ?></td>
                                <td><?php echo htmlspecialchars($news['Title']); ?></td>
                                <td><?php echo htmlspecialchars($news['Author'] ?? 'N/A'); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($news['Published_Date'])); ?></td>
                                <td>
                                    <img src="../images/news/<?php echo htmlspecialchars($news['Image'] ?? 'default.jpg'); ?>" style="width: 80px; height: auto; border-radius: 4px;">
                                </td>
                                <td>
                                    <a href="edit_news.php?id=<?php echo $news['News_Id']; ?>" class="btn-action" style="background-color: orange;">Sửa</a>
                                    <a href="news_process.php?action=delete&id=<?php echo $news['News_Id']; ?>" 
                                       onclick="return confirm('Bạn có chắc chắn muốn xóa tin tức này?')" 
                                       class="btn-action" style="background-color: red;">Xóa</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6" style="text-align: center;">Không tìm thấy bài viết nào.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <div class="pagination">
                <?php if ($total_pages > 1): ?>
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="news_list.php?page=<?php echo $i; ?>&q=<?php echo urlencode($search_query); ?>" 
                           class="btn-action <?php echo ($i == $current_page) ? 'active' : ''; ?>" 
                           style="<?php echo ($i == $current_page) ? 'background-color: var(--color-primary); color: white;' : 'background-color: #333; color: #ccc;'; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                <?php endif; ?>
            </div>
            
        </div>
    </div>
</body>
</html>