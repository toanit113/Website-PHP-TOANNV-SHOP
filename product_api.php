<?php
include 'db_connect.php'; // Gọi file kết nối CSDL

// Xây dựng câu truy vấn SQL (Sử dụng JOIN để lấy tên Danh mục)
$sql = "SELECT 
            p.Product_Id, p.Name, p.Price, p.Image, p.Description, c.Name AS CategoryName
        FROM Products p
        JOIN Categories c ON p.Category_Id = c.Category_Id
        ORDER BY p.Create_at DESC
        LIMIT 20"; 

$result = $conn->query($sql);

$products = [];
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}

// Thiết lập Header và trả về dữ liệu dưới dạng JSON
header('Content-Type: application/json');
echo json_encode(["status" => "success", "data" => $products]);

$conn->close();
?>