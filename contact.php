<?php
// === 1. KHỞI TẠO & KẾT NỐI ===
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db_connect.php'; 

$page_title = 'Liên Hệ & Hỗ Trợ - LOGO GAMING';

// === 2. XỬ LÝ FORM GỬI TIN NHẮN ===
$msg_alert = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Lấy dữ liệu
    $sender_name = trim($_POST['name'] ?? '');
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $phone = trim($_POST['phone'] ?? '');
    $content = trim($_POST['message'] ?? '');
    
    // Tự động tạo tiêu đề
    $subject = "Liên hệ từ: " . $sender_name . ($phone ? " - SĐT: $phone" : "");

    // Validate
    if (empty($sender_name) || empty($email) || empty($content) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $msg_alert = '<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> Vui lòng điền đầy đủ Tên, Email và Nội dung.</div>';
    } else {
        if (isset($conn) && $conn) {
            // Chuẩn bị SQL chèn vào bảng Messages
            // Giả sử bảng Messages có các cột: sender_name, email, subject, content
            $sql = "INSERT INTO Messages (sender_name, email, subject, content) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            
            if ($stmt) {
                $stmt->bind_param("ssss", $sender_name, $email, $subject, $content);
                if ($stmt->execute()) {
                    $msg_alert = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Cảm ơn bạn! Tin nhắn đã được gửi thành công.</div>';
                    // Reset biến để clear form
                    $sender_name = $email = $phone = $content = ''; 
                } else {
                    $msg_alert = '<div class="alert alert-error">Lỗi hệ thống: ' . $stmt->error . '</div>';
                }
                $stmt->close();
            } else {
                $msg_alert = '<div class="alert alert-error">Lỗi kết nối DB.</div>';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title> 
    
    <link rel="stylesheet" href="css/style.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet"> 
    
    <style>
        /* === CONTACT PAGE STYLES === */
        body { background-color: #121212; color: #e0e0e0; font-family: 'Open Sans', sans-serif; }
        .contact-wrapper { max-width: 1200px; margin: 40px auto; padding: 0 15px; }

        .page-title { text-align: center; margin-bottom: 40px; }
        .page-title h1 { font-family: 'Poppins', sans-serif; color: #fff; font-size: 2.5em; margin: 0; text-transform: uppercase; letter-spacing: 1px; }
        .page-title p { color: #888; margin-top: 10px; font-size: 1.1em; }
        .title-line { width: 80px; height: 4px; background: #ff2e63; margin: 15px auto; border-radius: 2px; }

        /* Grid Layout */
        .contact-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; margin-bottom: 50px; }
        
        /* Box Styles */
        .contact-box { background: #1e1e1e; padding: 40px; border-radius: 12px; border: 1px solid #333; box-shadow: 0 5px 20px rgba(0,0,0,0.3); transition: transform 0.3s; }
        .contact-box:hover { border-color: #ff2e63; }

        /* Left Column: Info */
        .info-title { font-family: 'Poppins', sans-serif; color: #fff; font-size: 1.5em; margin-bottom: 25px; display: flex; align-items: center; gap: 10px; }
        .info-item { display: flex; align-items: flex-start; gap: 20px; margin-bottom: 25px; }
        .info-icon { width: 50px; height: 50px; background: #252525; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.2em; color: #ff2e63; border: 1px solid #444; transition: 0.3s; }
        .info-item:hover .info-icon { background: #ff2e63; color: white; border-color: #ff2e63; transform: rotate(360deg); }
        .info-content h4 { margin: 0 0 5px; color: #fff; font-size: 1.1em; }
        .info-content p { margin: 0; color: #aaa; }
        .highlight { color: #08d9d6; font-weight: bold; }

        /* Right Column: Form */
        .form-group { margin-bottom: 20px; }
        .form-label { display: block; margin-bottom: 8px; color: #ccc; font-weight: 600; }
        .form-input { width: 100%; padding: 12px 15px; background: #121212; border: 1px solid #444; border-radius: 6px; color: white; font-family: inherit; transition: 0.3s; box-sizing: border-box; }
        .form-input:focus { border-color: #ff2e63; outline: none; box-shadow: 0 0 10px rgba(255, 46, 99, 0.2); }
        textarea.form-input { resize: vertical; min-height: 120px; }

        .btn-send { width: 100%; padding: 15px; background: linear-gradient(45deg, #ff2e63, #ff0f4b); border: none; border-radius: 6px; color: white; font-weight: 800; text-transform: uppercase; cursor: pointer; transition: 0.3s; font-size: 1.1em; letter-spacing: 1px; display: flex; align-items: center; justify-content: center; gap: 10px; }
        .btn-send:hover { transform: translateY(-3px); box-shadow: 0 10px 20px rgba(255, 46, 99, 0.4); }

        /* Alerts */
        .alert { padding: 15px; border-radius: 6px; margin-bottom: 20px; font-weight: 600; display: flex; align-items: center; gap: 10px; }
        .alert-success { background: rgba(40, 167, 69, 0.2); border: 1px solid #28a745; color: #2ecc71; }
        .alert-error { background: rgba(220, 53, 69, 0.2); border: 1px solid #dc3545; color: #ff6b6b; }

        /* Map Section */
        .map-container { width: 100%; height: 450px; border-radius: 12px; overflow: hidden; border: 1px solid #333; position: relative; }
        .map-container iframe { width: 100%; height: 100%; border: none; filter: grayscale(100%) invert(92%) contrast(83%); } /* Filter bản đồ tối màu */

        @media (max-width: 768px) {
            .contact-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

    <?php include 'header.php'; ?>

    <main class="contact-wrapper">
        <div class="page-title">
            <h1>Liên hệ & Hỗ trợ</h1>
            <div class="title-line"></div>
            <p>Chúng tôi luôn sẵn sàng lắng nghe và hỗ trợ bạn 24/7</p>
        </div>

        <div class="contact-grid">
            <div class="contact-box">
                <div class="info-title"><i class="fas fa-headset" style="color: #08d9d6;"></i> Thông tin liên hệ</div>
                
                <div class="info-item">
                    <div class="info-icon"><i class="fas fa-map-marker-alt"></i></div>
                    <div class="info-content">
                        <h4>Địa chỉ cửa hàng</h4>
                        <p>456 Gaming Road, Quận 10, TP.HCM</p>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon"><i class="fas fa-phone-alt"></i></div>
                    <div class="info-content">
                        <h4>Hotline hỗ trợ</h4>
                        <p class="highlight">0392.580.815</p>
                        <p style="font-size:0.9em;">(8:30 - 22:00 hàng ngày)</p>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon"><i class="fas fa-envelope"></i></div>
                    <div class="info-content">
                        <h4>Email</h4>
                        <p>support@logogaming.vn</p>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon"><i class="fas fa-clock"></i></div>
                    <div class="info-content">
                        <h4>Thời gian làm việc</h4>
                        

[Image of store opening hours sign]

                        <p>Thứ 2 - Thứ 7: 08:30 - 22:00</p>
                        <p>Chủ nhật: 09:00 - 18:00</p>
                    </div>
                </div>
            </div>

            <div class="contact-box">
                <div class="info-title"><i class="fas fa-paper-plane" style="color: #ff2e63;"></i> Gửi tin nhắn cho chúng tôi</div>
                
                <?php echo $msg_alert; ?>

                <form action="contact.php" method="POST">
                    <div class="form-group">
                        <label class="form-label">Họ và Tên (*)</label>
                        <input type="text" name="name" class="form-input" placeholder="Nhập tên của bạn" required value="<?php echo isset($sender_name) ? htmlspecialchars($sender_name) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Email (*)</label>
                        <input type="email" name="email" class="form-input" placeholder="email@example.com" required value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Số điện thoại</label>
                        <input type="text" name="phone" class="form-input" placeholder="Để chúng tôi gọi lại tư vấn" value="<?php echo isset($phone) ? htmlspecialchars($phone) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Nội dung cần hỗ trợ (*)</label>
                        <textarea name="message" class="form-input" placeholder="Bạn cần hỗ trợ về vấn đề gì?" required><?php echo isset($content) ? htmlspecialchars($content) : ''; ?></textarea>
                    </div>

                    <button type="submit" class="btn-send">Gửi Yêu Cầu <i class="fas fa-arrow-right"></i></button>
                </form>
            </div>
        </div>

        <h2 style="text-align:center; margin-bottom:20px; color:#fff;">VỊ TRÍ CỬA HÀNG</h2>
        <div class="map-container">
            
            <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3919.424625292211!2d106.6652391!3d10.7787659!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x31752ed2173e670d%3A0x6b80145892555c8c!2zUXXhuq1uIDEwLCBUaMOgbmggcGjhu5EgSOG7kyBDaMOtIE1pbmgsIFZp4buHdCBOYW0!5e0!3m2!1svi!2s!4v1700000000000!5m2!1svi!2s" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
        </div>
    </main>

    <?php include 'footer.php'; ?>

</body>
</html>