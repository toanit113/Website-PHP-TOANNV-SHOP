<?php
// === LOGIC PHP KHỞI TẠO VÀ KẾT NỐI DATABASE ===
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db_connect.php'; 

// TẢI DANH MỤC SẢN PHẨM cho Menu
$sql_cat = "SELECT Category_Id, Name FROM Categories ORDER BY Category_Id ASC";
$result_cat = @$conn->query($sql_cat); 
$categories = $result_cat ? $result_cat->fetch_all(MYSQLI_ASSOC) : [];
$conn->close(); 

$page_title = $page_title ?? 'Trang Chủ - Thiết Bị Gaming'; 
$css_path = $css_path ?? 'css/style.css'; 
$is_loggedin = isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true;
$username = $_SESSION['username'] ?? 'Khách';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title> 
    <link rel="stylesheet" href="<?php echo $css_path; ?>"> 
    <style>
        /* TẠO LƯỚI LAYOUT CHO HEADER VÀ MAIN CONTENT */
        .container {
            width: 90%;
            max-width: 1200px; /* Giới hạn chiều rộng nội dung */
            margin: 0 auto;
        }
        .header-main-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 15px 0;
        }
        .logo-gaming-store {
            font-size: 1.8em;
            color: #a9448cff;
            font-weight: bold;
            text-decoration: none;
        }
        .search-bar {
            display: flex;
            width: 40%;
        }
        .search-bar input {
            padding: 10px 15px;
            border: 1px solid #333;
            border-radius: 4px 0 0 4px;
            width: calc(100% - 40px);
            background-color: #2a2a2a;
            color: #fff;
        }
        .search-bar button {
            padding: 10px;
            background-color: #de80aaff;
            color: white;
            border: none;
            border-radius: 0 4px 4px 0;
            cursor: pointer;
        }
        .user-actions {
            display: flex;
            gap: 15px;
            align-items: center;
        }
        .action-link {
            color: #ccc;
            text-decoration: none;
            font-size: 0.95em;
        }
        .main-nav {
            background-color: #000000ff; /* Màu nền cho thanh menu ngang */
            padding: 5px 0;
        }
        .main-nav .nav-link {
            color: #fff;
            padding: 10px 15px;
            text-decoration: none;
            display: inline-block;
            transition: background-color 0.3s;
        }
        .main-nav .nav-link:hover, .main-nav .nav-link.active {
            background-color: #ffffffff;
            color: #000;
        }
        /* CSS cho Layout chính 2 cột (Sidebar + Nội dung) */
        .main-layout {
            display: flex;
            margin-top: 20px;
        }
        .sidebar-menu {
            flex: 0 0 250px; /* Chiều rộng cố định cho Sidebar */
            background-color: #1e1e1e;
            padding: 15px;
            margin-right: 20px;
            border-radius: 8px;
            height: fit-content;
        }
        .sidebar-menu h3 {
            color: #f9f9f9ff;
            border-bottom: 2px solid #555;
            padding-bottom: 10px;
            margin-bottom: 15px;
            font-size: 1.1em;
        }
        .sidebar-menu a {
            display: block;
            padding: 8px 0;
            color: #ccc;
            text-decoration: none;
            border-bottom: 1px dotted #333;
            transition: color 0.2s;
        }
        .sidebar-menu a:hover {
            color: #fff;
        }
        .main-content-area {
            flex-grow: 1;
        }
    </style>
</head>
<body>

    <header class="main-header">
        <div class="header-top-bar" style="background-color: #222; color: #c80c0cff; padding: 5px 0;">
            <div class="container">
                📞 Hotline: 0392580815 | 🚚 Giao hàng toàn quốc
            </div>
        </div>

        <div class="header-main-content container">
            <a href="index.php" class="logo-gaming-store">TOANNV SHOP</a>
            
            <form action="search.php" method="GET" class="search-bar">
                <input type="text" name="q" placeholder="Tìm kiếm bàn phím, tai nghe..." required>
                <button type="submit" class="btn-search">🔎</button>
            </form>
            
            <div class="user-actions">
                 <div style="text-align: right; color: #ffffffff; font-weight: bold;">
                    📞 Hotline
                    <div style="font-size: 1.2em; color: #fff;">0392580815</div>
                </div>
                <a href="cart.php" class="action-link link-cart" style="font-size: 1.5em;">🛒</a>
                <?php if ($is_loggedin): ?>
                    <a href="user_profile.php" class="action-link link-profile" title="Hồ sơ">Xin chào, <?php echo htmlspecialchars($username); ?></a>
                    <a href="logout.php" class="action-link link-logout" title="Đăng xuất">Đăng xuất </a>
                <?php else: ?>
                    <a href="login.php" class="action-link link-login">👤 Đăng nhập</a>
                <?php endif; ?>
            </div>
        </div>
        </header>

    <nav class="main-nav">
        <div class="container">         
            <a href="index.php" class="nav-link <?php echo (isset($current_page) && $current_page == 'home') ? 'active' : ''; ?>">Trang Chủ</a>
            <a href="products.php?promo=true" class="nav-link">🔥 Khuyến Mãi HOT</a>
            <a href="news.php" class="nav-link <?php echo (isset($current_page) && $current_page == 'news') ? 'active' : ''; ?>">Tin Tức Công Nghệ</a> 
            <a href="contact.php" class="nav-link">Liên Hệ & Hỗ Trợ</a> 
            <a href="yearly_sale.php" class="nav-link">Phụ kiện Sale</a> 
        </div>
    </nav>
   