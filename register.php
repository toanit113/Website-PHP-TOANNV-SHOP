<?php
// BẢO VỆ SESSION VÀ KẾT NỐI DB
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db_connect.php'; 

// --- 1. KIỂM TRA TRẠNG THÁI ĐĂNG NHẬP ---
if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
    header('Location: index.php');
    exit();
}

// TẢI DANH MỤC SẢN PHẨM cho Menu
$sql_cat = "SELECT Category_Id, Name FROM Categories ORDER BY Category_Id ASC";
$result_cat = $conn->query($sql_cat);
$categories = $result_cat ? $result_cat->fetch_all(MYSQLI_ASSOC) : [];

$error_message = '';
$success_message = '';
$username = '';
$email = '';

// --- 2. XỬ LÝ FORM ĐĂNG KÝ ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // 2.1. Xác thực cơ bản
    if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        $error_message = 'Vui lòng điền đầy đủ tất cả các trường.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Địa chỉ Email không hợp lệ.';
    } elseif (strlen($password) < 6) {
        $error_message = 'Mật khẩu phải có ít nhất 6 ký tự.';
    } elseif ($password !== $confirm_password) {
        $error_message = 'Xác nhận mật khẩu không khớp.';
    } else {
        
        // 2.2. Kiểm tra Username và Email đã tồn tại chưa
        $stmt_check = $conn->prepare("SELECT User_Id FROM Users WHERE Username = ? OR Email = ?");
        $stmt_check->bind_param("ss", $username, $email);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();

        if ($result_check->num_rows > 0) {
            $error_message = 'Tên đăng nhập hoặc Email đã tồn tại trong hệ thống.';
        } else {
            
            // 2.3. Mã hóa mật khẩu
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $role_id = 2; // Gán Role_Id mặc định cho User thường
            
            // 2.4. Thực hiện INSERT: Đã thêm Role_Id và sử dụng Password_Hash
            // Phải có 4 tham số: Username, Email, Password_Hash, Role_Id
            $stmt_insert = $conn->prepare("INSERT INTO Users (Username, Email, Password_Hash, Role_Id) VALUES (?, ?, ?, ?)");
            
            // Đã sửa lỗi: sử dụng "sssi" (3 string, 1 integer) và 4 biến
            $stmt_insert->bind_param("sssi", $username, $email, $hashed_password, $role_id);
            
            if ($stmt_insert->execute()) {
                $success_message = 'Đăng ký thành công! Bạn có thể <a href="login.php">Đăng nhập</a> ngay bây giờ.';
                $username = ''; // Xóa giá trị sau khi thành công
                $email = '';
            } else {
                $error_message = 'Lỗi đăng ký: ' . $conn->error;
            }
            $stmt_insert->close();
        }
        $stmt_check->close();
    }
}

$conn->close();

$page_title = 'Đăng Ký Tài Khoản'; 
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
        .auth-container { max-width: 400px; margin: 50px auto; padding: 30px; background-color: #1e1e1e; border-radius: 8px; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.5); text-align: center; min-height: 70vh; }
        .auth-container h2 { color: #4CAF50; margin-bottom: 30px; font-size: 2em; }
        .form-group { margin-bottom: 20px; text-align: left; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: bold; color: #ccc; }
        .form-group input { width: 100%; padding: 12px; border: 1px solid #333; background-color: #2a2a2a; color: #fff; border-radius: 4px; box-sizing: border-box; }
        .btn-submit { width: 100%; padding: 12px; background-color: #4CAF50; color: #000; font-size: 1.1em; font-weight: bold; border: none; border-radius: 4px; cursor: pointer; transition: background-color 0.3s; margin-top: 10px; }
        .btn-submit:hover { background-color: #388e3c; }
        .error-message { background-color: #dc3545; color: white; padding: 10px; border-radius: 4px; margin-bottom: 20px; font-weight: bold; }
        .success-message { background-color: #28a745; color: white; padding: 10px; border-radius: 4px; margin-bottom: 20px; font-weight: bold; }
        .success-message a { color: #fff; font-weight: bold; }
        .auth-link { display: block; margin-top: 20px; color: #ff4d4d; text-decoration: none; }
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
                <a href="login.php" class="action-link link-login">Đăng nhập</a>
                <a href="register.php" class="action-link link-register active">Đăng ký</a>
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
            <h2>TẠO TÀI KHOẢN MỚI</h2>
            <?php if (!empty($error_message)): ?>
                <div class="error-message"><?php echo $error_message; ?></div>
            <?php endif; ?>
            <?php if (!empty($success_message)): ?>
                <div class="success-message"><?php echo $success_message; ?></div>
            <?php endif; ?>

            <form action="register.php" method="POST">
                <div class="form-group">
                    <label for="username">Tên đăng nhập (*)</label>
                    <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($username); ?>" required>
                </div>
                <div class="form-group">
                    <label for="email">Địa chỉ Email (*)</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
                </div>
                <div class="form-group">
                    <label for="password">Mật khẩu (*)</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Xác nhận Mật khẩu (*)</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                <button type="submit" name="register" class="btn-submit">ĐĂNG KÝ TÀI KHOẢN</button>
            </form>

            <a href="login.php" class="auth-link">Đã có tài khoản? Đăng nhập ngay!</a>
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
                      <img src="https://tse3.mm.bing.net/th/id/OIP.Q-0dRoWh53aDbPGVV8_KcwHaGL?pid=Api&h=220&P=0" alt="Visa" title="Visa/Mastercard">
                    <img src="https://up.yimg.com/ib/th/id/OIP.qgSqaP1s_zJ9Rs7xidSY6wHaHa?pid=Api&rs=1&c=1&qlt=95&w=95&h=95" alt="Momo" title="Momo">
                    <img src="https://tse2.mm.bing.net/th/id/OIP.0tedQhMeBulqD0A0CsantAHaHa?pid=Api&h=220&P=0" alt="Bank Transfer" title="Chuyển khoản">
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
             <p> SÁNG TÁC  <?php echo date("Y"); ?> WEB PROGRAMMING TOÀN NV</p>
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