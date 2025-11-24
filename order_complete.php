<?php
session_start();
include 'db_connect.php'; 

$page_title = 'Đặt Hàng Thành Công!';
$css_path = 'css/style.css';

// Lấy Order ID cuối cùng để hiển thị
$order_id = isset($_SESSION['last_order_id']) ? $_SESSION['last_order_id'] : 'Không xác định';

// TẢI DANH MỤC SẢN PHẨM cho Menu
$sql_cat_menu = "SELECT Category_Id, Name FROM Categories ORDER BY Category_Id ASC";
$categories_menu = $conn->query($sql_cat_menu)->fetch_all(MYSQLI_ASSOC);

// Nếu không có Order ID, chuyển hướng về trang chủ
if ($order_id === 'Không xác định') {
    header('Location: index.php');
    exit();
}

// Truy vấn thông tin đơn hàng để lấy Tổng tiền
$order_info = [];
$stmt_info = $conn->prepare("SELECT Total_Amount, Payment_Method FROM orders WHERE Order_Id = ?");
$stmt_info->bind_param("i", $order_id);
$stmt_info->execute();
$result_info = $stmt_info->get_result();
if ($result_info->num_rows > 0) {
    $order_info = $result_info->fetch_assoc();
}
$conn->close();

$payment_method = $order_info['Payment_Method'] ?? '';
$final_total = $order_info['Total_Amount'] ?? 0;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title> 
    <link rel="stylesheet" href="<?php echo $css_path; ?>"> 
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700&family=Poppins:wght@700&display=swap" rel="stylesheet"> 
    
    <style>
        /* CSS riêng cho trang hoàn tất */
        .complete-container {
            padding: 50px 0;
            max-width: 800px;
            margin: 0 auto;
            text-align: center;
        }
        .success-box {
            background-color: var(--color-surface);
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.6);
            border-top: 5px solid var(--color-secondary);
        }
        .success-box h1 {
            color: var(--color-secondary);
            font-size: 2.5em;
            text-shadow: 0 0 10px rgba(0, 255, 255, 0.5);
            margin-bottom: 20px;
        }
        .success-icon {
            color: var(--color-primary);
            font-size: 4em;
            margin-bottom: 25px;
        }
        .order-info p {
            font-size: 1.1em;
            color: var(--color-text-dim);
            margin-bottom: 15px;
        }
        .order-info span {
            color: var(--color-primary);
            font-weight: bold;
        }
        
        /* Thông tin Chuyển khoản */
        .bank-transfer-info {
            background-color: #0f0f0f;
            padding: 20px;
            border: 2px dashed var(--color-primary);
            border-radius: 8px;
            margin-top: 30px;
            text-align: left;
        }
        .bank-transfer-info h3 {
            color: #ffd700; /* Vàng Neon */
            font-size: 1.5em;
            border-bottom: 1px solid #444;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        .bank-detail-row {
            display: flex;
            justify-content: space-between;
            padding: 5px 0;
        }
        .bank-detail-row strong {
            color: var(--color-text);
            font-weight: 600;
        }
        .bank-detail-row .detail-value {
            color: var(--color-secondary);
            font-weight: bold;
        }
    </style>
</head>
<body>
    
    <header class="main-header">
        <div class="header-top-bar">
            <div class="container-fluid">
                📞 Hotline: 0946 670 006 | 🚚 Giao hàng toàn quốc
            </div>
        </div>

        <div class="header-main-content container-fluid">
            <a href="index.php" class="logo-gaming-store">LOGO GAMING STORE</a>
            
            <form action="search.php" method="GET" class="search-bar">
                <input type="text" name="q" placeholder="Tìm kiếm bàn phím, tai nghe..." required>
                <button type="submit" class="btn-search">🔎</button>
            </form>
            
            <div class="user-actions">
                <a href="cart.php" class="action-link link-cart">🛒 Giỏ hàng</a>
                <?php if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true): ?>
                    <span class="action-link">Xin chào, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    <a href="logout.php" class="action-link link-login">Đăng xuất</a>
                <?php else: ?>
                    <a href="login.php" class="action-link link-login">Đăng nhập</a>
                    <a href="register.php" class="action-link link-register">Đăng ký</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <nav class="main-nav">
        <div class="container">
            <a href="index.php" class="nav-link">Trang Chủ</a>
            <?php foreach ($categories_menu as $cat): ?>
                <a 
                    href="products.php?cat=<?php echo $cat['Category_Id']; ?>" 
                    class="nav-link"
                >
                    <?php echo htmlspecialchars($cat['Name']); ?>
                </a>
            <?php endforeach; ?>
            <a href="news.php" class="nav-link">Tin Tức Công Nghệ</a>
            <a href="yearly_sale.php" class="nav-link">
                <i class="fas fa-bolt"></i> Siêu Sale Cuối Năm
            </a>
            <a href="contact.php" class="nav-link">Liên Hệ & Hỗ Trợ</a>
        </div>
    </nav>
    <main class="container complete-container">
        <div class="success-box">
            <div class="success-icon"><i class="fas fa-check-circle"></i></div>
            <h1>ĐẶT HÀNG THÀNH CÔNG!</h1>
            
            <div class="order-info">
                <p>Mã đơn hàng của bạn là: <span>#<?php echo $order_id; ?></span></p>
                <p>Chúng tôi sẽ xử lý đơn hàng của bạn sớm nhất.</p>
                <p style="font-size: 1.2em; font-weight: bold; color: var(--color-text);">
                    Tổng tiền cần thanh toán: <span style="font-size: 1.4em;"><?php echo number_format($final_total, 0, ',', '.'); ?> VNĐ</span>
                </p>
            </div>
            
            <?php if ($payment_method == 'Chuyển Khoản Ngân Hàng'): ?>
                <div class="bank-transfer-info">
                    <h3>THÔNG TIN CHUYỂN KHOẢN NGÂN HÀNG</h3>
                    <p style="color: #ffcc00; font-weight: bold;">Vui lòng chuyển khoản chính xác số tiền trên để đơn hàng được xác nhận nhanh chóng!</p>
                    
                    <div class="bank-detail-row">
                        <strong>Ngân hàng:</strong>
                        <span class="detail-value">TECHCOMBANK (TCB)</span>
                    </div>
                    <div class="bank-detail-row">
                        <strong>Số tài khoản:</strong>
                        <span class="detail-value">999 888 6666</span>
                    </div>
                    <div class="bank-detail-row">
                        <strong>Tên tài khoản:</strong>
                        <span class="detail-value">CTY TNHH LOGO GAMING</span>
                    </div>
                    <div class="bank-detail-row">
                        <strong>Nội dung chuyển khoản (*):</strong>
                        <span class="detail-value">THANHTOAN #<?php echo $order_id; ?></span>
                    </div>
                    
                    <p style="font-size: 0.9em; margin-top: 10px;">(*) Vui lòng ghi đúng nội dung chuyển khoản để hệ thống tự động xác nhận.</p>
                </div>
            <?php endif; ?>

            <a href="index.php" class="btn-primary" style="margin-top: 30px; padding: 12px 30px;">
                QUAY VỀ TRANG CHỦ
            </a>
        </div>
    </main>

    <footer class="main-footer">
        <div class="container footer-content">
            <div class="footer-section footer-about">
                <h3>Về Công ty TNHH Thương Mại LOGO GAMING</h3>
                <p>LOGO GAMING là một trong những shop gaming gear chuyên nghiệp hàng đầu tại Việt Nam. Chúng tôi cam kết mang đến những sản phẩm chất lượng cao và trải nghiệm mua sắm tốt nhất cho game thủ.</p>
                <div class="social-links">
                    <a href="#" class="social-icon">f</a> <a href="#" class="social-icon">G+</a> <a href="#" class="social-icon">T</a> </div>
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