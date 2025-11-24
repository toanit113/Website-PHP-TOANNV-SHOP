<?php
// === LOGIC XỬ LÝ TRANG TÌM KIẾM SẢN PHẨM ===

$page_title = 'Kết Quả Tìm Kiếm'; 
$current_page = 'search'; 

// Lấy từ khóa tìm kiếm từ URL (q)
$search_query = $_GET['q'] ?? null;
$product_list = [];
$search_results_count = 0;

// Chèn header (Đã kết nối và đóng DB sau khi lấy categories)
include 'header.php'; 

// Mở lại kết nối DB để thực hiện truy vấn
include 'db_connect.php'; 

// 1. Xử lý logic tìm kiếm
if ($search_query) {
    // Làm sạch từ khóa tìm kiếm và thêm dấu % cho tìm kiếm LIKE
    $search_term = '%' . $search_query . '%';
    
    // 2. Xây dựng truy vấn tìm kiếm
    // Tìm kiếm trong cột Name VÀ Description
    $sql = "SELECT Product_Id, Name, Price, Image_Path 
            FROM Products 
            WHERE Name LIKE ? OR Description LIKE ?
            ORDER BY Product_Id DESC";
            
    $stmt = $conn->prepare($sql);
    
    // Gắn tham số (sử dụng hai lần vì tìm kiếm trong 2 cột)
    $stmt->bind_param("ss", $search_term, $search_term);
    
    $stmt->execute();
    $result = $stmt->get_result();
    $product_list = $result->fetch_all(MYSQLI_ASSOC);
    $search_results_count = count($product_list);
    $stmt->close();
}

// 3. Đóng kết nối
$conn->close();

// === PHẦN HIỂN THỊ HTML/CSS ===
?>
    
    <main class="container">
        
        <div class="breadcrumb" style="padding: 10px 0; color: #aaa;">
            <a href="index.php" style="color: #ff4d4d; text-decoration: none;">Trang Chủ</a> 
            &gt; <span>Kết Quả Tìm Kiếm</span>
        </div>

        <div class="main-layout">
            
            <aside class="sidebar-menu">
                <h3><span style="font-size: 1.2em;">☰</span> DANH MỤC LIÊN QUAN</h3>
                
                <?php 
                // Hiển thị Categories đã được tải trong header.php
                if (!empty($categories)): 
                    foreach ($categories as $cat): 
                ?>
                        <a href="products.php?cat=<?php echo $cat['Category_Id']; ?>">
                            <?php echo htmlspecialchars($cat['Name']); ?>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </aside>
            
            <div class="main-content-area">
                
                <h2 style="color: white; border-bottom: 2px solid #007bff; padding-bottom: 10px; margin-bottom: 20px;">
                    🔎 KẾT QUẢ TÌM KIẾM CHO: "**<?php echo htmlspecialchars($search_query); ?>**"
                </h2>
                
                <p style="color: #ccc; margin-bottom: 30px;">
                    Tìm thấy <strong style="color: #ff4d4d;"><?php echo $search_results_count; ?></strong> sản phẩm phù hợp.
                </p>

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
                        <p style="text-align: center; width: 100%; color: #ccc;">Không tìm thấy sản phẩm nào phù hợp với từ khóa "**<?php echo htmlspecialchars($search_query); ?>**".</p>
                    <?php endif; ?>
                    
                </div>
            </div>
        </div>
    </main>
    
<?php
include 'footer.php'; 
?>