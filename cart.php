<?php
// === 1. KHỞI TẠO & XỬ LÝ AJAX ===
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db_connect.php'; 

// Khởi tạo giỏ hàng nếu chưa có
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// --- XỬ LÝ AJAX (Cập nhật không reload trang) ---
if (isset($_POST['action']) && $_POST['action'] == 'update_cart_ajax') {
    $pid = intval($_POST['id']);
    $qty = intval($_POST['qty']);
    $response = ['status' => 'error', 'msg' => 'Lỗi hệ thống'];

    if ($qty <= 0) {
        unset($_SESSION['cart'][$pid]);
        $response['status'] = 'removed';
    } else {
        if (isset($_SESSION['cart'][$pid])) {
            $_SESSION['cart'][$pid]['quantity'] = $qty;
            // Tính lại thành tiền của item này
            $item_total = $_SESSION['cart'][$pid]['price'] * $qty;
            $response['status'] = 'updated';
            $response['item_total'] = number_format($item_total, 0, ',', '.');
        }
    }

    // Tính lại tổng giỏ hàng
    $total_price = 0;
    $total_count = 0;
    foreach ($_SESSION['cart'] as $item) {
        $total_price += $item['price'] * $item['quantity'];
        $total_count += $item['quantity'];
    }
    
    $response['cart_total'] = number_format($total_price, 0, ',', '.');
    $response['cart_count'] = $total_count;
    
    echo json_encode($response);
    exit(); // Dừng chạy code tại đây để trả về JSON
}

// Xử lý Xóa item (Fallback nếu JS tắt hoặc gọi trực tiếp)
if (isset($_GET['remove'])) {
    $id = intval($_GET['remove']);
    unset($_SESSION['cart'][$id]);
    header("Location: cart.php");
    exit();
}

// --- CHUẨN BỊ DỮ LIỆU HIỂN THỊ ---
$page_title = 'Giỏ Hàng - LOGO GAMING';
$cart_items = $_SESSION['cart'];
$total_price = 0;
$total_quantity = 0;

foreach ($cart_items as $item) {
    $total_price += $item['price'] * $item['quantity'];
    $total_quantity += $item['quantity'];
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
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet"> 
    
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        /* === CSS RIÊNG CHO TRANG CART (Giữ nguyên để đảm bảo giao diện đẹp) === */
        body { background-color: #121212; color: #e0e0e0; font-family: 'Open Sans', sans-serif; }
        .cart-wrapper { max-width: 1200px; margin: 30px auto; padding: 0 15px; min-height: 60vh; }
        
        /* Progress Bar */
        .progress-steps { display: flex; justify-content: center; margin-bottom: 40px; }
        .step { display: flex; align-items: center; gap: 10px; color: #555; font-weight: 600; font-family: 'Poppins', sans-serif; }
        .step.active { color: #ff2e63; }
        .step span { width: 30px; height: 30px; border-radius: 50%; background: #333; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 14px; border: 2px solid #555; }
        .step.active span { background: #ff2e63; border-color: #ff2e63; }
        .step-line { width: 60px; height: 2px; background: #333; margin: 0 15px; }

        /* Layout 2 Cột */
        .cart-layout { display: flex; gap: 30px; flex-wrap: wrap; }
        .cart-list { flex: 2; min-width: 600px; }
        .cart-summary { flex: 1; min-width: 300px; }

        /* Bảng sản phẩm */
        .cart-item { display: flex; align-items: center; background: #1e1e1e; padding: 15px; border-radius: 8px; margin-bottom: 15px; border: 1px solid #333; transition: 0.3s; position: relative; }
        .cart-item:hover { border-color: #ff2e63; }
        .item-img img { width: 90px; height: 90px; object-fit: cover; border-radius: 6px; border: 1px solid #444; }
        .item-info { flex-grow: 1; padding: 0 20px; }
        .item-name { font-size: 1.1em; font-weight: bold; color: #fff; text-decoration: none; display: block; margin-bottom: 5px; }
        .item-price { color: #ccc; font-size: 0.95em; }
        .item-remove { color: #ff4d4f; font-size: 0.9em; cursor: pointer; margin-top: 5px; display: inline-block; }
        .item-remove:hover { text-decoration: underline; }

        /* Bộ điều chỉnh số lượng */
        .qty-control { display: flex; align-items: center; border: 1px solid #444; border-radius: 4px; overflow: hidden; }
        .qty-btn { background: #333; color: #fff; border: none; width: 30px; height: 30px; cursor: pointer; transition: 0.2s; }
        .qty-btn:hover { background: #ff2e63; }
        .qty-input { width: 40px; height: 30px; background: #121212; color: #fff; text-align: center; border: none; font-weight: bold; }
        .qty-input::-webkit-outer-spin-button, .qty-input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }

        .item-total-price { font-weight: bold; color: #08d9d6; font-size: 1.1em; width: 120px; text-align: right; }

        /* Cột tổng tiền (Sticky) */
        .summary-card { background: #1e1e1e; padding: 25px; border-radius: 8px; border: 1px solid #333; position: sticky; top: 20px; }
        .summary-title { font-family: 'Poppins', sans-serif; font-size: 1.2em; margin-bottom: 20px; border-bottom: 1px solid #333; padding-bottom: 10px; color: #fff; }
        .summary-row { display: flex; justify-content: space-between; margin-bottom: 15px; color: #ccc; }
        .summary-total { display: flex; justify-content: space-between; margin-top: 20px; padding-top: 15px; border-top: 1px solid #333; font-size: 1.3em; font-weight: bold; color: #ff2e63; }
        
        .btn-checkout { display: block; width: 100%; background: #ff2e63; color: white; text-align: center; padding: 15px; border-radius: 6px; font-weight: bold; text-transform: uppercase; margin-top: 20px; text-decoration: none; transition: 0.3s; }
        .btn-checkout:hover { background: #ff0f4b; box-shadow: 0 0 15px rgba(255, 46, 99, 0.4); }
        .btn-continue { display: block; text-align: center; margin-top: 15px; color: #aaa; font-size: 0.9em; text-decoration: none; }
        .btn-continue:hover { color: #fff; }

        /* Voucher & Empty Cart */
        .voucher-box { display: flex; gap: 5px; margin-bottom: 20px; }
        .voucher-input { flex: 1; background: #121212; border: 1px solid #444; padding: 10px; color: white; border-radius: 4px; }
        .btn-apply { background: #08d9d6; color: #000; border: none; padding: 0 15px; border-radius: 4px; font-weight: bold; cursor: pointer; }
        .empty-cart { text-align: center; padding: 60px 20px; }
        .empty-cart i { font-size: 4em; color: #333; margin-bottom: 20px; }

        @media (max-width: 768px) {
            .cart-layout { flex-direction: column; }
            .cart-list { min-width: 100%; }
            .cart-item { flex-wrap: wrap; }
            .item-info { width: 100%; margin: 10px 0; padding: 0; }
            .item-total-price { width: 100%; text-align: left; margin-top: 10px; color: #ff2e63; }
            .step-line { width: 20px; margin: 0 5px; }
        }
    </style>
</head>
<body>

    <?php include 'header.php'; ?>

    <main class="cart-wrapper">
        <div class="progress-steps">
            <div class="step active"><span>1</span> Giỏ hàng</div>
            <div class="step-line"></div>
            <div class="step"><span>2</span> Thanh toán</div>
            <div class="step-line"></div>
            <div class="step"><span>3</span> Hoàn tất</div>
        </div>

        <?php if (empty($cart_items)): ?>
            <div class="empty-cart">
                <i class="fas fa-shopping-basket"></i>
                <h2>Giỏ hàng của bạn đang trống</h2>
                <p style="color:#777;">Hãy chọn thêm sản phẩm để tiếp tục mua sắm nhé!</p>
                <a href="index.php" class="btn-checkout" style="width: 200px; margin: 20px auto;">QUAY LẠI CỬA HÀNG</a>
            </div>
        <?php else: ?>

            <div class="cart-layout">
                <div class="cart-list">
                    <div style="margin-bottom: 15px; color: #aaa;">Bạn có <strong><?php echo count($cart_items); ?></strong> sản phẩm trong giỏ</div>
                    
                    <?php foreach ($cart_items as $id => $item): ?>
                    <div class="cart-item" id="item-<?php echo $id; ?>">
                        <div class="item-img">
                            <img src="<?php echo htmlspecialchars($item['image'] ?? 'images/no-image.png'); ?>" alt="Product">
                        </div>
                        <div class="item-info">
                            <a href="detail.php?id=<?php echo $item['id']; ?>" class="item-name"><?php echo htmlspecialchars($item['name']); ?></a>
                            <div class="item-price">Đơn giá: <?php echo number_format($item['price'], 0, ',', '.'); ?>₫</div>
                            <div class="item-remove" onclick="removeItem(<?php echo $id; ?>)"><i class="fas fa-trash"></i> Xóa</div>
                        </div>
                        <div class="qty-control">
                            <button class="qty-btn" onclick="updateQty(<?php echo $id; ?>, -1)">-</button>
                            <input type="number" class="qty-input" id="qty-<?php echo $id; ?>" value="<?php echo $item['quantity']; ?>" readonly>
                            <button class="qty-btn" onclick="updateQty(<?php echo $id; ?>, 1)">+</button>
                        </div>
                        <div class="item-total-price" id="total-<?php echo $id; ?>">
                            <?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?>₫
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="cart-summary">
                    <div class="summary-card">
                        <div class="summary-title">Tóm tắt đơn hàng</div>
                        
                        <div class="voucher-box">
                            <input type="text" class="voucher-input" placeholder="Nhập mã giảm giá">
                            <button class="btn-apply">Áp dụng</button>
                        </div>

                        <div class="summary-row">
                            <span>Tạm tính</span>
                            <span id="subtotal"><?php echo number_format($total_price, 0, ',', '.'); ?>₫</span>
                        </div>
                        <div class="summary-row">
                            <span>Phí vận chuyển</span>
                            <span>Tính khi thanh toán</span>
                        </div>
                        <div class="summary-total">
                            <span>Tổng cộng</span>
                            <span id="final-total"><?php echo number_format($total_price, 0, ',', '.'); ?>₫</span>
                        </div>

                        <a href="checkout.php" class="btn-checkout">TIẾN HÀNH THANH TOÁN</a>
                        <a href="index.php" class="btn-continue"><i class="fas fa-arrow-left"></i> Tiếp tục mua hàng</a>
                    </div>
                </div>
            </div>

        <?php endif; ?>
    </main>

    <?php include 'footer.php'; ?>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // Hàm cập nhật số lượng
        function updateQty(id, change) {
            let qtyInput = $('#qty-' + id);
            let currentQty = parseInt(qtyInput.val());
            let newQty = currentQty + change;

            if (newQty < 1) {
                removeItem(id);
                return;
            }

            qtyInput.val(newQty);

            $.ajax({
                url: 'cart.php',
                type: 'POST',
                data: { action: 'update_cart_ajax', id: id, qty: newQty },
                dataType: 'json',
                success: function(response) {
                    if (response.status === 'updated') {
                        $('#total-' + id).text(response.item_total + '₫');
                        updateCartSummary(response);
                    }
                }
            });
        }

        // Hàm xóa sản phẩm
        function removeItem(id) {
            Swal.fire({
                title: 'Xóa sản phẩm?',
                text: "Bạn có chắc muốn bỏ sản phẩm này khỏi giỏ?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ff2e63',
                cancelButtonColor: '#333',
                confirmButtonText: 'Đồng ý xóa',
                cancelButtonText: 'Hủy'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: 'cart.php',
                        type: 'POST',
                        data: { action: 'update_cart_ajax', id: id, qty: 0 },
                        dataType: 'json',
                        success: function(response) {
                            if (response.status === 'removed') {
                                $('#item-' + id).fadeOut(300, function() { 
                                    $(this).remove(); 
                                    if(response.cart_count == 0) {
                                        location.reload(); 
                                    }
                                });
                                updateCartSummary(response);
                                Swal.fire('Đã xóa!', 'Sản phẩm đã xóa khỏi giỏ.', 'success');
                            }
                        }
                    });
                }
            });
        }

        // Hàm cập nhật các số liệu tổng
        function updateCartSummary(data) {
            $('#subtotal').text(data.cart_total + '₫');
            $('#final-total').text(data.cart_total + '₫');
            // Cập nhật số lượng trên icon giỏ hàng ở Header (nếu header.php có id này)
            if($('#header-cart-count').length > 0) {
                $('#header-cart-count').text(data.cart_count);
            }
        }
    </script>
</body>
</html>