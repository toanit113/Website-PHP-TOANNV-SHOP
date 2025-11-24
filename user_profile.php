<?php
// user_profile.php - PHIÊN BẢN ĐÃ SỬA LỖI CỘT DB VÀ LỖI CÚ PHÁP TRUY VẤN

// BẢO VỆ SESSION VÀ KẾT NỐI DB
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db_connect.php'; 

// --- KIỂM TRA ĐĂNG NHẬP ---
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    if (isset($conn)) $conn->close();
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_data = null;
$error_message = '';
$current_tab = isset($_GET['tab']) ? $_GET['tab'] : 'profile';
$is_adding_address = isset($_GET['action']) && $_GET['action'] == 'add_address';
$is_editing_address = isset($_GET['action']) && $_GET['action'] == 'edit_address' && isset($_GET['address_id']);
$address_id_to_edit = $is_editing_address ? (int)$_GET['address_id'] : 0;
$address_to_edit = null;

// ==============================================================================
// 1. LẤY DỮ LIỆU PROFILE (ĐÃ SỬA LỖI WHERE Users = ?)
// ==============================================================================
// LỖI NẰM Ở ĐÂY: Sửa "WHERE Users = ?" thành "WHERE User_Id = ?"
$stmt = $conn->prepare("SELECT User_Id, Username, Email, Name, Phone, Gender, Birthdate FROM Users WHERE User_Id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user_data = $result->fetch_assoc();
    // Phân tích ngày sinh để điền vào select box
    $birthdate = $user_data['Birthdate'] ? explode('-', $user_data['Birthdate']) : ['', '', ''];
    $birth_year = $birthdate[0] ?? '';
    $birth_month = $birthdate[1] ?? '';
    $birth_day = $birthdate[2] ?? '';
} else {
    $error_message = 'Không tìm thấy thông tin người dùng.';
}
$stmt->close();

// ==============================================================================
// 2. LẤY DỮ LIỆU ĐỊA CHỈ, LOYALTY (Giữ nguyên logic của bạn)
// ==============================================================================
$addresses = [];
if ($current_tab == 'addresses' && !$is_adding_address && !$is_editing_address) {
    $stmt_addr = $conn->prepare("SELECT * FROM User_Addresses WHERE User_Id = ? ORDER BY Is_Default DESC, Address_Id DESC");
    $stmt_addr->bind_param("i", $user_id);
    $stmt_addr->execute();
    $addresses = $stmt_addr->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt_addr->close();
}
if ($is_editing_address) {
    $stmt_edit = $conn->prepare("SELECT * FROM User_Addresses WHERE User_Id = ? AND Address_Id = ?");
    $stmt_edit->bind_param("ii", $user_id, $address_id_to_edit);
    $stmt_edit->execute();
    $result_edit = $stmt_edit->get_result();
    if ($result_edit->num_rows > 0) {
        $address_to_edit = $result_edit->fetch_assoc();
    } else {
        $error_message = 'Không tìm thấy địa chỉ này.';
        $is_editing_address = false;
    }
    $stmt_edit->close();
}

// Khởi tạo Loyalty data
$loyalty_data = [
    'level_name' => 'Thành viên Đồng', 
    'total_spent' => 0,
    'next_level_name' => 'Thành viên Bạc',
    'next_level_threshold' => 10000000 
];
if ($current_tab == 'loyalty') {
    // Lưu ý: Đảm bảo bảng Order_Statuses có Status_Name='Đã giao' và Status_Id phù hợp
    $stmt_loyalty = $conn->prepare("SELECT SUM(Total_Amount) as TotalSpent FROM Orders WHERE User_Id = ? AND Status_Id = (SELECT Status_Id FROM Order_Statuses WHERE Status_Name = 'Đã giao')");
    $stmt_loyalty->bind_param("i", $user_id);
    $stmt_loyalty->execute();
    $result_loyalty = $stmt_loyalty->get_result();
    
    if ($result_loyalty->num_rows > 0) {
        $row = $result_loyalty->fetch_assoc();
        $loyalty_data['total_spent'] = $row['TotalSpent'] ?? 0;
    }
    $stmt_loyalty->close();
    
    // Logic cấp độ đơn giản
    if ($loyalty_data['total_spent'] >= 50000000) {
        $loyalty_data['level_name'] = 'Thành viên Kim Cương';
        $loyalty_data['next_level_name'] = 'Đã đạt cấp độ cao nhất';
        $loyalty_data['next_level_threshold'] = $loyalty_data['total_spent'];
    } elseif ($loyalty_data['total_spent'] >= 20000000) {
        $loyalty_data['level_name'] = 'Thành viên Vàng';
        $loyalty_data['next_level_name'] = 'Thành viên Kim Cương';
        $loyalty_data['next_level_threshold'] = 50000000;
    } elseif ($loyalty_data['total_spent'] >= 10000000) {
        $loyalty_data['level_name'] = 'Thành viên Bạc';
        $loyalty_data['next_level_name'] = 'Thành viên Vàng';
        $loyalty_data['next_level_threshold'] = 20000000;
    }
}
// ==============================================================================

// Lấy lịch sử đơn hàng (Giữ nguyên truy vấn đã sửa lỗi cột Order_Status_Id)
$orders = [];
$stmt_orders = $conn->prepare("SELECT Order_Id, Order_Date, Total_Amount, Status_Name 
                              FROM Orders O 
                              JOIN Order_Statuses OS 
                              ON O.Status_Id = OS.Status_Id  /* <<< Đã sửa O.Order_Status_Id thành O.Status_Id */
                              WHERE O.User_Id = ? ORDER BY O.Order_Date DESC");
$stmt_orders->bind_param("i", $user_id);
$stmt_orders->execute();
$orders = $stmt_orders->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_orders->close();

// Đóng kết nối DB (Chỉ sau khi TẤT CẢ dữ liệu đã được lấy)
$conn->close();

// --- KHAI BÁO BIẾN CHO HEADER ---
$page_title = 'Hồ Sơ Cá Nhân - ' . htmlspecialchars($_SESSION['username'] ?? 'User'); 
$current_page = 'profile'; 

// --- INCLUDE HEADER ---
include 'header.php'; 

?>

<style>
/* ... (GIỮ NGUYÊN CSS CỦA BẠN ĐỂ ĐẢM BẢO GIAO DIỆN KHÔNG ĐỔI) ... */
/* Định nghĩa biến nếu chưa có trong header.php */
:root {
    --color-dark-bg: #000;
    --color-medium-bg: #1e1e1e;
    --color-border: #333;
    --color-primary: #ff4d4d; /* Đỏ gaming */
    --color-secondary: #007bff; /* Xanh dương */
    --color-text-light: #fff;
    --color-text-dim: #ccc;
    --color-success: #28a745;
    --color-warning: #ffc107;
    --color-danger: #dc3545;
}

/* --- LAYOUT TRANG PROFILE --- */
.profile-section { 
    padding: 40px 0; 
    min-height: 80vh; 
}
.profile-header { 
    color: var(--color-primary); 
    border-bottom: 2px solid var(--color-border); 
    padding-bottom: 15px; 
    margin-bottom: 30px; 
    text-align: center; 
    font-size: 2em; 
}
.profile-layout { 
    display: flex; 
    gap: 30px; 
}
.main-content h3 {
    color: var(--color-primary); 
    margin-bottom: 25px;
    padding-bottom: 10px;
    border-bottom: 1px dashed var(--color-border);
}

/* --- SIDEBAR MENU --- */
.sidebar { 
    flex: 0 0 250px; 
    background-color: var(--color-medium-bg); 
    padding: 20px 10px;
    border-radius: 8px; 
    height: fit-content; 
    border: 1px solid var(--color-border); 
}
.sidebar a { 
    display: flex; 
    align-items: center; 
    gap: 10px; 
    padding: 12px 15px; 
    margin-bottom: 10px; 
    text-decoration: none; 
    color: var(--color-text-dim); 
    border-radius: 4px; 
    transition: background-color 0.3s, color 0.3s; 
}
.sidebar a:hover { 
    background-color: #2a2a2a; 
    color: var(--color-text-light); 
}
.sidebar a.active { 
    background-color: var(--color-primary); 
    color: var(--color-dark-bg); 
    font-weight: bold; 
}
.sidebar a.logout-link { 
    background-color: var(--color-danger) !important; 
    color: white !important; 
    margin-top: 20px; 
    justify-content: center;
}

/* --- NỘI DUNG CHÍNH (MAIN CONTENT) --- */
.main-content { 
    flex-grow: 1; 
    background-color: var(--color-medium-bg); 
    padding: 30px; 
    border-radius: 8px; 
    border: 1px solid var(--color-border); 
}

/* Thông tin cơ bản (profile) */
.profile-info p { 
    color: var(--color-text-dim); 
    font-size: 1.1em; 
    margin-bottom: 15px; 
    padding-bottom: 10px; 
    display: flex;
    justify-content: space-between;
}
.profile-info p strong { 
    color: var(--color-text-light); 
    font-weight: 600;
}

/* Form cập nhật */
.profile-info label {
    display: block;
    margin-bottom: 5px;
    color: var(--color-text-dim);
}
.profile-info input[type="text"],
.profile-info input[type="tel"],
.profile-info input[type="email"] {
    width: 100%; 
    padding: 10px; 
    margin-bottom: 15px; 
    border-radius: 4px; 
    border: 1px solid var(--color-border); 
    background-color: #2a2a2a; 
    color: var(--color-text-light);
    box-sizing: border-box;
}

/* Thêm style cho select ngày sinh */
.birthdate-group select {
    width: 32%; /* Điều chỉnh để vừa 3 cột */
    padding: 10px;
    margin-right: 2%; 
    border-radius: 4px;
    border: 1px solid var(--color-border);
    background-color: #2a2a2a;
    color: var(--color-text-light);
    box-sizing: border-box;
}
.birthdate-group select:last-child {
    margin-right: 0;
}


/* --- BẢNG ĐƠN HÀNG --- */
.orders-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
}
.orders-table th, .orders-table td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid var(--color-border);
}
.orders-table th {
    background-color: #2a2a2a;
    color: var(--color-primary);
}
.orders-table tr:hover {
    background-color: #1a1a1a;
}
.orders-table a {
    color: var(--color-secondary);
}

/* Trạng thái đơn hàng */
.status-badge {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 12px;
    font-size: 0.85em;
    font-weight: bold;
}
.status-dang-xu-ly {
    background-color: var(--color-warning);
    color: #333;
}
.status-da-giao {
    background-color: var(--color-success);
    color: white;
}
.status-da-huy {
    background-color: var(--color-danger);
    color: white;
}
.status-dang-giao {
    background-color: var(--color-secondary);
    color: white;
}

/* Cảnh báo/Thông tin */
.alert-info {
    background-color: rgba(0, 123, 255, 0.1); 
    color: var(--color-secondary);
    border: 1px solid var(--color-secondary);
    padding: 15px;
    border-radius: 4px;
    margin-top: 15px;
}

.error-message {
    color: var(--color-danger);
    font-weight: bold;
}

/* Nút chính */
.btn-primary {
    background-color: var(--color-danger); /* Đổi màu nút cập nhật thành đỏ */
    color: white; 
    padding: 12px 20px; 
    border: none; 
    border-radius: 4px; 
    cursor: pointer; 
    font-size: 1.1em; 
    width: 100%;
}
.address-item {
    background-color: #2a2a2a;
    padding: 20px;
    border-radius: 6px;
    margin-bottom: 15px;
    border: 1px solid var(--color-border);
    position: relative;
}
.address-item h4 {
    color: var(--color-text-light);
    margin-top: 0;
    margin-bottom: 10px;
    font-size: 1.2em;
}
.address-tag {
    display: inline-block;
    background-color: var(--color-primary);
    color: white;
    padding: 3px 8px;
    border-radius: 3px;
    font-size: 0.8em;
    font-weight: bold;
    margin-right: 10px;
}
.address-actions {
    position: absolute;
    top: 15px;
    right: 15px;
}
.address-actions a {
    color: var(--color-secondary);
    margin-left: 10px;
    font-size: 0.9em;
}

.loyalty-card {
    background: linear-gradient(135deg, #1e1e1e 0%, #333 100%);
    padding: 30px;
    border-radius: 10px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.5);
    color: var(--color-text-light);
}
.loyalty-level {
    font-size: 2.5em;
    font-weight: bold;
    color: var(--color-warning); /* Vàng */
    margin-bottom: 10px;
}
.loyalty-progress {
    margin-top: 20px;
}
.progress-bar-container {
    width: 100%;
    background-color: #444;
    border-radius: 5px;
    height: 15px;
    overflow: hidden;
    margin-top: 5px;
}
.progress-bar {
    height: 100%;
    background-color: var(--color-primary);
    transition: width 0.5s ease;
}

/* Form địa chỉ */
.address-form input[type="text"] {
    width: 100%; 
    padding: 10px; 
    margin-bottom: 15px; 
    border-radius: 4px; 
    border: 1px solid var(--color-border); 
    background-color: #2a2a2a; 
    color: var(--color-text-light);
    box-sizing: border-box;
}

/* Responsive (giữ nguyên) */
@media (max-width: 768px) {
    .profile-layout {
        flex-direction: column;
    }
    .sidebar {
        flex: auto; 
        order: -1; 
    }
    .orders-table thead {
        display: none;
    }
    .orders-table td {
        display: block;
        padding-left: 50%;
        text-align: right;
    }
    .orders-table td:before {
        position: absolute;
        left: 6px;
        width: 45%;
        text-align: left;
        font-weight: bold;
        color: var(--color-text-dim);
    }
}
</style>

<main class="container profile-section">
    <h2 class="profile-header">
        <i class="fas fa-user-circle"></i> QUẢN LÝ TÀI KHOẢN
    </h2>
    
    <?php if (!empty($error_message)): ?>
        <div class="error-message" style="text-align: center; margin-bottom: 20px;"><?php echo $error_message; ?></div>
    <?php endif; ?>

    <div class="profile-layout">
        
        <div class="sidebar">
            <a href="user_profile.php?tab=profile" class="<?php echo $current_tab == 'profile' ? 'active' : ''; ?>"><i class="fas fa-id-card"></i> Thông tin Cá nhân</a>
            <a href="user_profile.php?tab=orders" class="<?php echo $current_tab == 'orders' ? 'active' : ''; ?>"><i class="fas fa-history"></i> Lịch sử Đơn hàng</a>
            <a href="user_profile.php?tab=addresses" class="<?php echo $current_tab == 'addresses' ? 'active' : ''; ?>"><i class="fas fa-map-marker-alt"></i> Sổ địa chỉ nhận hàng</a>
            <a href="user_profile.php?tab=loyalty" class="<?php echo $current_tab == 'loyalty' ? 'active' : ''; ?>"><i class="fas fa-gift"></i> Khách hàng thân thiết</a>
            <a href="user_profile.php?tab=warranty" class="<?php echo $current_tab == 'warranty' ? 'active' : ''; ?>"><i class="fas fa-shield-alt"></i> Thông tin Bảo hành</a>
            <a href="logout.php" class="logout-link"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a>
        </div>
        
        <div class="main-content">
            
            <?php 
            // -------------------------------------------------------------------
            // TAB 1: THÔNG TIN CÁ NHÂN (PROFILE)
            // -------------------------------------------------------------------
            if ($current_tab == 'profile' && $user_data): ?>
                
                <h3><i class="fas fa-id-badge"></i> Thông tin Tài khoản cơ bản</h3>
                <div class="profile-info">
                    <form action="update_profile.php" method="POST">
                        <p>ID Người dùng: <strong><?php echo htmlspecialchars($user_data['User_Id']); ?></strong></p>
                        <p>Tên đăng nhập: <strong><?php echo htmlspecialchars($user_data['Username']); ?></strong></p>
                        
                        <div style="margin-top: 20px;">
                            <label for="name">Họ và tên</label>
                            <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($user_data['Name'] ?? ''); ?>" placeholder="Nhập họ và tên">
                            
                            <label for="phone">Số điện thoại</label>
                            <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($user_data['Phone'] ?? ''); ?>" placeholder="Nhập số điện thoại">

                            <div style="margin-bottom: 15px;">
                                <label>Giới tính</label><br>
                                <input type="radio" id="male" name="gender" value="Nam" <?php echo (isset($user_data['Gender']) && $user_data['Gender'] == 'Nam') ? 'checked' : ''; ?>> <label for="male" style="margin-right: 15px;">Nam</label>
                                <input type="radio" id="female" name="gender" value="Nữ" <?php echo (isset($user_data['Gender']) && $user_data['Gender'] == 'Nữ') ? 'checked' : ''; ?>> <label for="female">Nữ</label>
                            </div>

                            <label for="birthdate">Ngày sinh</label>
                            <div class="birthdate-group" style="margin-bottom: 15px; display: flex; justify-content: space-between;">
                                <select name="birth_day">
                                    <option value="">Ngày</option>
                                    <?php for($i = 1; $i <= 31; $i++): ?>
                                        <option value="<?php echo str_pad($i, 2, '0', STR_PAD_LEFT); ?>" <?php echo (isset($birth_day) && $birth_day == str_pad($i, 2, '0', STR_PAD_LEFT)) ? 'selected' : ''; ?>>
                                            <?php echo $i; ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                                <select name="birth_month">
                                    <option value="">Tháng</option>
                                    <?php for($i = 1; $i <= 12; $i++): ?>
                                        <option value="<?php echo str_pad($i, 2, '0', STR_PAD_LEFT); ?>" <?php echo (isset($birth_month) && $birth_month == str_pad($i, 2, '0', STR_PAD_LEFT)) ? 'selected' : ''; ?>>
                                            <?php echo $i; ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                                <select name="birth_year">
                                    <option value="">Năm</option>
                                    <?php for($i = date('Y'); $i >= 1950; $i--): ?>
                                        <option value="<?php echo $i; ?>" <?php echo (isset($birth_year) && $birth_year == $i) ? 'selected' : ''; ?>>
                                            <?php echo $i; ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>

                            <label for="email_update">Email</label>
                            <input type="email" id="email_update" name="email_update" placeholder="Nhập địa chỉ email" value="<?php echo htmlspecialchars($user_data['Email'] ?? ''); ?>">

                            <button type="submit" class="btn-primary">
                                Cập nhật thông tin
                            </button>
                        </div>
                    </form>
                    <p style="margin-top: 15px;"><a href="forgot_password.php" style="color: var(--color-secondary); font-weight: bold;"><i class="fas fa-key"></i> Đổi mật khẩu</a></p>
                </div>
                
            <?php 
            // -------------------------------------------------------------------
            // TAB 2: LỊCH SỬ ĐƠN HÀNG (ORDERS)
            // -------------------------------------------------------------------
            elseif ($current_tab == 'orders'): ?>

                <h3><i class="fas fa-box-open"></i> Lịch sử Đặt hàng</h3>
                <?php if (empty($orders)): ?>
                    <p style="color: #ccc; padding: 20px; border: 1px dashed #333; text-align: center;">Bạn chưa có đơn hàng nào. Hãy khám phá sản phẩm của chúng tôi!</p>
                <?php else: ?>
                    <table class="orders-table">
                        <thead>
                            <tr>
                                <th>Mã Đơn hàng</th>
                                <th>Ngày đặt</th>
                                <th>Tổng tiền</th>
                                <th>Trạng thái</th>
                                <th>Chi tiết</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                            <tr>
                                <td>#<?php echo htmlspecialchars($order['Order_Id']); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($order['Order_Date'])); ?></td>
                                <td><?php echo number_format($order['Total_Amount'], 0, ',', '.') . ' VNĐ'; ?></td>
                                <td>
                                    <?php 
                                        $status_class = strtolower(str_replace(' ', '-', $order['Status_Name']));
                                        echo '<span class="status-badge status-' . $status_class . '">' . htmlspecialchars($order['Status_Name']) . '</span>'; 
                                    ?>
                                </td>
                                <td><a href="order_detail.php?id=<?php echo $order['Order_Id']; ?>">Xem</a></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
                
            <?php 
            // -------------------------------------------------------------------
            // TAB 3: SỔ ĐỊA CHỈ NHẬN HÀNG (ADDRESSES)
            // -------------------------------------------------------------------
            elseif ($current_tab == 'addresses'): ?>
                    
                <?php if ($is_adding_address || $is_editing_address): ?>
                    
                    <h3><i class="fas fa-<?php echo $is_editing_address ? 'edit' : 'plus-circle'; ?>"></i> <?php echo $is_editing_address ? 'Chỉnh sửa địa chỉ' : 'Thêm địa chỉ mới'; ?></h3>
                    <form action="address_process.php" method="POST" class="address-form">
                        <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($user_id); ?>">
                        <input type="hidden" name="action" value="<?php echo $is_editing_address ? 'update' : 'add'; ?>">
                        <?php if ($is_editing_address): ?>
                            <input type="hidden" name="address_id" value="<?php echo htmlspecialchars($address_id_to_edit); ?>">
                        <?php endif; ?>
                        
                        <label for="recipient_name">Người nhận</label>
                        <input type="text" id="recipient_name" name="recipient_name" placeholder="Họ tên người nhận" required value="<?php echo htmlspecialchars($address_to_edit['Recipient_Name'] ?? $user_data['Name'] ?? ''); ?>">

                        <label for="recipient_phone">Điện thoại</label>
                        <input type="text" id="recipient_phone" name="recipient_phone" placeholder="Số điện thoại" required value="<?php echo htmlspecialchars($address_to_edit['Phone'] ?? $user_data['Phone'] ?? ''); ?>">
                        
                        <label for="address_line">Địa chỉ chi tiết (Số nhà, Tên đường)</label>
                        <input type="text" id="address_line" name="address_line" placeholder="Ví dụ: Số 123, đường ABC" required value="<?php echo htmlspecialchars($address_to_edit['Address_Line'] ?? ''); ?>">

                        <label for="province">Tỉnh/Thành phố</label>
                        <input type="text" id="province" name="province" placeholder="Tỉnh/Thành phố" required value="<?php echo htmlspecialchars($address_to_edit['Province'] ?? ''); ?>">
                        
                        <div style="margin-bottom: 15px;">
                            <input type="checkbox" id="is_default" name="is_default" value="1" <?php echo (isset($address_to_edit['Is_Default']) && $address_to_edit['Is_Default']) ? 'checked' : ''; ?>>
                            <label for="is_default" style="display: inline; margin-left: 5px;">Đặt làm địa chỉ mặc định</label>
                        </div>
                        
                        <button type="submit" class="btn-primary"><?php echo $is_editing_address ? 'Cập nhật' : 'Thêm mới'; ?> địa chỉ</button>
                        <a href="user_profile.php?tab=addresses" class="btn-primary" style="background-color: #555; display: block; text-align: center; margin-top: 10px; text-decoration: none;">Hủy</a>
                    </form>
                    
                <?php else: ?>
                    
                    <h3><i class="fas fa-address-book"></i> Sổ địa chỉ nhận hàng</h3>
                    <a href="user_profile.php?tab=addresses&action=add_address" class="btn-primary" style="width: auto; display: inline-block; margin-bottom: 20px; background-color: var(--color-secondary);">
                        <i class="fas fa-plus"></i> Thêm địa chỉ mới
                    </a>
                    
                    <?php if (empty($addresses)): ?>
                        <div class="alert-info">Bạn chưa có địa chỉ nào được lưu. Vui lòng thêm địa chỉ mới.</div>
                    <?php else: ?>
                        <?php foreach ($addresses as $addr): ?>
                            <div class="address-item">
                                <div class="address-actions">
                                    <a href="user_profile.php?tab=addresses&action=edit_address&address_id=<?php echo htmlspecialchars($addr['Address_Id']); ?>"><i class="fas fa-edit"></i> Sửa</a>
                                    <a href="address_process.php?action=delete&address_id=<?php echo htmlspecialchars($addr['Address_Id']); ?>" onclick="return confirm('Bạn có chắc chắn muốn xóa địa chỉ này?');" style="color: var(--color-danger);"><i class="fas fa-trash-alt"></i> Xóa</a>
                                </div>
                                <h4>
                                    <?php if ($addr['Is_Default']): ?>
                                        <span class="address-tag">Mặc định</span>
                                    <?php endif; ?>
                                    <?php echo htmlspecialchars($addr['Recipient_Name']); ?> - <?php echo htmlspecialchars($addr['Phone']); ?>
                                </h4>
                                <p style="margin-bottom: 5px; color: #aaa;">
                                    Địa chỉ: <?php echo htmlspecialchars($addr['Address_Line']); ?>, <?php echo htmlspecialchars($addr['Province']); ?>
                                </p>
                                <?php if (!$addr['Is_Default']): ?>
                                    <p><a href="address_process.php?action=set_default&address_id=<?php echo htmlspecialchars($addr['Address_Id']); ?>" style="color: var(--color-success); font-weight: bold; font-size: 0.9em;"><i class="fas fa-check-circle"></i> Đặt làm mặc định</a></p>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    
                <?php endif; ?>

            <?php 
            // -------------------------------------------------------------------
            // TAB 4: KHÁCH HÀNG THÂN THIẾT (LOYALTY)
            // -------------------------------------------------------------------
            elseif ($current_tab == 'loyalty'): 
                
                $total_spent = $loyalty_data['total_spent'];
                $threshold = $loyalty_data['next_level_threshold'];
                
                $percentage = ($threshold > 0 && $total_spent < $threshold) ? round(($total_spent / $threshold) * 100) : 100;
                
                ?>
                    
                <h3><i class="fas fa-trophy"></i> Chương trình Khách hàng thân thiết</h3>
                <div class="loyalty-card">
                    <p style="font-size: 1.1em; color: var(--color-text-dim);">Cấp độ hiện tại của bạn:</p>
                    <div class="loyalty-level"><?php echo htmlspecialchars($loyalty_data['level_name']); ?></div>
                    <p>Tổng chi tiêu tích lũy: <strong><?php echo number_format($total_spent, 0, ',', '.') . ' VNĐ'; ?></strong></p>
                    
                    <div class="loyalty-progress">
                        <?php if ($loyalty_data['level_name'] == 'Thành viên Kim Cương'): // Dùng tên cấp độ cao nhất ?>
                            <p>Bạn đã đạt cấp độ cao nhất. Xin chúc mừng!</p>
                        <?php else: ?>
                            <p>Chi tiêu thêm **<?php echo number_format($threshold - $total_spent, 0, ',', '.') . ' VNĐ'; ?>** để đạt cấp độ **<?php echo htmlspecialchars($loyalty_data['next_level_name']); ?>**.</p>
                            <div class="progress-bar-container">
                                <div class="progress-bar" style="width: <?php echo $percentage; ?>%;"></div>
                            </div>
                            <p style="font-size: 0.9em; margin-top: 5px; color: #999;">Đã đạt <?php echo $percentage; ?>% trên <?php echo number_format($threshold, 0, ',', '.') . ' VNĐ'; ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="alert-info" style="margin-top: 20px;">
                    <p>🔥 Lưu ý: Cấp độ Khách hàng thân thiết được tính dựa trên tổng chi tiêu của các đơn hàng có trạng thái "Đã giao".</p>
                </div>

            <?php 
            // -------------------------------------------------------------------
            // TAB 5: THÔNG TIN BẢO HÀNH (WARRANTY)
            // -------------------------------------------------------------------
            elseif ($current_tab == 'warranty'): ?>
                    
                <h3><i class="fas fa-clipboard-list"></i> Tra cứu Bảo hành</h3>
                <p style="color: #ccc;">Vui lòng nhập Mã đơn hàng hoặc Serial sản phẩm để tra cứu thông tin bảo hành:</p>
                <form action="warranty_lookup.php" method="GET" style="display: flex; gap: 10px; margin-top: 15px;">
                    <input type="text" name="query" placeholder="Nhập Mã đơn hàng hoặc Serial" style="flex-grow: 1;">
                    <button type="submit" class="btn-primary" style="width: auto;">Tra cứu</button>
                </form>
                <div class="alert-info" style="margin-top: 30px;">
                    <p>⚠️ Lưu ý: khách hàng tra cứu điền chính xác thông tin mã đơn hàng  </p>
                </div>

            <?php else: ?>
                <p style="color: #ccc;">Vui lòng chọn một mục từ thanh bên.</p>
            <?php endif; ?>
        </div>
    </div>
</main>
    
<?php 
// --- INCLUDE FOOTER ---
include 'footer.php'; 
?>