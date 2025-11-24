<?php
// === LOGIC TRANG QUẢN LÝ NGƯỜI DÙNG ADMIN ===

include 'auth_check.php'; 
$page_title = 'Quản lý Người dùng';

$users = [];
$roles = [];
$error_message = '';
$success_message = '';
$search_query = $_GET['q'] ?? '';

// Giả định: 1=Admin, 2=Client (Khách hàng)
$ADMIN_ROLE_ID = 1;

// --- 1. Lấy danh sách Roles ---
$result_roles = $conn->query("SELECT Role_Id, Role_Name FROM Roles ORDER BY Role_Id ASC");
if ($result_roles) {
    // Lưu trữ Roles dưới dạng mảng key-value để dễ tra cứu
    while ($row = $result_roles->fetch_assoc()) {
        $roles[$row['Role_Id']] = $row['Role_Name'];
    }
}

// --- 2. Xử lý logic Xóa Người dùng ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_user'])) {
    $user_id = $_POST['delete_id'] ?? null;

    if ($user_id && is_numeric($user_id)) {
        if ($user_id == $_SESSION['user_id']) {
            $error_message = "Bạn không thể tự xóa tài khoản của chính mình.";
        } else {
            // Cần cẩn thận khi xóa User: Đơn hàng, giỏ hàng, vv...
            // Bắt đầu Transaction để đảm bảo tính toàn vẹn
            $conn->autocommit(FALSE);
            $delete_successful = true;

            try {
                // 1. Xóa chi tiết giỏ hàng của người dùng (Giả định giỏ hàng lưu trong DB)
                // $conn->query("DELETE FROM Shopping_Cart WHERE User_Id = $user_id"); 
                
                // 2. Xóa người dùng
                $stmt = $conn->prepare("DELETE FROM Users WHERE User_Id = ?");
                $stmt->bind_param("i", $user_id);
                if (!$stmt->execute()) {
                    throw new Exception("Lỗi khi xóa người dùng.");
                }
                $stmt->close();
                
                $conn->commit();
                $success_message = "Đã xóa người dùng ID #$user_id thành công!";
                
            } catch (Exception $e) {
                $conn->rollback();
                $error_message = "Lỗi khi xóa người dùng: Vui lòng kiểm tra các khóa ngoại liên quan (Đơn hàng, vv...). Chi tiết: " . $e->getMessage();
                $delete_successful = false;
            } finally {
                $conn->autocommit(TRUE);
            }
        }
    } else {
        $error_message = "ID người dùng cần xóa không hợp lệ.";
    }
}


// --- 3. Lấy danh sách Người dùng ---
$sql = "
    SELECT 
        U.User_Id, 
        U.Username, 
        U.Email, 
        U.Phone, 
        U.Role_Id,
        R.Role_Name
    FROM 
        Users U
    LEFT JOIN 
        Roles R ON U.Role_Id = R.Role_Id
";

$where_clause = "";
$params = [];
$types = "";

// Thêm điều kiện tìm kiếm (nếu có)
if (!empty($search_query)) {
    $search_term = '%' . $search_query . '%';
    $where_clause = " WHERE U.Username LIKE ? OR U.Email LIKE ? OR U.Phone LIKE ?";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= 'sss';
}

$sql .= $where_clause . " ORDER BY U.User_Id DESC";

// Thực thi truy vấn
$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$users = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();


include 'header.php'; 
?>

    <h1 style="color: #2c3e50;">Quản lý Người dùng và Khách hàng</h1>

    <?php if ($error_message): ?>
        <div style="background-color: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin-bottom: 20px;"><?php echo $error_message; ?></div>
    <?php endif; ?>
    <?php if ($success_message): ?>
        <div style="background-color: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin-bottom: 20px;"><?php echo $success_message; ?></div>
    <?php endif; ?>

    <div class="admin-box" style="margin-bottom: 20px;">
        <h3 style="margin-top: 0; color: #34495e;">Tìm kiếm Người dùng</h3>
        <form action="users.php" method="GET" style="display: flex; gap: 15px;">
            <input type="text" name="q" placeholder="Tìm kiếm theo Username, Email, hoặc Phone..." value="<?php echo htmlspecialchars($search_query); ?>" 
                   style="flex-grow: 1; padding: 8px; border: 1px solid #ccc; border-radius: 4px;">
            <button type="submit" style="padding: 8px 15px; background-color: #3498db; color: white; border: none; border-radius: 4px; cursor: pointer;">
                Tìm kiếm
            </button>
            <?php if (!empty($search_query)): ?>
                <a href="users.php" style="padding: 8px 15px; background-color: #ccc; color: #333; text-decoration: none; border-radius: 4px;">Xóa bộ lọc</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="admin-box">
        <div style="max-height: 70vh; overflow-y: auto;">
        <table>
            <thead>
                <tr>
                    <th style="width: 50px;">ID</th>
                    <th style="width: 150px;">Username</th>
                    <th style="width: 200px;">Email</th>
                    <th style="width: 120px;">Điện thoại</th>
                    <th style="width: 120px;">Vai trò (Role)</th>
                    <th style="width: 150px;">Hành Động</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($users)): ?>
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td style="font-weight: bold;"><?php echo htmlspecialchars($user['User_Id']); ?></td>
                        <td><?php echo htmlspecialchars($user['Username']); ?></td>
                        <td><?php echo htmlspecialchars($user['Email']); ?></td>
                        <td><?php echo htmlspecialchars($user['Phone'] ?? '-'); ?></td>
                        <td>
                            <span style="font-weight: bold; color: <?php echo ($user['Role_Id'] == $ADMIN_ROLE_ID) ? '#e74c3c' : '#1abc9c'; ?>">
                                <?php echo htmlspecialchars($user['Role_Name'] ?? 'Không rõ'); ?>
                            </span>
                        </td>
                        <td>
                            <a href="user_orders.php?user_id=<?php echo htmlspecialchars($user['User_Id']); ?>" style="color: #2980b9; margin-right: 10px;">Xem ĐH</a>
                            
                            <?php if ($user['User_Id'] != $_SESSION['user_id']): ?>
                            <form method="POST" action="users.php?q=<?php echo urlencode($search_query); ?>" style="display: inline;" onsubmit="return confirm('CẢNH BÁO: Xóa người dùng ID #<?php echo htmlspecialchars($user['User_Id']); ?> sẽ xóa tất cả dữ liệu liên quan. Bạn có chắc chắn?');">
                                <input type="hidden" name="delete_id" value="<?php echo htmlspecialchars($user['User_Id']); ?>">
                                <button type="submit" name="delete_user" style="color: #e74c3c; background: none; border: none; cursor: pointer; padding: 0;">Xóa</button>
                            </form>
                            <?php else: ?>
                            <span style="color: #7f8c8d;">(Bạn)</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" style="text-align: center;">Không tìm thấy người dùng nào.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>

<?php
include 'footer.php'; 
$conn->close();
?>