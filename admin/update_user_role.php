<?php
include '../db_connect.php'; 

// ********** KIỂM TRA QUYỀN TRUY CẬP ADMIN **********
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}
// ****************************************************

$user_id = (int)$_GET['id'] ?? 0;
$new_role = $_GET['role'] ?? '';

// Kiểm tra tính hợp lệ của input
if ($user_id == 0 || !in_array($new_role, ['admin', 'customer'])) {
    header("Location: user_list.php?error=" . urlencode("Thông tin cập nhật không hợp lệ."));
    exit();
}

// NGĂN KHÔNG CHO ADMIN TỰ HẠ CẤP BẢN THÂN
if ($user_id == $_SESSION['user_id'] && $new_role !== 'admin') {
    header("Location: user_list.php?error=" . urlencode("Bạn không thể tự giáng cấp vai trò của mình."));
    exit();
}

// CẬP NHẬT DỮ LIỆU VÀO CSDL (Dùng Prepared Statements)
$sql = "UPDATE Users SET Role = ? WHERE User_Id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("si", $new_role, $user_id);

if ($stmt->execute()) {
    $stmt->close();
    $conn->close();
    header("Location: user_list.php?msg=" . urlencode("Cập nhật vai trò người dùng #$user_id thành công thành $new_role."));
    exit();
} else {
    $error = "Lỗi CSDL: " . $stmt->error;
    $stmt->close();
    $conn->close();
    header("Location: user_list.php?error=" . urlencode($error));
    exit();
}
?>