<?php
// BẢO VỆ SESSION VÀ KẾT NỐI DB
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db_connect.php'; 

// --- 1. KIỂM TRA TRẠNG THÁI ĐĂNG NHẬP ---
if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
    // Nếu đã đăng nhập, chuyển hướng về trang chủ
    header('Location: index.php');
    exit();
}

// TẢI DANH MỤC SẢN PHẨM cho Menu
$sql_cat = "SELECT Category_Id, Name FROM Categories ORDER BY Category_Id ASC";
$result_cat = $conn->query($sql_cat);
$categories = $result_cat ? $result_cat->fetch_all(MYSQLI_ASSOC) : [];

$error_message = '';
$username_or_email = ''; // Biến lưu giá trị đã nhập

// --- 2. XỬ LÝ FORM ĐĂNG NHẬP ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    
    $username_or_email = trim($_POST['username_or_email']);
    $password = $_POST['password'];

    if (empty($username_or_email) || empty($password)) {
        $error_message = 'Vui lòng điền đầy đủ Tên đăng nhập/Email và Mật khẩu.';
    } else {
        // CHỈNH SỬA QUAN TRỌNG: CHỌN CỘT 'Password_Hash'
        $stmt = $conn->prepare("SELECT User_Id, Username, Full_Name, Role_Id, Password_Hash FROM Users WHERE Username = ? OR Email = ?");
        $stmt->bind_param("ss", $username_or_email, $username_or_email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // --- 3. XÁC THỰC MẬT KHẨU (Sử dụng cột 'Password_Hash') ---
            if (password_verify($password, $user['Password_Hash'])) {
                
                // --- 4. THIẾT LẬP SESSION VÀ CHUYỂN HƯỚNG ---
                $_SESSION['loggedin'] = true;
                $_SESSION['user_id'] = $user['User_Id'];
                $_SESSION['username'] = $user['Username'];
                $_SESSION['full_name'] = $user['Full_Name'];
                $_SESSION['role_id'] = $user['Role_Id'];
                
                // Nếu là Admin, chuyển hướng đến Dashboard (Role_Id = 1)
                if ($user['Role_Id'] == 1) {
                    header('Location: admin/dashboard.php');
                } else {
                    // Nếu là Khách hàng, chuyển hướng đến trang hồ sơ
                    header('Location: user_profile.php'); 
                }
                exit();
            } else {
                $error_message = 'Mật khẩu không chính xác.';
            }
        } else {
            $error_message = 'Tên đăng nhập hoặc Email không tồn tại.';
        }
        $stmt->close();
    }
}

$conn->close();

$page_title = 'Đăng Nhập Tài Khoản'; 
$css_path = 'css/style.css'; 
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title> 
    <link rel="stylesheet" href="<?php echo $css_path; ?>"> 
    <style>
        /* CSS DÀNH RIÊNG CHO FORM */
        .auth-container { max-width: 400px; margin: 50px auto; padding: 30px; background-color: #1e1e1e; border-radius: 8px; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.5); text-align: center; min-height: 50vh; }
        .auth-container h2 { color: #ff4d4d; margin-bottom: 30px; font-size: 2em; }
        .form-group { margin-bottom: 20px; text-align: left; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: bold; color: #ccc; }
        .form-group input { width: 100%; padding: 12px; border: 1px solid #333; background-color: #2a2a2a; color: #fff; border-radius: 4px; box-sizing: border-box; }
        .btn-submit { width: 100%; padding: 12px; background-color: #ff4d4d; color: #000; font-size: 1.1em; font-weight: bold; border: none; border-radius: 4px; cursor: pointer; transition: background-color 0.3s; margin-top: 10px; }
        .btn-submit:hover { background-color: #cc3c3c; }
        .error-message { background-color: #dc3545; color: white; padding: 10px; border-radius: 4px; margin-bottom: 20px; font-weight: bold; }
        .auth-link { display: block; margin-top: 20px; color: #007bff; text-decoration: none; }
        .auth-link:hover { text-decoration: underline; }
    </style>
</head>
<body>

    <header class="main-header">
        <div class="header-top-bar">
            <div class="container-fluid">📞 Hotline: 0946 670 006 | 🚚 Giao hàng toàn quốc</div>
        </div>
        <div class="header-main-content container-fluid">
            <a href="index.php" class="logo-gaming-store">LOGO GAMING STORE</a>
            <form action="search.php" method="GET" class="search-bar">
                <input type="text" name="q" placeholder="Tìm kiếm bàn phím, tai nghe..." required>
                <button type="submit" class="btn-search">🔎</button>
            </form>
            <div class="user-actions">
                <a href="cart.php" class="action-link link-cart">🛒 Giỏ hàng</a>
                <a href="login.php" class="action-link link-login active">Đăng nhập</a>
                <a href="register.php" class="action-link link-register">Đăng ký</a>
            </div>
        </div>
    </header>

    <nav class="main-nav">
        <div class="container">
            <a href="index.php" class="nav-link">Trang Chủ</a>
            <?php foreach ($categories as $cat): ?>
                <a href="products.php?cat=<?php echo $cat['Category_Id']; ?>" class="nav-link">
                    <?php echo htmlspecialchars($cat['Name']); ?>
                </a>
            <?php endforeach; ?>
            <a href="news.php" class="nav-link">Tin Tức</a> 
        </div>
    </nav>
    <main class="container">
        <div class="auth-container">
            <h2>ĐĂNG NHẬP</h2>

            <?php if (!empty($error_message)): ?>
                <div class="error-message"><?php echo $error_message; ?></div>
            <?php endif; ?>

            <form action="login.php" method="POST">
                
                <div class="form-group">
                    <label for="username_or_email">Tên đăng nhập hoặc Email</label>
                    <input type="text" id="username_or_email" name="username_or_email" value="<?php echo htmlspecialchars($username_or_email); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Mật khẩu</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <button type="submit" name="login" class="btn-submit">ĐĂNG NHẬP</button>
            </form>

            <a href="register.php" class="auth-link">Bạn chưa có tài khoản? Đăng ký ngay!</a>
            <a href="forgot_password.php" class="auth-link" style="color: #aaa; font-size: 0.9em;">Quên mật khẩu?</a>
        </div>
    </main>

    <footer class="main-footer">
        <div class="container footer-content">
            <div class="footer-section footer-about">
                <h3>Về Công ty TNHH Thương Mại LOGO GAMING</h3>
                <p>LOGO GAMING là một trong những shop gaming gear chuyên nghiệp hàng đầu tại Việt Nam. Chúng tôi cam kết mang đến những sản phẩm chất lượng cao và trải nghiệm mua sắm tốt nhất cho game thủ.</p>
                <div class="social-links"><a href="#" class="social-icon">f</a> <a href="#" class="social-icon">G+</a> <a href="#" class="social-icon">T</a> </div>
            </div>
            <div class="footer-section footer-contact">
                <h3>Thông tin Liên hệ</h3>
                <p>🏢 Địa chỉ: 456 Gaming Road, Quận 10, TP.HCM</p>
                <p>📞 Sales: 0946.670.006 (8h30 - 22h00)</p>
                <p>📧 Email: support@logogaming.vn</p>
                <h3 style="margin-top: 20px;">Phương thức Thanh toán</h3>
                <div class="payment-methods">
                    <img src="images/logo_visa.png" alt="Visa" title="Visa/Mastercard">
                    <img src="images/logo_momo.png" alt="Momo" title="Momo">
                    <img src="images/logo_bank.png" alt="Bank Transfer" title="Chuyển khoản">
                </div>
            </div>
            <div class="footer-section footer-support">
                <h3>Hỗ trợ Khách hàng</h3>
                <ul>
                    <li><a href="#">Giới thiệu</a></li>
                    <li><a href="#">Hướng dẫn thanh toán</a></li>
                    <li><a href="#">Chính sách bảo hành</a></li>
                    <li><a href="#">Điều khoản dịch vụ</a></li>
                    <li><a href="#">Liên hệ</a></li>
                </ul>
            </div>
            <div class="footer-section footer-links">
                <h3>Liên kết</h3>
                <ul>
                    <li><a href="products.php">Sản phẩm khuyến mãi</a></li>
                    <li><a href="products.php">Sản phẩm nổi bật</a></li>
                    <li><a href="products.php">Tất cả sản phẩm</a></li>
                    <li><a href="news.php">Tin tức công nghệ</a></li>                    
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
             <p>Copyright © <?php echo date("Y"); ?> LOGO GAMING. All rights reserved.</p>
        </div>
    </footer>
    <div class="floating-contact-bar">
        <a href="tel:0946670006" class="contact-item hotline-btn" title="Gọi ngay Hotline 0946.670.006">
            <div class="icon">📞</div>
            <div class="text">Hotline</div>
        </a>
        <a href="https://m.me/yourfacebookpage" target="_blank" class="contact-item messenger-btn" title="Chat qua Messenger">
            <div class="icon">💬</div>
            <div class="text">Messenger</div>
        </a>
        <a href="https://zalo.me/yourzalonumber" target="_blank" class="contact-item zalo-btn" title="Chat qua Zalo">
            <div class="icon">📱</div>
            <div class="text">Zalo</div>
        </a>
    </div>
</body>
</html>