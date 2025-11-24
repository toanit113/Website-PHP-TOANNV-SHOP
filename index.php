<?php
// === 1. LOGIC PHP & KẾT NỐI DB ===
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$page_title = 'Trang Chủ - TOANV STORE'; 

// Kết nối DB (Đảm bảo file này tồn tại và đúng thông tin)
include 'db_connect.php'; 

// --- Xử lý Categories cho Sidebar ---
$categories_sidebar = [];
$sql_cat_sidebar = "SELECT Category_Id, Name FROM Categories ORDER BY Category_Id ASC";
if (isset($conn) && $conn) {
    $result_cat = $conn->query($sql_cat_sidebar);
    if ($result_cat) {
        $categories_sidebar = $result_cat->fetch_all(MYSQLI_ASSOC);
    }
}

// --- 2. Lấy dữ liệu sản phẩm ---
$latest_products = [];
$bestselling_products = [];
$sale_products = []; // Sản phẩm cho Flash Sale

if (isset($conn) && $conn) {
    // A. Lấy 8 sản phẩm mới nhất
    $sql_latest = "SELECT Product_Id, Name, Price, Image_Path FROM Products ORDER BY Product_Id DESC LIMIT 8";
    $result_latest = $conn->query($sql_latest);
    if ($result_latest) $latest_products = $result_latest->fetch_all(MYSQLI_ASSOC);

    // B. Lấy 4 sản phẩm bán chạy
    $sql_bestsellers = "SELECT P.Product_Id, P.Name, P.Price, P.Image_Path, SUM(OD.Quantity) AS Total_Sold 
                        FROM Products P JOIN Order_Details OD ON P.Product_Id = OD.Product_Id
                        GROUP BY P.Product_Id ORDER BY Total_Sold DESC LIMIT 4";
    $result_bestsellers = $conn->query($sql_bestsellers);
    if ($result_bestsellers) $bestselling_products = $result_bestsellers->fetch_all(MYSQLI_ASSOC);
    
    // Fallback nếu chưa có best seller
    if (empty($bestselling_products)) {
        $sql_random = "SELECT Product_Id, Name, Price, Image_Path FROM Products ORDER BY RAND() LIMIT 4";
        $result_rand = $conn->query($sql_random);
        if ($result_rand) $bestselling_products = $result_rand->fetch_all(MYSQLI_ASSOC);
    }

    // C. Lấy sản phẩm cho Flash Sale (Random 4 sp)
    $sql_sale = "SELECT Product_Id, Name, Price, Image_Path FROM Products ORDER BY RAND() LIMIT 4";
    $result_sale = $conn->query($sql_sale);
    if ($result_sale) $sale_products = $result_sale->fetch_all(MYSQLI_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet"> 

    <style>
        /* === GLOBAL STYLES === */
        :root {
            --primary-color: #ff2e63;
            --primary-hover: #ff0f4b;
            --secondary-color: #08d9d6;
            --bg-dark: #121212;
            --bg-card: #1e1e1e;
            --text-white: #ffffff;
            --text-gray: #aaaaaa;
            --border-color: #333;
            --radius: 8px;
        }
        
        body { background-color: var(--bg-dark); color: #fff; font-family: 'Open Sans', sans-serif; margin: 0; }
        a { text-decoration: none; color: inherit; }
        
        .main-layout { display: flex; gap: 30px; margin-top: 30px; margin-bottom: 50px; max-width: 1200px; margin-left: auto; margin-right: auto; padding: 0 20px; }

        /* Sidebar Style */
        .sidebar-menu { width: 260px; flex-shrink: 0; background: var(--bg-card); border-radius: var(--radius); border: 1px solid var(--border-color); height: fit-content; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.3); }
        .sidebar-header { background: var(--primary-color); color: white; padding: 15px 20px; font-family: 'Poppins', sans-serif; font-weight: 700; font-size: 1.1em; text-transform: uppercase; letter-spacing: 1px; display: flex; align-items: center; gap: 10px; }
        .sidebar-list { list-style: none; padding: 0; margin: 0; }
        .sidebar-list li { border-bottom: 1px solid #2a2a2a; }
        .sidebar-list li:last-child { border-bottom: none; }
        .sidebar-list a { display: flex; align-items: center; justify-content: space-between; padding: 12px 20px; color: var(--text-gray); text-decoration: none; transition: all 0.2s; font-weight: 600; }
        .sidebar-list a:hover { background-color: #252525; color: var(--secondary-color); padding-left: 25px; }
        .sidebar-list a::after { content: '›'; font-size: 1.2em; }

        .main-content-area { flex-grow: 1; width: 100%; }

        /* Banner Slideshow */
        .hero-slider { position: relative; width: 100%; height: 400px; overflow: hidden; border-radius: var(--radius); box-shadow: 0 5px 20px rgba(0,0,0,0.5); margin-bottom: 30px; border: 1px solid var(--border-color); }
        .slide { position: absolute; width: 100%; height: 100%; opacity: 0; transition: opacity 1s ease-in-out; display: flex; }
        .slide.active { opacity: 1; z-index: 1; }
        .slide img { width: 100%; height: 100%; object-fit: cover; }
        .slider-btn { position: absolute; top: 50%; transform: translateY(-50%); background: rgba(0,0,0,0.5); color: white; border: none; padding: 10px 15px; cursor: pointer; z-index: 2; font-size: 1.2em; border-radius: 50%; }
        .prev-btn { left: 10px; }
        .next-btn { right: 10px; }

        /* === NEW: VOUCHER SECTION === */
        .voucher-container { display: flex; gap: 20px; margin-bottom: 40px; justify-content: space-between; flex-wrap: wrap; }
        .voucher-ticket { background: linear-gradient(135deg, #1e1e1e 0%, #252525 100%); border: 1px dashed var(--primary-color); border-radius: 12px; display: flex; flex: 1; min-width: 250px; position: relative; overflow: hidden; transition: transform 0.3s ease; box-shadow: 0 4px 10px rgba(0,0,0,0.3); }
        .voucher-ticket:hover { transform: translateY(-5px); border-style: solid; }
        .voucher-left { background-color: var(--primary-color); width: 30%; display: flex; align-items: center; justify-content: center; flex-direction: column; color: white; padding: 10px; border-right: 2px dashed #1e1e1e; }
        .voucher-right { padding: 15px; width: 70%; display: flex; flex-direction: column; justify-content: center; }
        .voucher-code { font-weight: 800; font-size: 1.2em; color: var(--secondary-color); margin-bottom: 5px; }
        .voucher-desc { font-size: 0.85em; color: #ccc; margin-bottom: 10px; }
        .btn-copy-code { background: transparent; border: 1px solid var(--text-gray); color: var(--text-white); padding: 5px 10px; border-radius: 4px; font-size: 0.8em; cursor: pointer; transition: 0.3s; width: fit-content; }
        .btn-copy-code:hover { background: var(--secondary-color); color: #000; border-color: var(--secondary-color); }

        /* === NEW: FLASH SALE SECTION === */
        .flash-sale-section { background: linear-gradient(to right, #2b0d12, #121212); border: 1px solid #ff2e63; border-radius: var(--radius); padding: 20px; margin-bottom: 50px; }
        .flash-header { display: flex; align-items: center; gap: 20px; margin-bottom: 20px; flex-wrap: wrap; justify-content: space-between; }
        .flash-title { font-size: 1.8em; font-weight: 800; color: #fff; text-transform: uppercase; font-style: italic; text-shadow: 0 0 10px rgba(255, 46, 99, 0.8); }
        .countdown-timer { display: flex; gap: 10px; font-family: 'Poppins', sans-serif; align-items: center; }
        .time-box { background: #000; color: #fff; padding: 5px 10px; border-radius: 4px; font-weight: bold; font-size: 1.1em; border: 1px solid #333; }
        .price-group { display: flex; align-items: baseline; gap: 10px; flex-wrap: wrap; }
        .price-old { text-decoration: line-through; color: #666; font-size: 0.9em; }
        .price-sale { color: #ff2e63; font-weight: 700; font-size: 1.2em; }
        .badge-sale { position: absolute; top: 10px; right: 10px; background-color: #ffe600; color: #000; font-weight: 800; padding: 5px 8px; border-radius: 4px; z-index: 3; font-size: 0.9em; box-shadow: 0 2px 5px rgba(0,0,0,0.5); }
        .sold-progress { background: #333; border-radius: 10px; height: 16px; width: 100%; margin-top: 10px; position: relative; overflow: hidden; }
        .sold-bar { background: linear-gradient(90deg, #ff2e63, #ff6b6b); height: 100%; border-radius: 10px; position: absolute; top: 0; left: 0; }
        .sold-text { position: absolute; width: 100%; text-align: center; font-size: 10px; line-height: 16px; color: white; font-weight: bold; z-index: 2; text-shadow: 0 1px 2px rgba(0,0,0,0.8); }

        /* Product Cards */
        .section-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 25px; border-bottom: 2px solid #2a2a2a; padding-bottom: 10px; }
        .section-title { color: var(--text-white); font-size: 1.5em; font-family: 'Poppins', sans-serif; font-weight: 700; text-transform: uppercase; margin: 0; }
        .product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 20px; }
        .product-card { background-color: var(--bg-card); border: 1px solid var(--border-color); border-radius: var(--radius); overflow: hidden; transition: 0.3s; display: flex; flex-direction: column; position: relative; }
        .product-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0, 0, 0, 0.5); border-color: var(--secondary-color); }
        .badge-hot, .badge-new { position: absolute; top: 10px; left: 10px; padding: 4px 10px; font-size: 0.75em; font-weight: bold; color: white; border-radius: 4px; z-index: 2; }
        .badge-hot { background-color: #ff4d4f; } .badge-new { background-color: #08d9d6; color: #000; }
        .product-img-wrap { width: 100%; height: 200px; overflow: hidden; background: #fff; display: flex; align-items: center; justify-content: center; }
        .product-img-wrap img { width: 100%; height: 100%; object-fit: contain; transition: transform 0.5s; }
        .product-card:hover .product-img-wrap img { transform: scale(1.1); }
        .product-info { padding: 15px; display: flex; flex-direction: column; flex-grow: 1; }
        .product-name { font-size: 1em; font-weight: 600; margin: 0 0 10px; line-height: 1.4; height: 42px; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
        .product-name a:hover { color: var(--primary-color); }
        .product-price { font-weight: 700; font-size: 1.1em; margin-bottom: 15px; display: block; }
        .price-hot { color: var(--primary-color); } .price-new { color: var(--secondary-color); }
        .btn-detail { margin-top: auto; display: block; background: transparent; color: var(--text-white); padding: 8px; text-align: center; border: 1px solid var(--border-color); border-radius: 4px; font-size: 0.9em; transition: 0.3s; text-transform: uppercase; font-weight: 600; }
        .btn-detail:hover { background-color: var(--primary-color); border-color: var(--primary-color); color: white; }

        /* Footer & Mobile */
        .main-footer { background-color: #0a0a0a; padding: 50px 0 20px; border-top: 1px solid #333; margin-top: 50px; }
        .footer-content { display: flex; gap: 30px; flex-wrap: wrap; max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        .footer-section { flex: 1; min-width: 250px; }
        .footer-section h3 { color: #fff; margin-bottom: 20px; border-bottom: 2px solid var(--primary-color); display: inline-block; padding-bottom: 5px; }
        .footer-bottom { text-align: center; border-top: 1px solid #222; padding-top: 20px; margin-top: 30px; color: #666; }
        .social-links a { display: inline-block; width: 35px; height: 35px; background: #333; color: #fff; text-align: center; line-height: 35px; border-radius: 50%; margin-right: 10px; }
        
        @media (max-width: 768px) {
            .main-layout { flex-direction: column; }
            .sidebar-menu { width: 100%; }
            .sidebar-list { display: none; }
            .sidebar-header::after { content: '▼'; margin-left: auto; }
            .sidebar-menu:hover .sidebar-list { display: block; }
            .voucher-container { flex-direction: column; }
        }
        
        /* Floating Contact */
        .floating-contact-bar { position: fixed; bottom: 20px; right: 20px; display: flex; flex-direction: column; gap: 10px; z-index: 1000; }
        .contact-item { width: 50px; height: 50px; border-radius: 50%; background: #333; display: flex; align-items: center; justify-content: center; text-decoration: none; color: white; font-size: 24px; transition: width 0.3s ease; overflow: hidden; position: relative; box-shadow: 0 4px 10px rgba(0,0,0,0.5); }
        .contact-item:hover { width: 150px; border-radius: 30px; }
        .hotline-btn:hover { background: #ff4d4f; }
        .messenger-btn:hover { background: #0084ff; }
        .contact-item .text { position: absolute; right: 15px; font-size: 14px; white-space: nowrap; opacity: 0; transition: opacity 0.3s; font-weight: bold; }
        .contact-item:hover .text { opacity: 1; }
        .contact-item .icon { position: absolute; left: 13px; }
    </style>
</head>
<body>

<?php 
// Include Header nếu bạn có file header.php, nếu không hãy comment dòng dưới
include 'header.php';
?>

    <main class="main-layout">
        
        <aside class="sidebar-menu">
            <div class="sidebar-header"><i class="fa-solid fa-bars"></i> DANH MỤC</div>
            <ul class="sidebar-list">
                <?php if (!empty($categories_sidebar)): foreach ($categories_sidebar as $cat): ?>
                    <li><a href="products.php?cat=<?php echo $cat['Category_Id']; ?>"><?php echo htmlspecialchars($cat['Name']); ?></a></li>
                <?php endforeach; else: ?>
                    <li style="padding:15px; color:#666;">Đang cập nhật...</li>
                <?php endif; ?>
            </ul>
        </aside>
        
        <div class="main-content-area">
            
            <section class="hero-slider">
                <div class="slide active"><a href="#" style="width:100%"><img src="images/anh1.jpg" alt="Banner 1"></a></div>
                <div class="slide"><a href="#" style="width:100%"><img src="images/anh2.jpg" alt="Banner 2"></a></div>
                <div class="slide"><a href="#" style="width:100%"><img src="images/anh3.jpg" alt="Banner 3"></a></div>
                <button class="slider-btn prev-btn" onclick="moveSlide(-1)">&#10094;</button>
                <button class="slider-btn next-btn" onclick="moveSlide(1)">&#10095;</button>
            </section>

            <div class="voucher-container">
                <div class="voucher-ticket">
                    <div class="voucher-left"><i class="fas fa-ticket-alt fa-2x"></i><span style="font-weight:bold; margin-top:5px;">TOANV</span></div>
                    <div class="voucher-right">
                        <div class="voucher-code">GIAM50K</div>
                        <div class="voucher-desc">Giảm 50k đơn từ 500k</div>
                        <button class="btn-copy-code" onclick="copyCode('GIAM50K')">Sao chép</button>
                    </div>
                </div>
                <div class="voucher-ticket">
                    <div class="voucher-left" style="background: var(--secondary-color); color:#000;"><i class="fas fa-shipping-fast fa-2x"></i><span style="font-weight:bold; margin-top:5px;">FREESHIP</span></div>
                    <div class="voucher-right">
                        <div class="voucher-code" style="color: var(--primary-color);">FSHIP20</div>
                        <div class="voucher-desc">Freeship tối đa 20k</div>
                        <button class="btn-copy-code" onclick="copyCode('FSHIP20')">Sao chép</button>
                    </div>
                </div>
                <div class="voucher-ticket">
                    <div class="voucher-left" style="background: #6610f2;"><i class="fas fa-gamepad fa-2x"></i><span style="font-weight:bold; margin-top:5px;">GEAR</span></div>
                    <div class="voucher-right">
                        <div class="voucher-code" style="color: #6610f2;">GEAR10</div>
                        <div class="voucher-desc">Giảm 10% Gear</div>
                        <button class="btn-copy-code" onclick="copyCode('GEAR10')">Sao chép</button>
                    </div>
                </div>
            </div>

            <section class="flash-sale-section">
                <div class="flash-header">
                    <div class="flash-title"><i class="fas fa-bolt" style="color: #ffe600;"></i> FLASH SALE</div>
                    <div class="countdown-timer" id="countdown">
                        Kết thúc sau: <span class="time-box" id="hours">02</span> : <span class="time-box" id="minutes">45</span> : <span class="time-box" id="seconds">10</span>
                    </div>
                </div>
                <div class="product-grid">
                    <?php if (!empty($sale_products)): foreach($sale_products as $product): 
                        // Logic giả lập giảm giá và số lượng bán
                        $original_price = $product['Price'];
                        $discount_percent = 20; 
                        $sale_price = $original_price * (1 - $discount_percent/100);
                        $sold_qty = rand(5, 50);
                        $total_qty = $sold_qty + rand(2, 20);
                        $percent_sold = ($sold_qty / $total_qty) * 100;
                    ?>
                        <div class="product-card" style="border-color: #ff2e63;">
                            <div class="badge badge-sale">-<?php echo $discount_percent; ?>%</div>
                            <div class="product-img-wrap">
                                <a href="detail.php?id=<?php echo $product['Product_Id']; ?>"><img src="<?php echo htmlspecialchars($product['Image_Path']); ?>" alt="<?php echo htmlspecialchars($product['Name']); ?>"></a>
                            </div>
                            <div class="product-info">
                                <h3 class="product-name"><a href="detail.php?id=<?php echo $product['Product_Id']; ?>"><?php echo htmlspecialchars($product['Name']); ?></a></h3>
                                <div class="price-group">
                                    <span class="price-sale"><?php echo number_format($sale_price, 0, ',', '.'); ?>đ</span>
                                    <span class="price-old"><?php echo number_format($original_price, 0, ',', '.'); ?>đ</span>
                                </div>
                                <div class="sold-progress">
                                    <div class="sold-bar" style="width: <?php echo $percent_sold; ?>%;"></div>
                                    <div class="sold-text">Đã bán <?php echo $sold_qty; ?></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </section>
            <section class="product-list-section bestseller">
                <div class="section-header">
                    <h2 class="section-title"><i class="fa-solid fa-fire" style="color: #ff4d4f;"></i> BÁN CHẠY NHẤT</h2>
                    <a href="products.php" style="color:#aaa; font-size:0.9em;">Xem tất cả &raquo;</a>
                </div>
                <div class="product-grid">
                    <?php if (!empty($bestselling_products)): foreach($bestselling_products as $product): ?>
                        <div class="product-card">
                            <div class="badge badge-hot">HOT</div>
                            <div class="product-img-wrap">
                                <a href="detail.php?id=<?php echo $product['Product_Id']; ?>"><img src="<?php echo htmlspecialchars($product['Image_Path']); ?>" alt="<?php echo htmlspecialchars($product['Name']); ?>"></a>
                            </div>
                            <div class="product-info">
                                <h3 class="product-name"><a href="detail.php?id=<?php echo $product['Product_Id']; ?>"><?php echo htmlspecialchars($product['Name']); ?></a></h3>
                                <span class="product-price price-hot"><?php echo number_format($product['Price'], 0, ',', '.'); ?> VNĐ</span>
                                <a href="detail.php?id=<?php echo $product['Product_Id']; ?>" class="btn-detail">Xem Chi Tiết</a>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </section>

            <div style="height: 50px;"></div>

            <section class="product-list-section latest">
                <div class="section-header">
                    <h2 class="section-title"><i class="fa-solid fa-bolt" style="color: #08d9d6;"></i> SẢN PHẨM MỚI</h2>
                    <a href="products.php" style="color:#aaa; font-size:0.9em;">Xem tất cả &raquo;</a>
                </div>
                <div class="product-grid">
                    <?php if (!empty($latest_products)): foreach($latest_products as $product): ?>
                        <div class="product-card">
                            <div class="badge badge-new">NEW</div>
                            <div class="product-img-wrap">
                                <a href="detail.php?id=<?php echo $product['Product_Id']; ?>"><img src="<?php echo htmlspecialchars($product['Image_Path']); ?>" alt="<?php echo htmlspecialchars($product['Name']); ?>"></a>
                            </div>
                            <div class="product-info">
                                <h3 class="product-name"><a href="detail.php?id=<?php echo $product['Product_Id']; ?>"><?php echo htmlspecialchars($product['Name']); ?></a></h3>
                                <span class="product-price price-new"><?php echo number_format($product['Price'], 0, ',', '.'); ?> VNĐ</span>
                                <a href="detail.php?id=<?php echo $product['Product_Id']; ?>" class="btn-detail">Xem Chi Tiết</a>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </section>
        </div>
    </main>
   <?php include 'footer.php'; ?>

    <script>
        // 1. Banner Slider Auto
        let slideIndex = 0;
        const slides = document.querySelectorAll(".slide");
        function showSlides() {
            if(slides.length === 0) return;
            slides.forEach(s => s.classList.remove("active"));
            slideIndex++;
            if (slideIndex > slides.length) { slideIndex = 1; }
            slides[slideIndex - 1].classList.add("active");
            setTimeout(showSlides, 3000); 
        }
        showSlides();
        function moveSlide(n) { alert("Chuyển slide!"); } // Đơn giản hóa

        // 2. Voucher Copy
        function copyCode(code) {
            navigator.clipboard.writeText(code).then(() => alert('Đã sao chép mã: ' + code));
        }

        // 3. Flash Sale Timer
        var countDownDate = new Date().getTime() + (2.5 * 60 * 60 * 1000); // +2.5 giờ
        var x = setInterval(function() {
            var now = new Date().getTime();
            var distance = countDownDate - now;
            var h = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            var m = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            var s = Math.floor((distance % (1000 * 60)) / 1000);
            if(document.getElementById("hours")) {
                document.getElementById("hours").innerText = h < 10 ? "0"+h : h;
                document.getElementById("minutes").innerText = m < 10 ? "0"+m : m;
                document.getElementById("seconds").innerText = s < 10 ? "0"+s : s;
            }
            if (distance < 0) { clearInterval(x); document.getElementById("countdown").innerHTML = "ĐÃ KẾT THÚC"; }
        }, 1000);
    </script>
</body>
</html>