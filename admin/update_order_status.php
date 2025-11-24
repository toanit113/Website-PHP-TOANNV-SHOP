<?php
session_start();
include '../db_connect.php'; 

// KIỂM TRA QUYỀN ADMIN
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

if (isset($_POST['order_id'], $_POST['new_status'], $_POST['old_status'])) {
    
    $order_id = (int)$_POST['order_id'];
    $new_status = $_POST['new_status'];
    $old_status = $_POST['old_status'];

    $conn->autocommit(FALSE); // BẮT ĐẦU TRANSACTION
    $success = true;

    try {
        // TRƯỜNG HỢP 1: XỬ LÝ HOÀN LẠI TỒN KHO KHI HỦY ĐƠN HÀNG
        if ($new_status === 'Đã hủy' && $old_status !== 'Đã hủy') {
            
            // Lấy chi tiết sản phẩm và số lượng của đơn hàng
            $sql_details = "SELECT Product_Id, Quantity FROM Order_detail WHERE Order_Id = ?";
            $stmt_details = $conn->prepare($sql_details);
            $stmt_details->bind_param("i", $order_id);
            $stmt_details->execute();
            $details = $stmt_details->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt_details->close();
            
            if (!empty($details)) {
                // Hoàn lại tồn kho cho từng sản phẩm
                foreach ($details as $item) {
                    $product_id = $item['Product_Id'];
                    $quantity = $item['Quantity'];
                    
                    $sql_rollback = "UPDATE Products SET Quantity = Quantity + ? WHERE Product_Id = ?";
                    $stmt_rollback = $conn->prepare($sql_rollback);
                    $stmt_rollback->bind_param("ii", $quantity, $product_id);
                    
                    if (!$stmt_rollback->execute()) {
                        throw new Exception("Lỗi hoàn lại tồn kho cho sản phẩm #$product_id: " . $stmt_rollback->error);
                    }
                    $stmt_rollback->close();
                }
            }
        }
        
        // TRƯỜNG HỢP 2: CẬP NHẬT TRẠNG THÁI ĐƠN HÀNG
        $sql_update = "UPDATE Orders SET Status = ? WHERE Order_Id = ?";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("si", $new_status, $order_id);
        
        if (!$stmt_update->execute()) {
             throw new Exception("Lỗi cập nhật trạng thái đơn hàng: " . $stmt_update->error);
        }
        $stmt_update->close();

        // COMMIT TRANSACTION nếu tất cả các bước thành công
        $conn->commit();
        $msg = "Cập nhật trạng thái đơn hàng #$order_id thành công! (Trạng thái mới: $new_status)";

    } catch (Exception $e) {
        // ROLLBACK nếu có lỗi xảy ra
        $conn->rollback();
        $msg = "LỖI XỬ LÝ: Không thể cập nhật đơn hàng. " . $e->getMessage();
        $success = false;
    }

    $conn->autocommit(TRUE); // Kết thúc Transaction
    $conn->close();

    // Chuyển hướng về danh sách đơn hàng
    header("Location: order_list.php?msg=" . urlencode($msg));
    exit();
} else {
    header("Location: order_list.php?msg=Lỗi: Dữ liệu không hợp lệ.");
    exit();
}
?>