<?php
$page_title = 'Hướng Dẫn Thanh Toán'; 
include 'header.php'; 
echo '<link rel="stylesheet" href="css/content_pages.css">';
?>

<main class="container page-content content-page">
    <h1 class="content-title">HƯỚNG DẪN THANH TOÁN</h1>
    
    <section class="section-steps">
        <h2>Các Bước Thanh Toán Đơn Hàng</h2>
        <ol class="guide-list">
            <li><strong>Đặt hàng:</strong> Truy cập trang <a href="cart.php">Giỏ hàng</a>, kiểm tra lại danh sách sản phẩm và nhấn nút **THANH TOÁN**.</li>
            <li><strong>Điền Thông Tin:</strong> Tại trang <a href="checkout.php">Thanh Toán</a>, điền chính xác Tên, Số điện thoại và Địa chỉ nhận hàng.</li>
            <li><strong>Chọn Phương Thức:</strong> Lựa chọn một trong các phương thức thanh toán dưới đây.</li>
            <li><strong>Hoàn Tất:</strong> Xác nhận **HOÀN TẤT ĐẶT HÀNG**. Hệ thống sẽ gửi mã đơn hàng và Email xác nhận.</li>
        </ol>
    </section>
    
    <section class="section-methods">
        <h2>Phương Thức Thanh Toán</h2>
        <div class="method-cards">
            
            <div class="method-card">
                <h3>1. Thanh Toán Khi Nhận Hàng (COD)</h3>
                <p>Bạn sẽ thanh toán trực tiếp bằng tiền mặt cho nhân viên giao hàng khi nhận được sản phẩm tại địa chỉ đã đăng ký.</p>
                <p class="note"><strong>Lưu ý:</strong> Áp dụng cho đơn hàng có giá trị dưới 20,000,000 VNĐ.</p>
            </div>
            
            <div class="method-card">
                <h3>2. Chuyển Khoản Ngân Hàng</h3>
                <p>Vui lòng chuyển khoản tổng giá trị đơn hàng vào một trong các tài khoản sau:</p>
                <div class="bank-details">
                    <p><strong>Ngân hàng:</strong> VPBank (Ngân hàng Việt Nam Thịnh Vượng)</p>
                    <p><strong>Số Tài Khoản:</strong> 0123 4567 8910 111</p>
                    <p><strong>Chủ Tài Khoản:</strong> CÔNG TY TNHH GAMING GEAR XYZ</p>
                    <p class="note"><strong>Nội dung chuyển khoản:</strong> [SĐT của bạn] [Mã đơn hàng] (Ví dụ: 0987xxxxxx #12345)</p>
                </div>
            </div>
            
            <div class="method-card">
                <h3>3. Thanh Toán Trực Tuyến (MoMo, ZaloPay, Thẻ Tín Dụng)</h3>
                <p>Hệ thống sẽ chuyển bạn đến cổng thanh toán trực tuyến (VNPAY/VNPay) để quét mã QR hoặc nhập thông tin thẻ. Đây là phương thức nhanh chóng và an toàn nhất.</p>
            </div>
        </div>
        
    </section>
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
                    <li><a href="about.php">Giới thiệu</a></li>
                    <li><a href="payment_guide.php">Hướng dẫn thanh toán</a></li>
                    <li><a href="warranty_policy.php">Chính sách bảo hành</a></li>
                    <li><a href="terms_of_service.php">Điều khoản dịch vụ</a></li>
                    <li><a href="contact.php">Liên hệ</a></li>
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

    <div id="fb-root"></div>
    <script>
      window.fbAsyncInit = function() {
        FB.init({
          xfbml            : true,
          version          : 'v18.0' 
        });
      };

      (function(d, s, id) {
        var js, fjs = d.getElementsByTagName(s)[0];
        if (d.getElementById(id)) return;
        js = d.createElement(s); js.id = id;
        js.src = 'https://connect.facebook.net/vi_VN/sdk/xfbml.customerchat.js';
        fjs.parentNode.insertBefore(js, fjs);
      }(document, 'script', 'facebook-jssdk'));
    </script>

    <div 
      class="fb-customerchat"
      attribution="setup_tool"
      page_id="YOUR_PAGE_ID_HERE" 
      theme_color="#ff4d4d"
      logged_in_greeting="Xin chào! Chúng tôi có thể hỗ trợ gì cho bạn hôm nay?"
      logged_out_greeting="Xin chào! Hãy đăng nhập để trò chuyện với chúng tôi."
    ></div>
<?php

?>