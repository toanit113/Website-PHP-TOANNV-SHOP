<?php
// ===============================================
// CHAT DETAIL - admin/chat_detail.php
// ===============================================

// BẬT DEBUG - Xóa 3 dòng này sau khi hoàn tất
ini_set('display_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include '../db_connect.php'; 

// === KIỂM TRA LỖI KẾT NỐI DB ===
if (!isset($conn) || $conn->connect_error) {
    die("<div style='color: red; padding: 20px; background: #222; font-family: Arial; border-radius: 5px;'>
            ❌ LỖI FATAL: Không thể kết nối CSDL.
         </div>");
}

if (!isset($_GET['email']) || empty($_GET['email'])) {
    header('Location: chat.php'); // Chuyển hướng nếu thiếu email
    exit;
}

$customer_email = $_GET['email'];

// Lấy thông tin người dùng gần nhất để hiển thị
$sql_info = "SELECT name, phone FROM contact_messages WHERE email = ? ORDER BY submission_date ASC LIMIT 1";
$stmt_info = $conn->prepare($sql_info);
$stmt_info->bind_param("s", $customer_email);
$stmt_info->execute();
$result_info = $stmt_info->get_result();
$customer_info = $result_info->fetch_assoc();
$stmt_info->close();

$customer_name = $customer_info['name'] ?? 'Khách hàng';
$customer_phone = $customer_info['phone'] ?? 'N/A';

// Nâng cấp: Xử lý đóng/mở hội thoại
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && in_array($_POST['action'], ['open', 'close'])) {
    $new_status = ($_POST['action'] === 'close') ? 'Closed' : 'Open';
    $sql_status = "UPDATE contact_messages SET status = ? WHERE email = ?";
    
    if ($stmt_status = $conn->prepare($sql_status)) {
        $stmt_status->bind_param("ss", $new_status, $customer_email);
        $stmt_status->execute();
        $stmt_status->close();
        // Chuyển hướng để xóa POST data và hiển thị trạng thái mới
        header('Location: chat_detail.php?email=' . urlencode($customer_email));
        exit;
    }
}

$conn->close();

$page_title = 'Chat với ' . htmlspecialchars($customer_name);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - <?php echo $page_title; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root { --primary-color: #FF2E63; --bg-dark: #121212; --text-light: #f1f1f1; --bg-card: #1e1e1e; }
        body { font-family: Arial, sans-serif; background-color: var(--bg-dark); color: var(--text-light); padding: 20px; }
        .container { max-width: 1000px; margin: 0 auto; display: flex; gap: 20px; }
        .chat-panel { flex: 3; background-color: var(--bg-card); border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.5); display: flex; flex-direction: column; height: 80vh; }
        .info-panel { flex: 1; background-color: var(--bg-card); border-radius: 8px; padding: 20px; }
        .chat-header { background-color: #2a2a2a; color: var(--text-light); padding: 15px; border-radius: 8px 8px 0 0; display: flex; justify-content: space-between; align-items: center; }
        .message-list { flex-grow: 1; padding: 15px; overflow-y: auto; display: flex; flex-direction: column; }
        .message-item { margin-bottom: 10px; max-width: 70%; padding: 10px 15px; border-radius: 20px; font-size: 0.9em; word-wrap: break-word; }
        .message-customer { align-self: flex-start; background-color: #333; color: var(--text-light); }
        .message-admin { align-self: flex-end; background-color: var(--primary-color); color: white; }
        .message-meta { font-size: 0.75em; color: #999; margin-top: 3px; }
        .chat-form { border-top: 1px solid #333; padding: 10px; display: flex; }
        .chat-form input[type="text"] { flex-grow: 1; padding: 10px; border: 1px solid #444; border-radius: 20px; margin-right: 10px; background-color: #333; color: var(--text-light); }
        .chat-form button { background-color: #08d9d6; color: var(--bg-dark); border: none; padding: 10px 15px; border-radius: 20px; cursor: pointer; transition: background-color 0.2s; }
        .chat-form button:hover { background-color: var(--primary-color); color: white; }
        .back-link { display: block; margin-bottom: 20px; color: #08d9d6; text-decoration: none; }
        .back-link:hover { color: var(--primary-color); }
        .btn-status { background: #555; color: white; border: none; padding: 8px 12px; border-radius: 4px; cursor: pointer; }
        .btn-status.close { background: #f00; }
        .btn-status.open { background: #008000; }
        .info-panel h3 { color: var(--primary-color); border-bottom: 1px solid #333; padding-bottom: 10px; margin-bottom: 15px; }
        .info-panel p { margin: 5px 0; }
    </style>
</head>
<body>
    <div class="container">
        <div class="chat-panel">
            <a href="chat.php" class="back-link" style="margin: 15px 0 0 15px;"><i class="fas fa-arrow-left"></i> Quay lại Danh sách Hội thoại</a>
            
            <div class="chat-header">
                <h3>Chat với: <?php echo htmlspecialchars($customer_name); ?></h3>
                <form method="POST">
                    <span style="font-size: 0.9em; margin-right: 10px; color: #aaa;">Trạng thái: 
                        <?php 
                            // Lấy trạng thái mới nhất để hiển thị
                            $conn_temp = new mysqli($servername, $username, $password, $dbname);
                            if ($conn_temp && !$conn_temp->connect_error) {
                                $sql_current_status = "SELECT status FROM contact_messages WHERE email = ? ORDER BY submission_date DESC LIMIT 1";
                                $stmt_cs = $conn_temp->prepare($sql_current_status);
                                $stmt_cs->bind_param("s", $customer_email);
                                $stmt_cs->execute();
                                $res_cs = $stmt_cs->get_result();
                                $current_status = $res_cs->fetch_assoc()['status'] ?? 'New';
                                $stmt_cs->close();
                                $conn_temp->close();
                            } else {
                                $current_status = 'N/A';
                            }
                            
                            $status_color = ($current_status === 'Closed') ? '#f00' : ($current_status === 'New' ? '#FF2E63' : '#08d9d6');
                            echo "<span style='color: {$status_color}; font-weight: bold;'>{$current_status}</span>";
                        ?>
                    </span>

                    <input type="hidden" name="email" value="<?php echo htmlspecialchars($customer_email); ?>">
                    <?php if ($current_status !== 'Closed'): ?>
                        <button type="submit" name="action" value="close" class="btn-status close">
                            <i class="fas fa-times-circle"></i> Đóng Hội thoại
                        </button>
                    <?php else: ?>
                         <button type="submit" name="action" value="open" class="btn-status open">
                            <i class="fas fa-check-circle"></i> Mở lại Hội thoại
                        </button>
                    <?php endif; ?>
                </form>
            </div>

            <div class="message-list" id="messageList">
                </div>
            
            <form class="chat-form" id="chatForm">
                <input type="hidden" name="email" value="<?php echo htmlspecialchars($customer_email); ?>">
                <input type="text" name="message" id="chatMessage" placeholder="Nhập tin nhắn trả lời..." required>
                <button type="submit"><i class="fas fa-paper-plane"></i> Gửi</button>
            </form>
        </div>
        
        <div class="info-panel">
            <h3><i class="fas fa-info-circle"></i> Thông tin Khách hàng</h3>
            <p><strong>Tên:</strong> <?php echo htmlspecialchars($customer_name); ?></p>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($customer_email); ?></p>
            <p><strong>SĐT:</strong> <?php echo htmlspecialchars($customer_phone); ?></p>
            <hr style="border-color: #333; margin: 15px 0;">
            <p style="color: #08d9d6;"><i class="fas fa-magic"></i> Hệ thống đang tự động tải tin nhắn mới.</p>
        </div>
    </div>

    <script>
        const API_URL = 'chat_api.php';
        const customerEmail = '<?php echo $customer_email; ?>';
        const messageList = document.getElementById('messageList');
        const chatForm = document.getElementById('chatForm');
        let lastMessageCount = 0; // Biến để kiểm tra số lượng tin nhắn

        // Hàm định dạng ngày/giờ
        function formatDateTime(dateString) {
            const date = new Date(dateString);
            const time = date.toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' });
            const day = date.toLocaleDateString('vi-VN', { day: '2-digit', month: '2-digit' });
            return `${time} ${day}`;
        }

        // 1. Tải và hiển thị tin nhắn
        function fetchMessages(shouldScroll = true) {
            fetch(`${API_URL}?email=${encodeURIComponent(customerEmail)}`, { method: 'GET' })
                .then(response => {
                    if (!response.ok) throw new Error('Network response was not ok');
                    return response.json();
                })
                .then(data => {
                    if (data.status === 'success' && data.messages) {
                        if (data.messages.length === lastMessageCount) {
                            return; // Không có tin nhắn mới, không cần render lại
                        }
                        
                        messageList.innerHTML = ''; // Xóa và render lại toàn bộ

                        data.messages.forEach(msg => {
                            const messageElement = document.createElement('div');
                            const senderClass = (msg.sender_type === 'admin') ? 'message-admin' : 'message-customer';
                            
                            messageElement.className = 'message-item ' + senderClass;
                            
                            // Hiển thị nội dung và thông tin
                            messageElement.innerHTML = `
                                ${msg.message.replace(/\n/g, '<br>')} 
                                <span class="message-meta">${msg.name} - ${formatDateTime(msg.submission_date)}</span>
                            `;
                            messageList.appendChild(messageElement);
                        });
                        
                        // Chỉ cuộn xuống cuối khi có tin nhắn mới hoặc lần tải đầu tiên
                        if (shouldScroll) {
                            messageList.scrollTop = messageList.scrollHeight;
                        }
                        lastMessageCount = data.messages.length;

                    } else {
                        console.error('Lỗi khi tải tin nhắn:', data.message);
                    }
                })
                .catch(error => console.error('Lỗi kết nối API hoặc parse JSON:', error));
        }

        // 2. Gửi tin nhắn
        chatForm.addEventListener('submit', function(e) {
            e.preventDefault(); 
            const messageInput = document.getElementById('chatMessage');
            const message = messageInput.value.trim();
            
            if (message === '') return;

            const formData = new FormData(this); // Lấy email từ input hidden
            
            // Vô hiệu hóa nút gửi trong khi gửi
            const sendButton = this.querySelector('button');
            sendButton.disabled = true;

            fetch(API_URL, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                sendButton.disabled = false; // Kích hoạt lại nút gửi
                if (data.status === 'success') {
                    messageInput.value = ''; // Xóa input
                    fetchMessages(true); // Tải lại tin nhắn và cuộn xuống
                } else {
                    alert('Gửi tin nhắn thất bại: ' + data.message);
                    console.error('Lỗi gửi tin:', data.message);
                }
            })
            .catch(error => {
                sendButton.disabled = false;
                alert('Lỗi kết nối server.');
                console.error(error);
            });
        });

        // THIẾT LẬP POLLING (Tải tin nhắn tự động mỗi 3 giây)
        fetchMessages(true); 
        setInterval(fetchMessages, 3000); 

    </script>
</body>
</html>