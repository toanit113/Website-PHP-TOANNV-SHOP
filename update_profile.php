<?php
// update_profile.php - Xử lý việc cập nhật thông tin cá nhân

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php', true, 302);
    exit();
}

include 'db_connect.php'; 

$user_id = $_SESSION['user_id'];
$success = false;
$errors = [];

// 2. LẤY DỮ LIỆU VÀ LÀM SẠCH (SANITIZE)
$name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$phone = filter_input(INPUT_POST, 'phone', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$gender = filter_input(INPUT_POST, 'gender', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$email_update = filter_input(INPUT_POST, 'email_update', FILTER_SANITIZE_EMAIL);

$birth_day = filter_input(INPUT_POST, 'birth_day', FILTER_SANITIZE_NUMBER_INT);
$birth_month = filter_input(INPUT_POST, 'birth_month', FILTER_SANITIZE_NUMBER_INT);
$birth_year = filter_input(INPUT_POST, 'birth_year', FILTER_SANITIZE_NUMBER_INT);

// 3. KIỂM TRA (VALIDATION)
$current_email = '';
$stmt_current = $conn->prepare("SELECT Email FROM Users WHERE User_Id = ?");
$stmt_current->bind_param("i", $user_id);
$stmt_current->execute();
$result_current = $stmt_current->get_result();
if ($result_current->num_rows > 0) {
    $current_email = $result_current->fetch_assoc()['Email'];
}
$stmt_current->close();

// 3.1. Email
if (!filter_var($email_update, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Địa chỉ email không hợp lệ.";
}
// 3.2. Tên
if (empty($name) || strlen($name) < 3) {
    $errors[] = "Họ và tên không được để trống.";
}
// 3.3. Ngày sinh
$birthdate = null;
if (!empty($birth_day) && !empty($birth_month) && !empty($birth_year)) {
    if (checkdate($birth_month, $birth_day, $birth_year)) {
        $birthdate = "$birth_year-$birth_month-$birth_day";
    } else {
        $errors[] = "Ngày sinh không hợp lệ.";
    }
}

// 3.4. Kiểm tra Email trùng lặp (CHỈ KHI EMAIL BỊ THAY ĐỔI)
if (empty($errors) && strtolower($email_update) !== strtolower($current_email)) {
    $stmt_check = $conn->prepare("SELECT User_Id FROM Users WHERE Email = ?"); // Bỏ User_Id != ? để chỉ kiểm tra email tồn tại
    $stmt_check->bind_param("s", $email_update);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    
    if ($result_check->num_rows > 0) {
        $errors[] = "Email này đã được sử dụng bởi một tài khoản khác.";
    }
    $stmt_check->close();
}


// 4. THỰC HIỆN CẬP NHẬT (NẾU KHÔNG CÓ LỖI)
if (empty($errors)) {
    try {
        // Chuẩn bị câu lệnh UPDATE: Thêm Birthdate vào set nếu không NULL, Phone, Name, Gender, Email
        $stmt = $conn->prepare("UPDATE Users SET Name = ?, Phone = ?, Gender = ?, Birthdate = ?, Email = ? WHERE User_Id = ?");
        
        $stmt->bind_param("sssssi", $name, $phone, $gender, $birthdate, $email_update, $user_id);
        
        if ($stmt->execute()) {
            $success = true;
            $_SESSION['email'] = $email_update; 
        } else {
            $errors[] = "Lỗi cập nhật CSDL: " . $conn->error;
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        $errors[] = "Đã xảy ra lỗi hệ thống. Vui lòng thử lại.";
    }
}

if (isset($conn)) $conn->close();


// 5. PHẢN HỒI (REDIRECT)
if ($success) {
    $_SESSION['message'] = [
        'type' => 'success',
        'text' => 'Thông tin hồ sơ cá nhân đã được cập nhật thành công!'
    ];
    header('Location: user_profile.php?tab=profile', true, 303);
    exit();
} else {
    $_SESSION['message'] = [
        'type' => 'error',
        'text' => 'Cập nhật thất bại: ' . implode(" ", $errors)
    ];
    header('Location: user_profile.php?tab=profile', true, 303);
    exit();
}

?>