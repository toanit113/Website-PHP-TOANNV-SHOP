<?php
// 1. Kết nối CSDL (Sử dụng db_connect.php đã tạo trước đó)
include 'db_connect.php'; 

// 2. Kiểm tra dữ liệu gửi từ form
if (isset($_POST['register_btn'])) {
    $username = $_POST['username'];
    $fullname = $_POST['fullname'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $phone = $_POST['phone'];
    
    // Ràng buộc vai trò mặc định là 'customer' [cite: 127]
    $role = 'customer'; 
} else {
    // Quay lại trang đăng ký nếu truy cập trực tiếp
    header("Location: register.php");
    exit();
}// 3. KIỂM TRA TỒN TẠI (Email hoặc Username)
$check_sql = "SELECT User_Id FROM Users WHERE Email = ? OR UserName = ?";
$stmt_check = $conn->prepare($check_sql);
$stmt_check->bind_param("ss", $email, $username);
$stmt_check->execute();
$stmt_check->store_result();

if ($stmt_check->num_rows > 0) {
    // Thông báo lỗi nếu Email hoặc Username đã tồn tại [cite: 84]
    echo "Lỗi: Email hoặc Tên đăng nhập đã tồn tại. Vui lòng chọn cái khác.";
    exit();
}
$stmt_check->close();// 4. MÃ HÓA MẬT KHẨU (Hashing)
// Mật khẩu được lưu trữ dưới dạng VARCHAR(255) [cite: 114]
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// 5. CHÈN DỮ LIỆU vào bảng Users
// Sử dụng Prepared Statement để ngăn chặn SQL Injection (tăng bảo mật)

$insert_sql = "INSERT INTO Users (UserName, FullName, Email, Password, Phone, Role) VALUES (?, ?, ?, ?, ?, ?)";
$stmt_insert = $conn->prepare($insert_sql);

// s: string, i: integer, d: double. Tham số là chuỗi (s)
$stmt_insert->bind_param("ssssss", $username, $fullname, $email, $hashed_password, $phone, $role);

if ($stmt_insert->execute()) {
    // Hiển thị thông báo "Đăng ký thành công" [cite: 82]
    echo "Đăng ký thành công! Bạn có thể đăng nhập ngay bây giờ.";
} else {
    echo "Lỗi trong quá trình đăng ký: " . $stmt_insert->error;
}

$stmt_insert->close();
$conn->close();
?>