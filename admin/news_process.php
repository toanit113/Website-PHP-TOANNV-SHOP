<?php
// KIỂM TRA TRUY CẬP ADMIN
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include '../db_connect.php'; 

if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin' || $_SERVER["REQUEST_METHOD"] !== "POST" && $_GET['action'] !== 'delete') {
    header("Location: ../index.php?error=" . urlencode("Truy cập không hợp lệ."));
    exit();
}

$action = $_GET['action'] ?? '';
$news_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$upload_dir = '../images/news/'; // Đảm bảo thư mục này tồn tại và có quyền ghi

switch ($action) {
    case 'add':
        $title = trim($_POST['title'] ?? '');
        $author = trim($_POST['author'] ?? $_SESSION['username'] ?? 'Admin');
        $content = trim($_POST['content'] ?? '');
        $image_name = '';
        $redirect_error = "add_news.php?error=";

        // 1. Kiểm tra dữ liệu
        if (empty($title) || empty($content) || empty($_FILES['image']['name'])) {
            header("Location: $redirect_error" . urlencode("Vui lòng nhập đủ Tiêu đề, Nội dung và chọn Ảnh đại diện."));
            exit;
        }

        // 2. Xử lý upload ảnh
        $image_file = $_FILES['image'];
        if ($image_file['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($image_file['name'], PATHINFO_EXTENSION);
            $image_name = uniqid('news_') . '.' . $ext;
            if (!move_uploaded_file($image_file['tmp_name'], $upload_dir . $image_name)) {
                header("Location: $redirect_error" . urlencode("Lỗi khi upload ảnh."));
                exit;
            }
        } else {
             header("Location: $redirect_error" . urlencode("Lỗi upload file: " . $image_file['error']));
             exit;
        }

        // 3. Chèn vào CSDL
        $sql = "INSERT INTO News (Title, Content, Author, Image, Published_Date) VALUES (?, ?, ?, ?, NOW())";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssss", $title, $content, $author, $image_name);

        if ($stmt->execute()) {
            header("Location: news_list.php?msg=" . urlencode("Thêm tin tức thành công!"));
        } else {
            // Xóa file nếu lỗi CSDL
            if (file_exists($upload_dir . $image_name)) unlink($upload_dir . $image_name);
            header("Location: $redirect_error" . urlencode("Lỗi CSDL khi thêm tin tức."));
        }
        $stmt->close();
        break;

    case 'edit':
        if ($news_id <= 0) {
            header("Location: news_list.php?error=" . urlencode("Mã tin tức không hợp lệ."));
            exit;
        }
        
        $title = trim($_POST['title'] ?? '');
        $author = trim($_POST['author'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $current_image = trim($_POST['current_image'] ?? '');
        $new_image_name = $current_image;
        $redirect_error = "edit_news.php?id=$news_id&error=";

        // 1. Kiểm tra dữ liệu
        if (empty($title) || empty($content)) {
            header("Location: $redirect_error" . urlencode("Vui lòng nhập đủ Tiêu đề và Nội dung."));
            exit;
        }

        // 2. Xử lý upload ảnh mới (nếu có)
        $image_file = $_FILES['image'];
        if ($image_file['error'] === UPLOAD_ERR_OK && !empty($image_file['name'])) {
            $ext = pathinfo($image_file['name'], PATHINFO_EXTENSION);
            $new_image_name = uniqid('news_') . '.' . $ext;

            if (!move_uploaded_file($image_file['tmp_name'], $upload_dir . $new_image_name)) {
                header("Location: $redirect_error" . urlencode("Lỗi khi upload ảnh mới."));
                exit;
            }
            // Xóa ảnh cũ nếu có ảnh mới được upload thành công
            if ($current_image && file_exists($upload_dir . $current_image)) {
                unlink($upload_dir . $current_image);
            }
        }

        // 3. Cập nhật CSDL
        $sql = "UPDATE News SET Title = ?, Content = ?, Author = ?, Image = ? WHERE News_Id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssi", $title, $content, $author, $new_image_name, $news_id);

        if ($stmt->execute()) {
            header("Location: news_list.php?msg=" . urlencode("Cập nhật tin tức thành công!"));
        } else {
            // Nếu lỗi CSDL, bạn có thể cân nhắc xóa ảnh mới và khôi phục ảnh cũ nếu phức tạp
            header("Location: $redirect_error" . urlencode("Lỗi CSDL khi cập nhật tin tức."));
        }
        $stmt->close();
        break;

    case 'delete':
        if ($news_id <= 0) {
            header("Location: news_list.php?error=" . urlencode("Mã tin tức không hợp lệ."));
            exit;
        }
        
        // 1. Lấy tên ảnh để xóa file
        $sql_img = "SELECT Image FROM News WHERE News_Id = ?";
        $stmt_img = $conn->prepare($sql_img);
        $stmt_img->bind_param("i", $news_id);
        $stmt_img->execute();
        $image_to_delete = $stmt_img->get_result()->fetch_assoc()['Image'];
        $stmt_img->close();

        // 2. Xóa khỏi CSDL
        $sql = "DELETE FROM News WHERE News_Id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $news_id);

        if ($stmt->execute()) {
            // 3. Xóa file ảnh
            if ($image_to_delete && file_exists($upload_dir . $image_to_delete)) {
                unlink($upload_dir . $image_to_delete);
            }
            header("Location: news_list.php?msg=" . urlencode("Xóa tin tức thành công!"));
        } else {
            header("Location: news_list.php?error=" . urlencode("Lỗi CSDL khi xóa tin tức."));
        }
        $stmt->close();
        break;

    default:
        header("Location: news_list.php?error=" . urlencode("Hành động không xác định."));
        break;
}

$conn->close();
exit;
?>