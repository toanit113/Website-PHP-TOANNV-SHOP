<?php
// ===============================================
// CHAT API HANDLER - admin/chat_api.php
// ===============================================

// BẬT DEBUG
ini_set('display_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include '../db_connect.php'; 

// === KIỂM TRA LỖI KẾT NỐI DB ===
if (!isset($conn) || $conn->connect_error) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Lỗi kết nối CSDL."]);
    exit;
}

header('Content-Type: application/json');

// Giả định Admin Name được lưu trong Session sau khi đăng nhập
$admin_name = "Admin " . ($_SESSION['admin_user'] ?? 'Website'); 
$admin_email = "admin@yourdomain.com"; // Email Admin cố định hoặc từ Session

// ===============================================
// HÀNH ĐỘNG 1: LẤY TIN NHẮN THEO EMAIL (API GET)
// ===============================================
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['email'])) {
    
    $customer_email = $_GET['email'];

    // 1. Cập nhật trạng thái thành 'Open' cho tất cả tin nhắn khách hàng trong hội thoại này
    $sql_update_status = "UPDATE contact_messages SET status = 'Open' WHERE email = ? AND sender_type = 'customer' AND status = 'New'";
    if ($stmt_update = $conn->prepare($sql_update_status)) {
        $stmt_update->bind_param("s", $customer_email);
        $stmt_update->execute();
        $stmt_update->close();
    }
    
    // 2. Lấy toàn bộ lịch sử chat
    $sql_select = "SELECT * FROM contact_messages WHERE email = ? ORDER BY submission_date ASC";
    
    if ($stmt_select = $conn->prepare($sql_select)) {
        $stmt_select->bind_param("s", $customer_email);
        $stmt_select->execute();
        $result = $stmt_select->get_result();
        $messages = $result->fetch_all(MYSQLI_ASSOC);
        $stmt_select->close();
        
        // Trả về dữ liệu thành công
        echo json_encode(["status" => "success", "messages" => $messages]);
        $conn->close();
        exit;
    }
}

// ===============================================
// HÀNH ĐỘNG 2: GỬI TIN NHẮN TỪ ADMIN (API POST)
// ===============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'], $_POST['message'])) {

    $customer_email = $_POST['email'];
    $message = $_POST['message'];

    // Lấy thông tin khách hàng (Tên khách hàng) từ tin nhắn gần nhất
    $sql_get_name = "SELECT name, phone FROM contact_messages WHERE email = ? ORDER BY submission_date DESC LIMIT 1";
    $stmt_name = $conn->prepare($sql_get_name);
    $stmt_name->bind_param("s", $customer_email);
    $stmt_name->execute();
    $result_name = $stmt_name->get_result();
    $customer_info = $result_name->fetch_assoc();
    $stmt_name->close();

    $customer_name = $customer_info['name'] ?? 'Khách hàng';
    $customer_phone = $customer_info['phone'] ?? NULL;

    // Bảo mật: Sử dụng Prepared Statement
    $sql_insert = "INSERT INTO contact_messages (name, email, phone, message, sender_type, status) 
                   VALUES (?, ?, ?, ?, 'admin', 'Open')";
                   
    if ($stmt = $conn->prepare($sql_insert)) {
        // Tham số: name, email, phone, message
        $stmt->bind_param("ssss", $admin_name, $customer_email, $customer_phone, $message); 
        
        if ($stmt->execute()) {
            $stmt->close();
            
            echo json_encode(["status" => "success", "message_id" => $conn->insert_id]);
            $conn->close();
            exit;
        } else {
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "Lỗi SQL khi gửi tin: " . $stmt->error]);
            $stmt->close();
            $conn->close();
            exit;
        }
    }
}

// Nếu yêu cầu không hợp lệ
http_response_code(400);
echo json_encode(["status" => "error", "message" => "Yêu cầu không hợp lệ."]);
$conn->close();
exit;
?>