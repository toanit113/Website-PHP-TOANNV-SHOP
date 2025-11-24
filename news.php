<?php
// BẢO VỆ SESSION VÀ KẾT NỐI DB
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Đảm bảo file db_connect.php tồn tại
// THAY ĐỔI: Giả sử db_connect.php định nghĩa biến $conn
include 'db_connect.php'; 

// CÁC BIẾN CẦN THIẾT CHO HEADER
$page_title = 'Tin Tức Công Nghệ & Gaming';
$css_path = 'css/style.css'; // Đường dẫn CSS chính (nếu có)
$active_link = 'news.php'; // Đánh dấu link 'Tin Tức' là active

// --- 1. TẢI DANH MỤC SẢN PHẨM cho Menu ---
$sql_cat_menu = "SELECT Category_Id, Name FROM Categories ORDER BY Category_Id ASC";
if (isset($conn) && $conn) {
    $categories_menu = $conn->query($sql_cat_menu)->fetch_all(MYSQLI_ASSOC);
} else {
    $categories_menu = [];
}

// --- 2. LẤY DANH SÁCH TIN TỨC ---
$news_list = [];
$news_error = '';

$sql_news = "SELECT News_Id, Title, Summary, Image_Path, Created_At AS Post_Date 
             FROM News 
             ORDER BY Created_At DESC";

if (isset($conn) && $conn) {
    $result_news = $conn->query($sql_news); 
    if ($result_news) {
        $news_list = $result_news->fetch_all(MYSQLI_ASSOC);
    } else {
        $news_error = "Lỗi Database: " . $conn->error;
    }
    // Không đóng kết nối ở đây nếu Footer cần DB (nhưng trong trường hợp này, bạn đóng luôn vì News là trang cuối cùng dùng DB)
    // Nếu $conn->close(); nằm ở đây, cần đảm bảo Footer không cần dùng $conn nữa.
    // Nếu code gốc của bạn đóng ở đây, tôi giữ nguyên.
    $conn->close();
} else {
    $news_error = "Lỗi kết nối Database.";
}

// ===========================================
// BẮT ĐẦU HIỂN THỊ HTML - GỌI HEADER
// ===========================================
include 'header.php';
?>

<main class="container news-page-container">
    <h1 class="section-title">CẬP NHẬT TIN TỨC MỚI NHẤT</h1>

    <?php if (!empty($news_error)): ?>
        <div class="error-message" style="text-align: center; color: red;">
            <p><?php echo $news_error; ?></p>
        </div>
    <?php elseif (empty($news_list)): ?>
        <div style="text-align: center; color: #ffc107; padding: 40px;">
            <h3>Chưa có tin tức nào được đăng tải.</h3>
        </div>
    <?php else: ?>
        <div class="news-full-list">
            <?php foreach ($news_list as $news): ?>
                <div class="news-list-item">
                    <div class="news-item-image">
                        <img src="<?php echo htmlspecialchars($news['Image_Path'] ?? 'images/anh3.jpg'); ?>" alt="<?php echo htmlspecialchars($news['Title']); ?>">
                    </div>
                    <div class="news-item-content">
                        <span class="news-date">
                            📅 <?php echo date('d/m/Y', strtotime($news['Post_Date'] ?? 'now')); ?> 
                        </span>
                        <h2 class="news-title">
                            <a href="news_detail.php?id=<?php echo $news['News_Id']; ?>">
                                <?php echo htmlspecialchars($news['Title']); ?>
                            </a>
                        </h2>
                        <p class="news-summary">
                            <?php echo htmlspecialchars($news['Summary']); ?>
                        </p>
                        <a href="news_detail.php?id=<?php echo $news['News_Id']; ?>" class="read-more-btn">
                            Xem chi tiết &rarr;
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<?php 
// GỌI FOOTER
include 'footer.php';
?>