<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'db_connect.php';

// Lấy ID tin tức
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: news.php');
    exit();
}

$news_id = intval($_GET['id']);
$news_item = null;
$error_message = '';

$stmt = $conn->prepare("SELECT News_Id, Title, Content, Image_Path, Created_At FROM News WHERE News_Id = ?");
$stmt->bind_param("i", $news_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $news_item = $result->fetch_assoc();
} else {
    $error_message = "Tin tức không tồn tại.";
}

$stmt->close();
$conn->close();

$page_title = $news_item ? $news_item['Title'] : "Tin tức";
?>

<?php include 'header.php'; ?>

<style>
/* Giữ /* CSS DÀNH RIÊNG CHO TRANG CHI TIẾT TIN TỨC */
        .article-container {
            padding: 40px 0;
            max-width: 900px; /* Độ rộng tối ưu cho nội dung đọc */
            margin: 0 auto;
        }
        .article-header h1 {
            color: var(--color-primary);
            font-size: 2.8em;
            line-height: 1.2;
            margin-bottom: 15px;
            text-shadow: 0 0 5px rgba(255, 65, 108, 0.5);
        }
        .article-meta {
            color: var(--color-text-dim);
            font-size: 0.9em;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px dashed #333;
        }
        .article-meta span {
            color: var(--color-secondary);
            font-weight: 600;
        }
        .article-image {
            margin-bottom: 30px;
            text-align: center;
        }
        .article-image img {
            max-width: 100%;
            height: auto;
            border-radius: 8px;
            border: 2px solid var(--color-surface);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.5);
        }
        .article-content {
            color: var(--color-text-dim);
            line-height: 1.8;
            font-size: 1.1em;
        }
        .article-content h2, .article-content h3 {
            color: var(--color-secondary);
            margin-top: 30px;
            margin-bottom: 15px;
            border-left: 5px solid var(--color-primary);
            padding-left: 10px;
            font-size: 1.6em;
        }
        .article-content p {
            margin-bottom: 20px;
        }
        /* Đảm bảo nội dung đa dòng được hiển thị đúng */
        .article-content pre {
            white-space: pre-wrap;
            word-wrap: break-word;
            font-family: var(--font-body);
        }
        
        .breadcrumb-nav {
            padding: 15px 0;
            font-size: 0.9em;
            color: #aaa;
        }
        .breadcrumb-nav a {
            color: var(--color-primary);
            text-decoration: none;
</style>

<main class="container">

<?php if ($error_message): ?>
    <div class="alert alert-danger" style="margin-top:30px"><?php echo $error_message; ?></div>

<?php else: ?>

    <div class="breadcrumb-nav">
        <a href="index.php">Trang Chủ</a> &gt;
        <a href="news.php">Tin Tức</a> &gt;
        <b><?php echo htmlspecialchars($news_item['Title']); ?></b>
    </div>

    <article class="article-container">
        <header class="article-header">
            <h1><?php echo htmlspecialchars($news_item['Title']); ?></h1>
            <div class="article-meta">
                <span>Ngày đăng: <?php echo date('d/m/Y', strtotime($news_item['Created_At'])); ?></span>
            </div>
        </header>

        <?php if (!empty($news_item['Image_Path'])): ?>
            <div class="article-image">
                <img src="<?php echo htmlspecialchars($news_item['Image_Path']); ?>" alt="">
            </div>
        <?php endif; ?>

        <div class="article-content">
            <pre><?php echo nl2br(htmlspecialchars($news_item['Content'])); ?></pre>
        </div>
    </article>

<?php endif; ?>

</main>

<?php include 'footer.php'; ?>
