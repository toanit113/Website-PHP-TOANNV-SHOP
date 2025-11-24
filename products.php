<?php
// === LOGIC XỬ LÝ TRANG DANH SÁCH SẢN PHẨM ===

$page_title = 'Danh Sách Sản Phẩm'; 
$current_page = 'products'; 

// Lấy Category ID từ URL (nếu có)
$category_id = $_GET['cat'] ?? null;
$product_list = [];
$category_name = 'Tất Cả Sản Phẩm';
$current_category = null;

// Chèn header (Đã kết nối và đóng DB sau khi lấy categories)
include 'header.php'; 

// Mở lại kết nối DB để thực hiện truy vấn sản phẩm
include 'db_connect.php'; 

// 1. Xây dựng truy vấn cơ sở
$sql = "SELECT Product_Id, Name, Price, Image_Path FROM Products";
$params = [];
$types = '';

// 2. Xử lý điều kiện lọc theo Danh mục (nếu có)
if ($category_id && is_numeric($category_id)) {
    
    // Tìm tên danh mục để hiển thị tiêu đề trang
    $stmt_cat = $conn->prepare("SELECT Name FROM Categories WHERE Category_Id = ?");
    $stmt_cat->bind_param("i", $category_id);
    $stmt_cat->execute();
    $result_cat = $stmt_cat->get_result();
    
    if ($row_cat = $result_cat->fetch_assoc()) {
        $category_name = $row_cat['Name'];
        $current_category = $category_id;
        $page_title = $category_name . ' - Danh Mục Sản Phẩm';
        
        // Thêm điều kiện WHERE vào truy vấn chính
        $sql .= " WHERE Category_Id = ?";
        $params[] = $category_id;
        $types .= 'i';
    } else {
        // Nếu Category ID không tồn tại, bỏ qua lọc
        $category_name = 'Tất Cả Sản Phẩm (ID không hợp lệ)';
    }
    $stmt_cat->close();
}

// 3. Hoàn thiện truy vấn và thực thi
$sql .= " ORDER BY Product_Id DESC"; // Sắp xếp sản phẩm mới nhất lên đầu
// Có thể thêm LIMIT và OFFSET cho Phân trang tại đây

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    // Gắn tham số (chỉ khi có lọc theo Category)
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
$product_list = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// 4. Đóng kết nối
$conn->close();

// === PHẦN HIỂN THỊ HTML/CSS ===
?>
    
    <main class="container">
        
        <div class="breadcrumb" style="padding: 10px 0; color: #aaa;">
            <a href="index.php" style="color: #ff4d4d; text-decoration: none;">Trang Chủ</a> 
            &gt; <span><?php echo htmlspecialchars($category_name); ?></span>
        </div>

        <div class="main-layout">
            
            <aside class="sidebar-menu">
                <h3><span style="font-size: 1.2em;">☰</span> DANH MỤC SẢN PHẨM</h3>
                
                <?php 
                // Hiển thị Categories đã được tải trong header.php
                foreach ($categories as $cat): 
                    $is_active = ($current_category == $cat['Category_Id']) ? 'style="color: #ff4d4d; font-weight: bold;"' : '';
                ?>
                        <a href="products.php?cat=<?php echo $cat['Category_Id']; ?>" <?php echo $is_active; ?>>
                            <?php echo htmlspecialchars($cat['Name']); ?>
                        </a>
                    <?php endforeach; ?>
                 <a href="products.php" style="margin-top: 10px; border-top: 1px solid #333; display: block; color: #ff4d4d; font-weight: bold;">TẤT CẢ</a>
            </aside>
            
            <div class="main-content-area">
                
                <h2 style="color: white; border-bottom: 2px solid #ff4d4d; padding-bottom: 10px; margin-bottom: 20px;">
                    DANH MỤC: <?php echo mb_strtoupper(htmlspecialchars($category_name), 'UTF-8'); ?>
                </h2>

                <div class="product-list" style="display: flex; flex-wrap: wrap; gap: 20px;">
                    
                    <?php 
                    if (!empty($product_list)): 
                    ?>
                        <?php foreach($product_list as $product): ?>
                        <div class="product-card" style="
                            width: calc(25% - 15px); /* 4 sản phẩm trên 1 hàng */
                            background-color: #1e1e1e;
                            padding: 15px;
                            border-radius: 8px;
                            text-align: center;
                            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
                        ">
                            <a href="detail.php?id=<?php echo htmlspecialchars($product['Product_Id']); ?>">
                                <img 
                                    src="<?php echo htmlspecialchars($product['Image_Path']); ?>" 
                                    alt="<?php echo htmlspecialchars($product['Name']); ?>"
                                    style="width: 100%; height: auto; margin-bottom: 10px; border-radius: 4px;"
                                >
                            </a>
                            
                            <h3 style="color: white; font-size: 1.1em; height: 40px; overflow: hidden;">
                                <?php echo htmlspecialchars($product['Name']); ?>
                            </h3>
                            
                            <p class="product-price" style="color: #ff4d4d; font-weight: bold; font-size: 1.2em; margin: 10px 0;">
                                <?php echo number_format($product['Price'], 0, ',', '.') . ' VNĐ'; ?>
                            </p>
                            
                            <a href="detail.php?id=<?php echo htmlspecialchars($product['Product_Id']); ?>" class="btn-detail" style="
                                display: block;
                                background-color: #007bff; 
                                color: white; 
                                padding: 8px; 
                                text-decoration: none;
                                border-radius: 4px;
                                margin-top: 10px;
                            ">
                                Xem chi tiết
                            </a>
                        </div>
                        <?php endforeach; ?>
                    
                    <?php else: ?>
                        <p style="text-align: center; width: 100%; color: #ccc;">Không tìm thấy sản phẩm nào trong danh mục **<?php echo htmlspecialchars($category_name); ?>**.</p>
                    <?php endif; ?>
                    
                </div>
                
                </div>
        </div>
    </main>

<?php
include 'footer.php'; 
?>