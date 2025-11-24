<?php
// ********** KIỂM TRA QUYỀN TRUY CẬP ADMIN **********
include '../db_connect.php'; 

if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}
// ****************************************************

// CẤU HÌNH PHÂN TRANG
$limit = 20; 
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$current_page = max(1, $current_page); 
$offset = ($current_page - 1) * $limit;

// 1. Đếm tổng số bản ghi
$sql_count = "SELECT COUNT(User_Id) AS total FROM Users";
$total_result = $conn->query($sql_count)->fetch_assoc();
$total_users = $total_result['total'] ?? 0;
$total_pages = ceil($total_users / $limit);

// 2. Tải danh sách người dùng
$sql = "SELECT User_Id, FullName, Email, UserName, Phone, Role 
        FROM Users
        ORDER BY User_Id DESC 
        LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $limit, $offset);
$stmt->execute();
$users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Admin - Quản lý Người dùng</title>
    <link rel="stylesheet" href="../css/style.css"> 
    <style> 
        .admin-layout { padding: 20px; background-color: #1a1a1a; min-height: 100vh; color: white; }
        .admin-table { width: 100%; border-collapse: collapse; margin-top: 20px; color: white; }
        .admin-table th, .admin-table td { padding: 10px; border: 1px solid #444; text-align: left; }
        .admin-table th { background-color: #ff416c; color: #1f1f1f; }
        .role-admin { color: #00bcd4; font-weight: bold; }
        .role-customer { color: #fff; }
        .btn-action { padding: 5px 10px; background-color: #00bcd4; color: #1f1f1f; text-decoration: none; border-radius: 4px; display: inline-block; margin-right: 5px; }
    </style>
</head>
<body>
    <header class="main-header" style="background-color: #000; padding: 10px; text-align: center;">
        <h2 style="color: #ff416c;">ADMIN DASHBOARD</h2>
    </header>
    <main class="admin-layout">
        <h1>👥 Quản lý Người dùng (<?php echo $total_users; ?>)</h1>
        <p style="color: green;"><?php echo htmlspecialchars($_GET['msg'] ?? ''); ?></p>

        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Họ và tên</th>
                    <th>Tên đăng nhập</th>
                    <th>Email</th>
                    <th>Điện thoại</th>
                    <th>Vai trò</th>
                    <th>Hành động</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                <tr>
                    <td><?php echo $user['User_Id']; ?></td>
                    <td><?php echo htmlspecialchars($user['FullName']); ?></td>
                    <td><?php echo htmlspecialchars($user['UserName']); ?></td>
                    <td><?php echo htmlspecialchars($user['Email']); ?></td>
                    <td><?php echo htmlspecialchars($user['Phone']); ?></td>
                    <td><span class="role-<?php echo strtolower($user['Role']); ?>"><?php echo htmlspecialchars($user['Role']); ?></span></td>
                    <td>
                        <?php if ($user['Role'] !== 'admin'): ?>
                            <a href="update_user_role.php?id=<?php echo $user['User_Id']; ?>&role=admin" 
                               class="btn-action" style="background-color: orange;" 
                               onclick="return confirm('Bạn có chắc muốn thăng cấp người dùng này lên Admin?');">
                               Thăng cấp Admin
                            </a>
                        <?php else: ?>
                            <a href="update_user_role.php?id=<?php echo $user['User_Id']; ?>&role=customer" 
                               class="btn-action" style="background-color: gray;"
                               onclick="return confirm('Bạn có chắc muốn giáng cấp Admin này xuống Customer?');">
                               Giáng cấp Customer
                            </a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="pagination" style="text-align: center; margin-top: 30px;">
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <a href="?page=<?php echo $i; ?>" 
                   style="padding: 8px 15px; margin: 0 5px; border: 1px solid #333; background-color: <?php echo ($i == $current_page) ? '#ff416c' : '#2c2c2c'; ?>; color: white; border-radius: 4px; text-decoration: none;">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>
        </div>
        
    </main>
    <footer class="main-footer" style="padding: 10px; text-align: center; color: #777;">
        &copy; 2025 Gaming Store Admin
    </footer>
</body>
</html>