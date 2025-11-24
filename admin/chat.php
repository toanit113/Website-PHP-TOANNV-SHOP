<?php
// ===============================================
// CHAT LIST - admin/chat.php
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

$page_title = 'Quản lý Chat Trực tuyến';

// Lấy danh sách cuộc hội thoại DUY NHẤT dựa trên email và trạng thái mới nhất
$sql = "
    SELECT 
        t1.*,
        (SELECT COUNT(*) FROM contact_messages t2 WHERE t2.email = t1.email AND t2.sender_type = 'customer' AND t2.status = 'New') AS unread_count
    FROM contact_messages t1
    INNER JOIN (
        SELECT email, MAX(submission_date) AS max_date
        FROM contact_messages
        GROUP BY email
    ) t2 ON t1.email = t2.email AND t1.submission_date = t2.max_date
    ORDER BY unread_count DESC, t1.submission_date DESC
";

$result = $conn->query($sql);
$conversations = [];

if ($result === false) {
    die("<div style='color: red; padding: 20px; background: #222; font-family: Arial; border-radius: 5px;'>
            ❌ LỖI SQL: Kiểm tra lại tên bảng **contact_messages** và các cột. Lỗi: " . $conn->error . "
         </div>");
}

if ($result->num_rows > 0) {
    $conversations = $result->fetch_all(MYSQLI_ASSOC);
}
$conn->close();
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
        .container { max-width: 900px; margin: 0 auto; }
        h2 { color: var(--primary-color); border-bottom: 2px solid var(--primary-color); padding-bottom: 10px; margin-bottom: 30px; }
        .conversation-list { display: flex; flex-direction: column; gap: 15px; }
        .conversation-item {
            background-color: var(--bg-card);
            padding: 15px;
            border-radius: 8px;
            text-decoration: none;
            color: var(--text-light);
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: background-color 0.2s;
            border-left: 5px solid transparent;
        }
        .conversation-item:hover { background-color: #2a2a2a; }
        .unread { border-left-color: var(--primary-color); } /* Nổi bật tin nhắn mới */
        .info h4 { margin: 0 0 5px 0; color: #08d9d6; }
        .info p { margin: 0; font-size: 0.9em; color: #aaa; }
        .meta { text-align: right; }
        .unread-badge {
            background-color: var(--primary-color);
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: bold;
        }
        .status-tag { 
            font-size: 0.8em; 
            padding: 3px 8px; 
            border-radius: 4px; 
            display: inline-block; 
            margin-top: 5px;
            font-weight: bold;
        }
        .status-New { background-color: #580017; color: var(--primary-color); }
        .status-Open { background-color: #004d40; color: #08d9d6; }
        .status-Closed { background-color: #333; color: #999; }
    </style>
</head>
<body>
    <div class="container">
        <h2><i class="fas fa-comments"></i> <?php echo $page_title; ?></h2>
        
        <div class="conversation-list">
            <?php if (!empty($conversations)): ?>
                <?php foreach ($conversations as $conv): ?>
                    <?php 
                        // Chỉ tin nhắn khách hàng mới tính là tin nhắn chưa đọc
                        $is_unread = $conv['unread_count'] > 0;
                        $last_sender = ($conv['sender_type'] === 'admin') ? 'Admin' : htmlspecialchars($conv['name']);
                        $last_message = htmlspecialchars(substr($conv['message'], 0, 70)) . (strlen($conv['message']) > 70 ? '...' : '');
                    ?>
                    <a href="chat_detail.php?email=<?php echo urlencode($conv['email']); ?>" class="conversation-item <?php echo $is_unread ? 'unread' : ''; ?>">
                        <div class="info">
                            <h4>
                                <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($conv['name']); ?>
                                <?php if ($is_unread): ?>
                                    <span class="unread-badge"><?php echo $conv['unread_count']; ?> Mới</span>
                                <?php endif; ?>
                            </h4>
                            <p>
                                <strong><?php echo $last_sender; ?>:</strong> <?php echo $last_message; ?>
                            </p>
                        </div>
                        <div class="meta">
                            <span class="status-tag status-<?php echo $conv['status']; ?>">
                                <?php echo $conv['status']; ?>
                            </span>
                            <p style="margin-top: 5px; font-size: 0.8em; color: #666;">
                                <?php echo date("H:i d/m/Y", strtotime($conv['submission_date'])); ?>
                            </p>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="text-align: center; color: #999; padding: 50px; background: #1e1e1e; border-radius: 8px;">
                    <i class="fas fa-inbox" style="font-size: 2em; margin-bottom: 10px;"></i>
                    <p>Hiện tại không có cuộc hội thoại nào.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>