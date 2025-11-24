<?php
// Định nghĩa tiêu đề trang
$page_title = 'Về Chúng Tôi'; 

// 1. CHÈN HEADER: Khởi tạo session, KẾT NỐI DB ($conn), và hiển thị Header
include 'header.php'; 

// File CSS chung cho các trang nội dung
echo '<link rel="stylesheet" href="css/content_pages.css">';
?>

<main class="container page-content content-page">
    <h1 class="content-title">VỀ CỬA HÀNG GAMING GEAR XYZ</h1>
    
    <section class="section-vision">
        <h2>Tầm Nhìn & Sứ Mệnh</h2>
        <p><strong>Gaming Gear XYZ</strong> được thành lập với sứ mệnh mang đến những thiết bị gaming chất lượng cao và tiên tiến nhất cho cộng đồng game thủ Việt Nam. Chúng tôi tin rằng, với những công cụ phù hợp, mỗi game thủ đều có thể phát huy tối đa tiềm năng và chinh phục mọi đấu trường ảo.</p>
        <p>Chúng tôi không chỉ bán sản phẩm; chúng tôi bán trải nghiệm đỉnh cao.</p>
        
    </section>

    <section class="section-value">
        <h2>Giá Trị Cốt Lõi</h2>
        <div class="value-points">
            <div class="value-card">
                <h3>Chất Lượng Tối Ưu</h3>
                <p>Tất cả sản phẩm đều được kiểm định nghiêm ngặt, đảm bảo hiệu suất và độ bền bỉ vượt trội.</p>
            </div>
            <div class="value-card">
                <h3>Đổi Mới Công Nghệ</h3>
                <p>Chúng tôi liên tục cập nhật những công nghệ gaming mới nhất trên thị trường toàn cầu.</p>
            </div>
            <div class="value-card">
                <h3>Khách Hàng Là Số 1</h3>
                <p>Cung cấp dịch vụ hỗ trợ tận tâm, chuyên nghiệp, trước và sau khi mua hàng.</p>
            </div>
        </div>
    </section>

    <section class="section-team">
        <h2>Đội Ngũ Chuyên Gia</h2>
        <p>Đội ngũ của chúng tôi là những người đam mê công nghệ và game thủ chuyên nghiệp, sẵn sàng tư vấn và giúp bạn lựa chọn thiết bị hoàn hảo nhất.</p>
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