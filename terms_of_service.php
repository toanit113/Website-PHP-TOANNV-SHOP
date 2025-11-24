<?php
$page_title = 'Điều Khoản Dịch Vụ'; 
include 'header.php'; 
echo '<link rel="stylesheet" href="css/content_pages.css">';
?>

<main class="container page-content content-page">
    <h1 class="content-title">ĐIỀU KHOẢN DỊCH VỤ</h1>
    
    <section class="section-general">
        <h2>1. Chấp Thuận Điều Khoản</h2>
        <p>Khi truy cập và sử dụng website **Gaming Gear XYZ**, quý khách đồng ý chịu sự ràng buộc của các điều khoản dịch vụ (TOS) này. Nếu quý khách không đồng ý với bất kỳ điều khoản nào, vui lòng không sử dụng dịch vụ của chúng tôi.</p>
    </section>

    <section class="section-user">
        <h2>2. Nghĩa Vụ Của Người Dùng</h2>
        <ul>
            <li>Cung cấp thông tin cá nhân (Tên, Email, Địa chỉ, SĐT) chính xác và đầy đủ khi đăng ký tài khoản hoặc đặt hàng.</li>
            <li>Chịu trách nhiệm bảo mật tài khoản và mật khẩu của mình.</li>
            <li>Không sử dụng website để thực hiện các hành vi vi phạm pháp luật, gây hại hoặc làm gián đoạn dịch vụ.</li>
        </ul>
    </section>
    
    <section class="section-order">
        <h2>3. Quy Trình Đặt Hàng và Giá Cả</h2>
        <ul>
            <li>Giá sản phẩm niêm yết trên website là giá cuối cùng, chưa bao gồm chi phí vận chuyển.</li>
            <li>Đơn hàng chỉ được xem là hợp lệ khi được hệ thống xác nhận qua email hoặc tin nhắn.</li>
            <li>Chúng tôi có quyền từ chối hoặc hủy bỏ đơn hàng nếu phát hiện có gian lận hoặc lỗi kỹ thuật về giá/tồn kho.</li>
        </ul>
    </section>

    <section class="section-privacy">
        <h2>4. Chính Sách Bảo Mật</h2>
        <p>Thông tin cá nhân của quý khách sẽ được bảo mật tuyệt đối. Chúng tôi cam kết không tiết lộ thông tin khách hàng cho bên thứ ba, ngoại trừ trường hợp pháp luật yêu cầu hoặc để phục vụ quá trình vận chuyển đơn hàng.</p>
        <p>Chi tiết vui lòng xem tại trang <a href="privacy_policy.php">Chính Sách Bảo Mật</a>.</p>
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