<?php
// BẢO VỆ SESSION VÀ KẾT NỐI DB
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Đảm bảo file db_connect.php tồn tại
include 'db_connect.php'; 

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$order = null;

// 1. LẤY THÔNG TIN ĐƠN HÀNG
if ($order_id > 0 && isset($conn) && $conn) {
    $stmt = $conn->prepare("SELECT * FROM Orders WHERE Order_Id = ?");
    if ($stmt === false) {
        $order_error = "Lỗi truy vấn Database: " . $conn->error;
    } else {
        $stmt->bind_param("i", $order_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $order = $result->fetch_assoc();
        $stmt->close();
    }
}

// 2. CẤU HÌNH CỔNG THANH TOÁN & ĐỐI TÁC HỖ TRỢ
// Thông tin nhận tiền của bạn (Dùng cho QR Code ngân hàng truyền thống)
$MY_BANK_ID = 'VP BANK';            // Mã ngân hàng (ví dụ: VPB)
$MY_ACCOUNT_NO = '86928838888'; // Số tài khoản của bạn
$MY_ACCOUNT_NAME = 'NGUYEN VAN TOAN'; // Tên chủ tài khoản
$TEMPLATE = 'compact2'; 

// ĐƯỜNG DẪN QR CODE CỐ ĐỊNH CỦA BẠN ĐƯỢC CHÈN VÀO ĐÂY
$FIXED_QR_URL = "https://scontent.fdad3-3.fna.fbcdn.net/v/t1.15752-9/583105323_1896664054532733_7468523132712091030_n.jpg?stp=dst-jpg_p480x480_tt6&_nc_cat=111&ccb=1-7&_nc_sid=0024fc&_nc_eui2=AeFL3x_6ab66yrMGNW9GNILcNrFFr1JIGnA2sUWvUkgacM7vjpXQgJls2nya8XSvN8YtG4jQP2jdPuxYfKijqvcR&_nc_ohc=Nh88rCwtT2kQ7kNvwGqYGxY&_nc_oc=AdkjdAQbAKSONSVsytWCPlF6IbUw53y54m1XGvCiZPxMmhq_jWIy5b256D42fDQqREyJdZyK62ipZ7WviqjFZLBb&_nc_ad=z-m&_nc_cid=1229&_nc_zt=23&_nc_ht=scontent.fdad3-3.fna&oh=03_Q7cD3wEFxM8W78Jx2kN13zs3q8qX5-tHFJpurxn_RavkIlbMcA&oe=6949E7D6";


// Danh sách các đối tác bạn hỗ trợ
$PARTNERS = [
    // Ngân hàng/VietQR
    ['id' => 'QR', 'name' => 'Thanh Toán QR/Napass', 'logo' => 'fas fa-qrcode', 'color' => '#28a745', 'type' => 'Bank'],
    ['id' => 'VISA', 'name' => 'Thẻ Visa/Mastercard', 'logo' => 'fab fa-cc-visa', 'color' => '#1476d8', 'type' => 'Card'],
    // Tổ chức tài chính / Trả góp
    ['id' => 'HDS', 'name' => 'Trả Góp HD Saison', 'logo' => 'fas fa-hand-holding-usd', 'color' => '#ff7d00', 'type' => 'Finance'],
    ['id' => 'MCC', 'name' => 'Trả Góp MC Credit', 'logo' => 'fas fa-credit-card', 'color' => '#9e56af', 'type' => 'Finance'],
    ['id' => 'MOMO', 'name' => 'Ví Điện Tử Momo', 'logo' => 'fas fa-wallet', 'color' => '#b0006b', 'type' => 'Wallet'],
    ['id' => 'VNPAY', 'name' => 'VNPAY/Cổng thanh toán', 'logo' => 'fas fa-mobile-alt', 'color' => '#f26522', 'type' => 'Gateway'],
];

$page_title = 'Đặt hàng thành công';
if (isset($conn) && $conn) {
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title><?php echo $page_title; ?></title> 
    <link rel="stylesheet" href="css/style.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700&family=Poppins:wght@700&display=swap" rel="stylesheet"> 
    <style>
        body { background: #1a1a1a; color: #ccc; font-family: 'Open Sans', sans-serif; padding-top: 50px; }
        .success-box { max-width: 850px; margin: 0 auto; background: #1e1e1e; padding: 40px; border-radius: 10px; box-shadow: 0 5px 20px rgba(0,0,0,0.5); border-top: 5px solid #28a745; text-align: center; }
        h1 { color: #28a745; margin-bottom: 10px; font-family: 'Poppins', sans-serif; font-size: 2.2em; }
        .order-id { font-size: 1.3em; color: white; margin-bottom: 20px; }
        .order-id strong { color: #ff4d4d; }
        
        /* CSS cho khung QR/Thanh toán chính */
        .bank-info-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            background: #2a2a2a;
            padding: 30px 20px;
            border-radius: 10px;
            margin-top: 30px;
            border: 2px dashed #ffc107;
        }
        .qr-image {
            max-width: 300px;
            width: 100%;
            border-radius: 8px;
            margin-bottom: 15px;
            border: 5px solid white;
        }
        .bank-text { text-align: left; width: 100%; max-width: 450px; margin: 0 auto; }
        .bank-text p { margin: 10px 0; font-size: 1.1em; border-bottom: 1px dashed #444; padding-bottom: 5px; display: flex; justify-content: space-between; }
        .bank-text span { color: #ffc107; font-weight: bold; }
        
        /* --- NÂNG CẤP GIAO DIỆN CHỌN ĐỐI TÁC --- */
        .partner-list {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 15px;
            margin: 20px 0 30px;
        }
        .partner-button {
            background: #222;
            color: #fff;
            border: 2px solid transparent;
            border-radius: 8px;
            padding: 10px 15px;
            cursor: pointer;
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 210px;
            transition: all 0.2s;
            text-align: left;
        }
        .partner-button:hover, .partner-button.active {
            border-color: var(--button-color); /* Dùng JS set màu border */
            transform: translateY(-3px);
            box-shadow: 0 5px 10px rgba(0,0,0,0.3);
        }
        .partner-button i { font-size: 1.2em; }

        /* CSS ẩn/hiện nội dung thanh toán */
        .payment-details { 
            display: none; 
            border-top: 1px dashed #444; 
            padding-top: 20px;
            width: 100%;
            max-width: 450px;
        }
        .payment-details.active { 
            display: block; 
            text-align: center;
        }
        .payment-details button { margin-top: 15px; }
        .payment-details .note { margin-top: 0; }
        
        .btn-home { display: inline-block; margin-top: 30px; padding: 12px 30px; background: #ff4d4d; color: white; text-decoration: none; font-weight: bold; border-radius: 4px; font-size: 1.1em; }
        .btn-home:hover { background: #cc3c3c; }
        .note { font-size: 0.9em; color: #999; margin-top: 15px; font-style: italic; }
    </style>
</head>
<body>

    <main class="container">
        <div class="success-box">
            <i class="fas fa-check-circle" style="font-size: 4em; color: #28a745; margin-bottom: 20px;"></i>
            <h1>ĐẶT HÀNG THÀNH CÔNG!</h1>
            <p>Cảm ơn bạn đã mua sắm tại LOGO GAMING STORE.</p>
            
            <?php if ($order): ?>
                <p class="order-id">Mã đơn hàng: <strong>#<?php echo $order['Order_Id']; ?></strong></p>
                <p>Tổng thanh toán: <strong style="color: #ffc107; font-size: 1.5em;"><?php echo number_format($order['Total_Amount'], 0, ',', '.'); ?> VNĐ</strong></p>

                <?php if ($order['Payment_Method'] == 'Chuyển Khoản Ngân Hàng'): 
                    // Dữ liệu nội dung chuyển khoản
                    $amount = intval($order['Total_Amount']);
                    $order_id_full = $order['Order_Id'];
                    $content = "THANHTOAN " . $order_id_full; 
                ?>
                    <div class="bank-info-container">
                        <h3 style="color: #ffc107; margin-top: 0;">CHỌN PHƯƠNG THỨC THANH TOÁN CHI TIẾT</h3>
                        
                        <div class="partner-list">
                            <?php foreach ($PARTNERS as $partner): ?>
                                <button 
                                    class="partner-button" 
                                    data-id="<?php echo $partner['id']; ?>" 
                                    data-color="<?php echo $partner['color']; ?>"
                                    onclick="selectPartner('<?php echo $partner['id']; ?>', '<?php echo $partner['color']; ?>')"
                                >
                                    <i class="<?php echo $partner['logo']; ?>" style="color: <?php echo $partner['color']; ?>"></i>
                                    <?php echo $partner['name']; ?>
                                </button>
                            <?php endforeach; ?>
                        </div>

                        <div id="payment-details-wrapper">
                            
                            <div id="details-QR" class="payment-details active">
                                <img src="https://scontent.fdad3-3.fna.fbcdn.net/v/t1.15752-9/583105323_1896664054532733_7468523132712091030_n.jpg?stp=dst-jpg_p480x480_tt6&_nc_cat=111&ccb=1-7&_nc_sid=0024fc&_nc_eui2=AeFL3x_6ab66yrMGNW9GNILcNrFFr1JIGnA2sUWvUkgacM7vjpXQgJls2nya8XSvN8YtG4jQP2jdPuxYfKijqvcR&_nc_ohc=Nh88rCwtT2kQ7kNvwGqYGxY&_nc_oc=AdkjdAQbAKSONSVsytWCPlF6IbUw53y54m1XGvCiZPxQmhq_jWIy5b256D42fDQqREyJdZyK62ipZ7WviqjFZLBb&_nc_ad=z-m&_nc_cid=1229&_nc_zt=23&_nc_ht=scontent.fdad3-3.fna&oh=03_Q7cD3wEFxM8W78Jx2kN13zs3q8qX5-tHFJpurxn_RavkIlbMcA&oe=6949E7D6" alt="Mã QR Chuyển khoản" class="qr-image">
                                
                                <div class="bank-text">
                                    <p>Ngân hàng: <span><?php echo $MY_BANK_ID; ?></span></p>
                                    <p>Số tài khoản: <span><?php echo $MY_ACCOUNT_NO; ?></span></p>
                                    <p>Chủ tài khoản: <span><?php echo $MY_ACCOUNT_NAME; ?></span></p>
                                    <p>Số tiền: <span><?php echo number_format($amount, 0, ',', '.'); ?> đ</span></p>
                                    <p>Nội dung: <span style="color: #28a745;"><?php echo $content; ?></span></p>
                                </div>
                            </div>

                            <div id="details-VISA" class="payment-details">
                                <p style="color:#1476d8; font-weight: bold;"><i class="fas fa-lock"></i> Thanh toán an toàn qua Cổng [VNPAY/OnePay]...</p>
                                <button style="background:#1476d8; color:white; padding:10px 20px; border:none; border-radius:4px;">Thanh toán bằng Thẻ</button>
                                <p class="note">Bạn sẽ được chuyển hướng đến trang của Ngân hàng/Tổ chức thẻ để hoàn tất.</p>
                            </div>

                            <div id="details-HDS" class="payment-details">
                                <p style="color:#ff7d00; font-weight: bold;"><i class="fas fa-hand-holding-usd"></i> Trả Góp qua HD SAISON</p>
                                <p>Để sử dụng dịch vụ trả góp, vui lòng liên hệ **Hotline: 0392.580.815** để được hỗ trợ làm hồ sơ (Cần API tích hợp).</p>
                                <button style="background:#ff7d00; color:white; padding:10px 20px; border:none; border-radius:4px;">Liên hệ ngay</button>
                            </div>
                            
                            <div id="details-MCC" class="payment-details">
                                <p style="color:#9e56af; font-weight: bold;"><i class="fas fa-credit-card"></i> Trả Góp qua MC Credit</p>
                                <p>Để sử dụng dịch vụ trả góp, vui lòng liên hệ **Hotline: 0392.580.815** để được hỗ trợ làm hồ sơ.</p>
                                <button style="background:#9e56af; color:white; padding:10px 20px; border:none; border-radius:4px;">Liên hệ ngay</button>
                            </div>

                            <div id="details-MOMO" class="payment-details">
                                <p style="color:#b0006b; font-weight: bold;"><i class="fas fa-wallet"></i> Thanh toán bằng Ví Momo</p>
                                <p>Bấm nút bên dưới để tạo mã QR/link thanh toán Momo động (Cần API tích hợp).</p>
                                <button style="background:#b0006b; color:white; padding:10px 20px; border:none; border-radius:4px;">Thanh toán bằng Momo</button>
                            </div>
                            
                            <div id="details-VNPAY" class="payment-details">
                                <p style="color:#f26522; font-weight: bold;"><i class="fas fa-mobile-alt"></i> Thanh toán qua Cổng VNPAY</p>
                                <p>Hỗ trợ thanh toán qua hơn 40 ngân hàng và ví điện tử khác nhau.</p>
                                <button style="background:#f26522; color:white; padding:10px 20px; border:none; border-radius:4px;">Thanh toán VNPAY</button>
                            </div>

                        </div> <p class="note">Vui lòng sử dụng nội dung chuyển khoản **<?php echo $content; ?>** để đơn hàng được xử lý tự động và nhanh nhất.</p>
                    </div>

                <?php else: ?>
                    <div style="margin-top: 30px; padding: 20px; background: #2a2a2a; border-radius: 8px;">
                        <h3 style="color: #fff;">Thanh toán khi nhận hàng (COD)</h3>
                        <p>Đơn hàng sẽ được giao đến địa chỉ của bạn. Vui lòng chuẩn bị tiền mặt khi nhận hàng.</p>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <p class="error" style="color:#ff4d4d;">Không tìm thấy thông tin đơn hàng. Vui lòng kiểm tra lại đường dẫn hoặc liên hệ hỗ trợ.</p>
            <?php endif; ?>
            
            <a href="index.php" class="btn-home"><i class="fas fa-arrow-left"></i> Quay về trang chủ</a>
        </div>
    </main>

<script>
    // Hàm xử lý khi người dùng chọn phương thức thanh toán
    function selectPartner(partnerId, color) {
        // 1. Ẩn tất cả chi tiết thanh toán
        document.querySelectorAll('.payment-details').forEach(el => {
            el.classList.remove('active');
        });

        // 2. Hiện chi tiết thanh toán của đối tác được chọn
        const selectedDetails = document.getElementById('details-' + partnerId);
        if (selectedDetails) {
            selectedDetails.classList.add('active');
        }

        // 3. Đổi trạng thái active cho nút bấm
        document.querySelectorAll('.partner-button').forEach(btn => {
            btn.classList.remove('active');
            btn.style.setProperty('--button-color', '#444'); // reset color
        });
        
        const activeButton = document.querySelector(`.partner-button[data-id="${partnerId}"]`);
        if (activeButton) {
            activeButton.classList.add('active');
            // Cập nhật biến CSS cho border
            activeButton.style.setProperty('--button-color', color);
        }
    }
    
    // Set mặc định chọn QR khi load trang
    document.addEventListener('DOMContentLoaded', () => {
        const isBankTransfer = <?php echo ($order && $order['Payment_Method'] == 'Chuyển Khoản Ngân Hàng') ? 'true' : 'false'; ?>;
        if (isBankTransfer) {
            selectPartner('QR', '#28a745');
        }
    });
</script>
</body>
</html>