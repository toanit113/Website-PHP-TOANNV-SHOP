<?php
// yearly_sale.php

// BẢO VỆ SESSION VÀ KẾT NỐI DB
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Chắc chắn rằng 'db_connect.php' tồn tại và chứa logic kết nối DB
include 'db_connect.php'; 

// Cấu hình Metadata/Tiêu đề
$page_title = 'SIÊU SALE CUỐI NĂM - LOGO GAMING';
$css_path = 'css/style.css';
// Thêm biến để đánh dấu trang hiện tại, phục vụ cho việc active class trong header.php/nav
$current_page = 'yearly_sale';

// TẢI DANH MỤC SẢN PHẨM cho Menu (Nếu header.php cần)
$sql_cat_menu = "SELECT Category_Id, Name FROM Categories ORDER BY Category_Id ASC";
$categories_menu = $conn->query($sql_cat_menu)->fetch_all(MYSQLI_ASSOC);


// --- 1. LẤY DANH SÁCH SẢN PHẨM SALE ---
$sale_products = [];
$sale_error = '';

// Truy vấn Lấy các sản phẩm đang có giá khuyến mãi
$sql_products = "SELECT Product_Id, Name, Price, Discount_Price, Image_Path 
                 FROM Products 
                 WHERE Discount_Price IS NOT NULL AND Discount_Price < Price 
                 ORDER BY Discount_Price ASC";

$result_products = $conn->query($sql_products);

if ($result_products) {
    $sale_products = $result_products->fetch_all(MYSQLI_ASSOC);
} else {
    // Để lại kết nối mở nếu cần gỡ lỗi
    $sale_error = "Lỗi Database: Không thể tải danh sách sản phẩm sale. (Chi tiết: " . $conn->error . ")";
}

// Đóng kết nối DB sau khi hoàn thành truy vấn
$conn->close();

// --- BẮT ĐẦU HIỂN THỊ HTML ---

// Tải Header
// Truyền các biến cần thiết (như $page_title, $css_path, $categories_menu, $current_page) vào header.php
include 'header.php'; 

// Nội dung CSS Dành Riêng cho Trang Sale (Vẫn giữ ở đây)
?>
    
       <style>
    /* ============================
       SALE BANNER
       ============================ */
    .sale-banner {
        background: linear-gradient(135deg, rgba(30,30,30,0.8) 0%, rgba(0,0,0,0.6) 100%), 
                    url('images/sale_background.jpg') no-repeat center center;
        background-size: cover;
        border-bottom: 5px solid var(--color-primary);
        padding: 80px 20px;
        text-align: center;
        position: relative;
        overflow: hidden;
    }
    .sale-banner::after {
        content: '';
        position: absolute;
        top:0; left:0; width:100%; height:100%;
        background: rgba(0,0,0,0.3); /* overlay mờ để chữ nổi bật */
    }
    .sale-banner .container {
        position: relative;
        z-index: 2;
    }
    .sale-banner h1 {
        font-size: 3.5em;
        color: var(--color-secondary);
        text-shadow: 0 0 15px rgba(0, 255, 255, 0.8);
        margin-bottom: 15px;
        line-height: 1.2;
    }
    .sale-banner p {
        font-size: 1.5em;
        color: var(--color-text);
        font-weight: 600;
        margin-bottom: 20px;
    }
    .countdown {
        font-family: 'Poppins', sans-serif;
        font-size: 2em;
        color: #ffd700;
        text-shadow: 0 0 12px rgba(255, 215, 0, 0.8);
        font-weight: 700;
    }

    /* ============================
       PRODUCTS GRID
       ============================ */
    .products-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 25px;
        margin-top: 40px;
    }

    .product-card {
        background: #1e1e1e;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 4px 12px rgba(0,0,0,0.4);
        transition: transform 0.3s, box-shadow 0.3s;
        position: relative;
    }
    .product-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 20px rgba(0,0,0,0.6);
    }

    .product-card .sale-tag {
        position: absolute;
        top: 10px;
        left: 10px;
        background: linear-gradient(45deg, #ff416c, #ff4b2b);
        color: #fff;
        font-weight: 700;
        padding: 5px 10px;
        border-radius: 6px;
        font-size: 0.9em;
        z-index: 2;
        text-shadow: 0 0 5px rgba(0,0,0,0.5);
    }

    .product-card a {
        display: block;
        overflow: hidden;
    }
    .product-card .product-image {
        width: 100%;
        height: 250px;
        object-fit: cover;
        transition: transform 0.5s, filter 0.5s;
        display: block;
    }
    .product-card a:hover .product-image {
        transform: scale(1.1);
        filter: brightness(1.1);
    }

    .product-info {
        padding: 15px 12px;
    }
    .product-title a {
        color: #fff;
        font-weight: 600;
        text-decoration: none;
        font-size: 1.1em;
        display: block;
        margin-bottom: 10px;
        transition: color 0.3s;
    }
    .product-title a:hover {
        color: var(--color-primary);
    }

    .product-price {
        display: flex;
        gap: 10px;
        align-items: center;
        margin-bottom: 12px;
    }
    .price-old {
        color: #aaa;
        text-decoration: line-through;
        font-size: 1em;
    }
    .price-sale {
        font-size: 1.5em; 
        color: var(--color-primary); 
        font-weight: 800;
        text-shadow: 0 0 10px rgba(255, 65, 108, 0.7);
    }

    .btn-add-cart {
        display: inline-block;
        width: 100%;
        text-align: center;
        background-color: var(--color-secondary);
        color: var(--color-dark);
        font-weight: 600;
        padding: 10px 0;
        border-radius: 8px;
        border: none;
        cursor: pointer;
        transition: background 0.3s, transform 0.2s;
        font-size: 1em;
    }
    .btn-add-cart:hover {
        background: linear-gradient(90deg, #00e5e5, #00bcd4);
        transform: translateY(-2px);
        color: #000;
    }

    /* ============================
       RESPONSIVE
       ============================ */
    @media (max-width: 768px) {
        .sale-banner h1 {
            font-size: 2.5em;
        }
        .sale-banner p {
            font-size: 1.2em;
        }
        .countdown {
            font-size: 1.8em;
        }
    }
    @media (max-width: 480px) {
        .sale-banner h1 {
            font-size: 2em;
        }
        .sale-banner p {
            font-size: 1em;
        }
        .countdown {
            font-size: 1.4em;
        }
        .product-card .product-image {
            height: 200px;
        }
    }


    </style>
</head>
<body>
    <div class="sale-banner">
        <div class="container">
            <h1>SIÊU SALE CUỐI NĂM</h1>
            <p>GIẢM ĐẾN 50% TOÀN BỘ GAMING GEAR CAO CẤP</p>
            <div class="countdown">
                ⏳ Còn lại: 03 Ngày 05 Giờ 30 Phút
            </div>
        </div>
    </div>

    <main class="container">
        <h2 class="section-title" style="margin-top: 0;">SẢN PHẨM NỔI BẬT TRONG CHƯƠNG TRÌNH</h2>

        <?php if (!empty($sale_error)): ?>
            <div class="error-message"><?php echo $sale_error; ?></div>
        <?php elseif (empty($sale_products)): ?>
            <div class="alert-info" style="text-align: center; color: #ffc107; font-size: 1.2em; padding: 30px;">
                Hiện tại, chưa có sản phẩm nào được đưa vào chương trình Siêu Sale Cuối Năm.
            </div>
        <?php else: ?>
            <div class="products-grid">
                <?php foreach ($sale_products as $product): 
                    // Tính toán phần trăm giảm giá (nếu cần)
                    $discount_percent = round((($product['Price'] - $product['Discount_Price']) / $product['Price']) * 100);
                ?>
                    <div class="product-card">
                        <div class="sale-tag">SALE -<?php echo $discount_percent; ?>%</div> 
                        <a href="detail.php?id=<?php echo $product['Product_Id']; ?>">
                            <img src="<?php echo htmlspecialchars($product['Image_Path'] ?? 'images/default_product.jpg'); ?>" alt="<?php echo htmlspecialchars($product['Name']); ?>" class="product-image">
                        </a>
                        <div class="product-info">
                            <h3 class="product-title">
                                <a href="detail.php?id=<?php echo $product['Product_Id']; ?>">
                                    <?php echo htmlspecialchars($product['Name']); ?>
                                </a>
                            </h3>
                            <div class="product-price">
                                <span class="price-old"><?php echo number_format($product['Price'], 0, ',', '.'); ?>đ</span>
                                <span class="price-sale"><?php echo number_format($product['Discount_Price'], 0, ',', '.'); ?>đ</span>
                            </div>
                            <button class="btn-primary btn-add-cart">🛒 Thêm vào Giỏ</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
    
<?php
// Tải Footer (bao gồm cả floating-contact-bar)
include 'footer.php'; 
?>