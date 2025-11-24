<?php
// warranty_lookup.php - Tra cứu thông tin bảo hành

// BẢO VỆ SESSION VÀ KẾT NỐI DB
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Đảm bảo tệp kết nối CSDL tồn tại và biến $conn được khởi tạo
include 'db_connect.php'; 

// --- KIỂM TRA ĐĂNG NHẬP VÀ LẤY QUERY ---
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    if (isset($conn)) $conn->close();
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$page_title = 'Tra Cứu Bảo Hành';
$query = isset($_GET['query']) ? trim($_GET['query']) : '';
$warranty_results = [];
$message = '';

// --- LOGIC TRA CỨU BẢO HÀNH ---
if (!empty($query)) {
    // ... (CÂU TRUY VẤN SQL $sql KHÔNG ĐỔI) ...
$sql = "
        SELECT 
            O.Order_Id, 
            O.Order_Date, 
            P.Name AS Product_Name, 
            OI.Quantity,
            P.Warranty_Period_Months, 
            (
                CASE 
                    WHEN P.Warranty_Period_Months IS NULL OR P.Warranty_Period_Months = 0 THEN 'Không xác định'
                    ELSE DATE_ADD(O.Order_Date, INTERVAL P.Warranty_Period_Months MONTH)
                END
            ) AS Expiry_Date
        FROM Orders O
        JOIN Order_Items OI ON O.Order_Id = OI.Order_Id
        JOIN Products P ON OI.Product_Id = P.Product_Id
        WHERE O.User_Id = ? 
        AND (
            O.Order_Id = ? OR P.Name LIKE ?
        )
        ORDER BY O.Order_Date DESC;
    ";
    // Khởi tạo prepared statement
    $stmt = $conn->prepare($sql);

    // KIỂM TRA LỖI NGAY LẬP TỨC SAU KHI PREPARE()
    if ($stmt === false) {
        $error_message = "Lỗi SQL: " . htmlspecialchars($conn->error);
        
        // Đây là bước quan trọng để biết lỗi thực sự là gì
        error_log($error_message);
        
        // Thiết lập message cho người dùng
        $message = "Đã xảy ra lỗi hệ thống trong quá trình tra cứu. Vui lòng kiểm tra CSDL: (Lỗi: " . $conn->error . ")";
        
        // Đóng kết nối và hiển thị kết quả lỗi
        $conn->close();
        include 'header.php'; // Chuyển đến phần hiển thị lỗi
        goto display_results; // Nhảy đến phần hiển thị HTML
    }
    
    // Nếu prepare thành công, tiếp tục bind_param
    // Bind parameters: i (User_Id), i (Order_Id), s (P.Name LIKE)
    // Dòng này chỉ chạy nếu $stmt hợp lệ
    $stmt->bind_param("iis", $user_id, $order_id_param, $like_query);
    
    // ... (PHẦN CODE EXECUTE VÀ LẤY KẾT QUẢ KHÔNG ĐỔI) ...
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $warranty_results = $result->fetch_all(MYSQLI_ASSOC);
    } else {
        $message = "Không tìm thấy sản phẩm nào khớp với Mã đơn hàng hoặc Tên sản phẩm '$query' trong lịch sử mua hàng của bạn.";
    }
    
    $stmt->close();
} else {
    $message = "Vui lòng nhập Mã đơn hàng hoặc Tên sản phẩm để tra cứu.";
}

$conn->close();

// --- INCLUDE HEADER ---
include 'header.php';

// Đây là nhãn để nhảy đến (nếu lỗi xảy ra sau prepare)
display_results: 
?>


<main class="container" style="padding: 40px 0; min-height: 80vh;">
    <h2 style="color: #ff4d4d; border-bottom: 2px solid #333; padding-bottom: 15px; margin-bottom: 30px; text-align: center;">
        <i class="fas fa-shield-alt"></i> KẾT QUẢ TRA CỨU BẢO HÀNH
    </h2>

    <div style="background-color: #1e1e1e; padding: 30px; border-radius: 8px; border: 1px solid #333;">
        <p style="color: #ccc;">Tra cứu lại:</p>
        <form action="warranty_lookup.php" method="GET" style="display: flex; gap: 10px; margin-bottom: 30px;">
            <input type="text" name="query" placeholder="Nhập Mã đơn hàng hoặc Tên sản phẩm" value="<?php echo htmlspecialchars($query); ?>" 
                   style="flex-grow: 1; padding: 10px; border-radius: 4px; border: 1px solid #333; background-color: #2a2a2a; color: white;">
            <button type="submit" class="btn-primary" style="width: auto; background-color: #007bff;">
                <i class="fas fa-search"></i> Tra cứu
            </button>
        </form>

        <?php if (!empty($message)): ?>
            <div style="color: #ccc; padding: 20px; border: 1px dashed #333; text-align: center; background-color: #2a2a2a; border-radius: 4px;">
                <?php echo $message; ?>
            </div>
        <?php elseif (!empty($warranty_results)): ?>
            <h4 style="color: #fff; border-bottom: 1px solid #444; padding-bottom: 10px; margin-bottom: 15px;">
                <i class="fas fa-list-ul"></i> Sản phẩm tìm thấy:
            </h4>
            
            <table style="width: 100%; border-collapse: collapse; color: #ccc;">
                <thead>
                    <tr style="background-color: #2a2a2a;">
                        <th style="padding: 12px; text-align: left; color: #ff4d4d;">Mã ĐH</th>
                        <th style="padding: 12px; text-align: left; color: #ff4d4d;">Sản phẩm</th>
                        <th style="padding: 12px; text-align: left; color: #ff4d4d;">Ngày mua</th>
                        <th style="padding: 12px; text-align: left; color: #ff4d4d;">Bảo hành (tháng)</th>
                        <th style="padding: 12px; text-align: left; color: #ff4d4d;">Hạn bảo hành</th>
                        <th style="padding: 12px; text-align: left; color: #ff4d4d;">Trạng thái</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($warranty_results as $item): ?>
                        <tr>
                            <td style="padding: 12px; border-bottom: 1px solid #333;">#<?php echo htmlspecialchars($item['Order_Id']); ?></td>
                            <td style="padding: 12px; border-bottom: 1px solid #333;">
                                <strong><?php echo htmlspecialchars($item['Product_Name']); ?></strong> (SL: <?php echo htmlspecialchars($item['Quantity']); ?>)
                            </td>
                            <td style="padding: 12px; border-bottom: 1px solid #333;"><?php echo date('d/m/Y', strtotime($item['Order_Date'])); ?></td>
                            <td style="padding: 12px; border-bottom: 1px solid #333;"><?php echo htmlspecialchars($item['Warranty_Period_Months'] ?? 'N/A'); ?></td>
                            <td style="padding: 12px; border-bottom: 1px solid #333;">
                                <?php 
                                    $expiry_date_str = htmlspecialchars($item['Expiry_Date']);
                                    $warranty_status = 'Còn hạn';
                                    $color = '#28a745'; // Xanh lá
                                    
                                    if ($item['Warranty_Period_Months'] === NULL || $item['Warranty_Period_Months'] == 0 || $expiry_date_str == 'Không xác định') {
                                        $warranty_status = 'Không áp dụng';
                                        $color = '#ffc107'; // Vàng
                                        $expiry_display = 'Không áp dụng';
                                    } elseif (strtotime($expiry_date_str) < time()) {
                                        $warranty_status = 'Đã hết hạn';
                                        $color = '#dc3545'; // Đỏ
                                        $expiry_display = date('d/m/Y', strtotime($expiry_date_str));
                                    } else {
                                        $expiry_display = date('d/m/Y', strtotime($expiry_date_str));
                                    }
                                    
                                    echo $expiry_display;
                                ?>
                            </td>
                            <td style="padding: 12px; border-bottom: 1px solid #333;">
                                <span style="display: inline-block; padding: 5px 10px; border-radius: 12px; font-size: 0.85em; font-weight: bold; color: white; background-color: <?php echo $color; ?>;">
                                    <?php echo $warranty_status; ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <div style="margin-top: 20px; padding: 15px; border: 1px solid #333; background-color: #2a2a2a; border-radius: 4px; color: #999;">
                <p>💡 **Lưu ý:** Ngày hết hạn được tính bằng cách cộng **Thời hạn Bảo hành** (lấy từ CSDL) vào **Ngày Đặt hàng**.</p>
            </div>
            
        <?php endif; ?>
        
    </div>
</main>
    
<?php 
// --- INCLUDE FOOTER ---
include 'footer.php'; 
?>