<?php
// address_process.php - Xử lý thêm, sửa, xóa địa chỉ

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Kiểm tra đăng nhập
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: login.php', true, 302);
    exit();
}

include 'db_connect.php'; 

$user_id = $_SESSION['user_id'];
$action = filter_input(INPUT_POST, 'action') ?? filter_input(INPUT_GET, 'action');
$redirect_url = 'user_profile.php?tab=addresses';

if (!$action) {
    header('Location: ' . $redirect_url);
    exit();
}

try {
    if ($action == 'add' || $action == 'update') {
        // Lấy dữ liệu POST và làm sạch
        $recipient_name = filter_input(INPUT_POST, 'recipient_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $phone = filter_input(INPUT_POST, 'recipient_phone', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $address_line = filter_input(INPUT_POST, 'address_line', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $province = filter_input(INPUT_POST, 'province', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $is_default = isset($_POST['is_default']) ? 1 : 0;

        $address_id = filter_input(INPUT_POST, 'address_id', FILTER_SANITIZE_NUMBER_INT);
        
        // Bắt đầu giao dịch (Transaction) để đảm bảo chỉ có 1 địa chỉ mặc định
        $conn->begin_transaction();

        if ($is_default) {
            // Đặt tất cả địa chỉ khác của người dùng này thành không mặc định
            $stmt_reset = $conn->prepare("UPDATE User_Addresses SET Is_Default = 0 WHERE User_Id = ?");
            $stmt_reset->bind_param("i", $user_id);
            $stmt_reset->execute();
            $stmt_reset->close();
        }

        if ($action == 'add') {
            $stmt = $conn->prepare("INSERT INTO User_Addresses (User_Id, Recipient_Name, Phone, Address_Line, Province, Is_Default) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("issssi", $user_id, $recipient_name, $phone, $address_line, $province, $is_default);
            $stmt->execute();
            $_SESSION['message'] = ['type' => 'success', 'text' => 'Đã thêm địa chỉ mới thành công.'];
            
        } elseif ($action == 'update') {
            $stmt = $conn->prepare("UPDATE User_Addresses SET Recipient_Name = ?, Phone = ?, Address_Line = ?, Province = ?, Is_Default = ? WHERE Address_Id = ? AND User_Id = ?");
            $stmt->bind_param("ssssiii", $recipient_name, $phone, $address_line, $province, $is_default, $address_id, $user_id);
            $stmt->execute();
            $_SESSION['message'] = ['type' => 'success', 'text' => 'Cập nhật địa chỉ thành công.'];
        }

        $stmt->close();
        $conn->commit();

    } elseif ($action == 'delete') {
        $address_id = filter_input(INPUT_GET, 'address_id', FILTER_SANITIZE_NUMBER_INT);
        
        $stmt = $conn->prepare("DELETE FROM User_Addresses WHERE Address_Id = ? AND User_Id = ?");
        $stmt->bind_param("ii", $address_id, $user_id);
        $stmt->execute();
        
        if ($stmt->affected_rows > 0) {
            $_SESSION['message'] = ['type' => 'success', 'text' => 'Đã xóa địa chỉ thành công.'];
        } else {
            $_SESSION['message'] = ['type' => 'error', 'text' => 'Không thể xóa địa chỉ.'];
        }
        $stmt->close();
    }
    
} catch (Exception $e) {
    if (isset($conn)) $conn->rollback();
    $_SESSION['message'] = ['type' => 'error', 'text' => 'Lỗi hệ thống: ' . $e->getMessage()];
}

if (isset($conn)) $conn->close();

header('Location: ' . $redirect_url, true, 303);
exit();
?>