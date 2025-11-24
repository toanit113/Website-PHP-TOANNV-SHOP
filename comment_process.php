<?php
include 'db_connect.php'; 

if (!isset($_SESSION['loggedin'])) {
    header("Location: login.php");
    exit();
}

if (isset($_POST['post_comment_btn'])) {
    
    $user_id = $_SESSION['user_id'];
    $product_id = (int)$_POST['product_id'];
    $content = trim($_POST['content']);
    $rating = (int)$_POST['rating']; // Lấy điểm đánh giá
    $redirect_url = "detail.php?id=$product_id";

    if (empty($content) || $product_id <= 0 || $rating < 1 || $rating > 5) {
        header("Location: $redirect_url&error=" . urlencode("Nội dung và điểm đánh giá không hợp lệ."));
        exit();
    }

    // Chèn bình luận và RATING vào CSDL (Dùng Prepared Statements)
    $sql_insert = "INSERT INTO Comments (content, rating, user_id, product_id) VALUES (?, ?, ?, ?)";
    $stmt_insert = $conn->prepare($sql_insert);
    $stmt_insert->bind_param("siii", $content, $rating, $user_id, $product_id);

    if ($stmt_insert->execute()) {
        $msg = "Bình luận và đánh giá của bạn đã được gửi thành công!";
    } else {
        $msg = "Lỗi khi gửi bình luận: " . $stmt_insert->error;
    }
    
    $stmt_insert->close();
    $conn->close();

    header("Location: $redirect_url&msg=" . urlencode($msg));
    exit();
} else {
    header("Location: index.php");
    exit();
}
?>