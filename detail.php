<?php
// === 1. KHỞI TẠO & KẾT NỐI ===
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db_connect.php'; 

// Kiểm tra ID sản phẩm
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: index.php');
    exit();
}

$product_id = intval($_GET['id']);
$product = null;
$category = null;
$related_products = []; // Sản phẩm liên quan
$error_message = '';

// --- 2. XỬ LÝ THÊM VÀO GIỎ HÀNG ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $quantity = (int)($_POST['quantity'] ?? 1);
    
    if (!isset($_SESSION['cart'])) { $_SESSION['cart'] = []; }
    
    // Lấy thông tin mới nhất từ DB để check tồn kho
    $stmt_check = $conn->prepare("SELECT Product_Id, Name, Price, Sale_Price, Stock_Quantity, Image_Path FROM Products WHERE Product_Id = ?");
    $stmt_check->bind_param("i", $product_id);
    $stmt_check->execute();
    $res_check = $stmt_check->get_result();
    
    if ($res_check->num_rows > 0) {
        $p_data = $res_check->fetch_assoc();
        
        // Ưu tiên lấy giá Sale nếu có
        $final_price = ($p_data['Sale_Price'] > 0 && $p_data['Sale_Price'] < $p_data['Price']) ? $p_data['Sale_Price'] : $p_data['Price'];
        
        $current_qty_in_cart = $_SESSION['cart'][$product_id]['quantity'] ?? 0;
        
        if (($current_qty_in_cart + $quantity) > $p_data['Stock_Quantity']) {
            $error_message = "Số lượng yêu cầu vượt quá tồn kho (Còn lại: " . $p_data['Stock_Quantity'] . ").";
        } elseif ($p_data['Stock_Quantity'] <= 0) {
            $error_message = "Sản phẩm vừa hết hàng.";
        } else {
            // Thêm vào giỏ
            if (isset($_SESSION['cart'][$product_id])) {
                $_SESSION['cart'][$product_id]['quantity'] += $quantity;
            } else {
                $_SESSION['cart'][$product_id] = [
                    'id' => $p_data['Product_Id'],
                    'name' => $p_data['Name'],
                    'price' => $final_price,
                    'image' => $p_data['Image_Path'],
                    'quantity' => $quantity
                ];
            }
            header("Location: cart.php");
            exit();
        }
    }
    $stmt_check->close();
}

// --- 3. LẤY CHI TIẾT SẢN PHẨM ---
// Lưu ý: Đã thêm cột Sale_Price vào câu truy vấn
$sql_product = "SELECT P.*, C.Name as Category_Name 
                FROM Products P 
                LEFT JOIN Categories C ON P.Category_Id = C.Category_Id 
                WHERE P.Product_Id = ?";
$stmt = $conn->prepare($sql_product);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $product = $result->fetch_assoc();
    $page_title = $product['Name'];

    // --- 4. LẤY SẢN PHẨM LIÊN QUAN (Cùng danh mục, khác ID hiện tại) ---
    if ($product['Category_Id']) {
        $sql_related = "SELECT Product_Id, Name, Price, Sale_Price, Image_Path 
                        FROM Products 
                        WHERE Category_Id = ? AND Product_Id != ? 
                        LIMIT 4";
        $stmt_rel = $conn->prepare($sql_related);
        $stmt_rel->bind_param("ii", $product['Category_Id'], $product_id);
        $stmt_rel->execute();
        $related_products = $stmt_rel->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt_rel->close();
    }

} else {
    $page_title = "Không tìm thấy sản phẩm";
    $error_message = "Sản phẩm không tồn tại hoặc đã bị xóa.";
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - LOGO GAMING</title>
    
    <link rel="stylesheet" href="css/style.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet"> 

    <style>
        /* === DETAIL PAGE STYLES === */
        body { background-color: #121212; color: #e0e0e0; font-family: 'Open Sans', sans-serif; }
        .container-detail { max-width: 1200px; margin: 30px auto; padding: 0 15px; }
        
        /* Breadcrumb */
        .breadcrumb { margin-bottom: 20px; color: #777; font-size: 0.9em; }
        .breadcrumb a { color: #aaa; text-decoration: none; transition: 0.2s; }
        .breadcrumb a:hover { color: #ff2e63; }
        .breadcrumb span { color: #ff2e63; font-weight: bold; }

        /* Product Layout */
        .product-wrapper { display: flex; gap: 40px; background: #1e1e1e; padding: 30px; border-radius: 8px; border: 1px solid #333; margin-bottom: 40px; }
        
        /* Left: Image */
        .product-gallery { flex: 1; max-width: 500px; position: relative; }
        .main-image { width: 100%; border-radius: 8px; border: 1px solid #444; object-fit: cover; transition: transform 0.3s; }
        .main-image:hover { transform: scale(1.02); }
        .badge-sale { position: absolute; top: 15px; left: 15px; background: #ff2e63; color: white; padding: 5px 10px; border-radius: 4px; font-weight: bold; font-family: 'Poppins', sans-serif; box-shadow: 0 4px 10px rgba(255,46,99,0.4); }

        /* Right: Info */
        .product-info { flex: 1; display: flex; flex-direction: column; }
        .product-title { font-family: 'Poppins', sans-serif; font-size: 2em; font-weight: 700; color: #fff; margin-bottom: 10px; line-height: 1.3; }
        .product-meta { color: #888; font-size: 0.9em; margin-bottom: 20px; border-bottom: 1px solid #333; padding-bottom: 15px; }
        .product-meta span { color: #08d9d6; font-weight: 600; }

        .price-box { margin-bottom: 25px; display: flex; align-items: baseline; gap: 15px; }
        .current-price { font-size: 2em; font-weight: 800; color: #ff2e63; font-family: 'Poppins', sans-serif; }
        .old-price { font-size: 1.2em; text-decoration: line-through; color: #666; }

        .stock-status { margin-bottom: 20px; font-weight: 600; display: flex; align-items: center; gap: 10px; }
        .in-stock { color: #28a745; }
        .out-stock { color: #dc3545; }

        /* Form Actions */
        .action-area { display: flex; gap: 15px; align-items: center; margin-bottom: 30px; }
        .qty-input { width: 70px; padding: 12px; background: #121212; border: 1px solid #444; color: white; border-radius: 4px; text-align: center; font-weight: bold; font-size: 1.1em; }
        .btn-add-cart { flex: 1; background: #ff2e63; color: white; border: none; padding: 15px; border-radius: 6px; font-weight: 700; font-family: 'Poppins', sans-serif; text-transform: uppercase; cursor: pointer; transition: 0.3s; font-size: 1.1em; display: flex; align-items: center; justify-content: center; gap: 10px; }
        .btn-add-cart:hover { background: #ff0f4b; box-shadow: 0 0 15px rgba(255,46,99,0.4); }
        .btn-add-cart:disabled { background: #555; cursor: not-allowed; box-shadow: none; }

        .product-desc { background: #121212; padding: 20px; border-radius: 6px; border: 1px solid #333; color: #ccc; line-height: 1.6; }
        .desc-title { font-size: 1.2em; color: #fff; margin-bottom: 10px; font-weight: bold; border-left: 4px solid #08d9d6; padding-left: 10px; }

        /* Related Products */
        .related-section { margin-top: 50px; }
        .section-header { font-family: 'Poppins', sans-serif; font-size: 1.5em; font-weight: 700; color: #fff; margin-bottom: 25px; border-bottom: 1px solid #333; padding-bottom: 10px; }
        .related-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 20px; }
        .r-card { background: #1e1e1e; border: 1px solid #333; border-radius: 8px; overflow: hidden; transition: 0.3s; }
        .r-card:hover { transform: translateY(-5px); border-color: #ff2e63; }
        .r-img { width: 100%; height: 180px; object-fit: contain; background: #fff; }
        .r-info { padding: 15px; }
        .r-name { font-weight: 600; color: #fff; margin-bottom: 5px; display: block; text-decoration: none; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .r-price { color: #ff2e63; font-weight: bold; }

        @media (max-width: 768px) {
            .product-wrapper { flex-direction: column; }
            .product-gallery { max-width: 100%; }
        }
    </style>
</head>
<body>

    <?php include 'header.php'; ?>

    <main class="container-detail">
        <?php if ($product): 
            // Tính toán giá Sale và Badge
            $is_sale = ($product['Sale_Price'] > 0 && $product['Sale_Price'] < $product['Price']);
            $display_price = $is_sale ? $product['Sale_Price'] : $product['Price'];
            if($is_sale) {
                $percent = round((($product['Price'] - $product['Sale_Price']) / $product['Price']) * 100);
            }
        ?>

        <div class="breadcrumb">
            <a href="index.php"><i class="fas fa-home"></i> Trang chủ</a> / 
            <a href="products.php?cat=<?php echo $product['Category_Id']; ?>"><?php echo htmlspecialchars($product['Category_Name'] ?? 'Sản phẩm'); ?></a> / 
            <span><?php echo htmlspecialchars($product['Name']); ?></span>
        </div>

        <?php if($error_message): ?>
            <div style="background:#dc3545; color:white; padding:15px; border-radius:6px; margin-bottom:20px;">
                <i class="fas fa-exclamation-triangle"></i> <?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <div class="product-wrapper">
            <div class="product-gallery">
                <?php if($is_sale): ?>
                    <div class="badge-sale">-<?php echo $percent; ?>%</div>
                <?php endif; ?>
                <img src="<?php echo htmlspecialchars($product['Image_Path'] ?? 'images/no-image.png'); ?>" alt="<?php echo htmlspecialchars($product['Name']); ?>" class="main-image">
            </div>

            <div class="product-info">
                <h1 class="product-title"><?php echo htmlspecialchars($product['Name']); ?></h1>
                
                <div class="product-meta">
                    Danh mục: <span><?php echo htmlspecialchars($product['Category_Name'] ?? 'Chưa phân loại'); ?></span> | 
                    Mã SP: <span>#<?php echo $product['Product_Id']; ?></span>
                </div>

                <div class="price-box">
                    <span class="current-price"><?php echo number_format($display_price, 0, ',', '.'); ?>₫</span>
                    <?php if($is_sale): ?>
                        <span class="old-price"><?php echo number_format($product['Price'], 0, ',', '.'); ?>₫</span>
                    <?php endif; ?>
                </div>

                <div class="stock-status">
                    <?php if ($product['Stock_Quantity'] > 0): ?>
                        <span class="in-stock"><i class="fas fa-check-circle"></i> Còn hàng (<?php echo $product['Stock_Quantity']; ?> sản phẩm)</span>
                    <?php else: ?>
                        <span class="out-stock"><i class="fas fa-times-circle"></i> Hết hàng</span>
                    <?php endif; ?>
                </div>

                <form action="detail.php?id=<?php echo $product_id; ?>" method="POST" class="action-area">
                    <input type="number" name="quantity" class="qty-input" value="1" min="1" max="<?php echo $product['Stock_Quantity']; ?>" <?php echo ($product['Stock_Quantity'] <= 0 ? 'disabled' : ''); ?>>
                    
                    <button type="submit" name="add_to_cart" class="btn-add-cart" <?php echo ($product['Stock_Quantity'] <= 0 ? 'disabled' : ''); ?>>
                        <i class="fas fa-cart-plus"></i> 
                        <?php echo ($product['Stock_Quantity'] > 0 ? 'Thêm vào giỏ' : 'Tạm hết hàng'); ?>
                    </button>
                </form>

                <div class="product-desc">
                    <div class="desc-title">Mô tả sản phẩm</div>
                    <p><?php echo nl2br(htmlspecialchars($product['Description'] ?? 'Đang cập nhật mô tả...')); ?></p>
                </div>
            </div>
        </div>

        <?php if (!empty($related_products)): ?>
        <div class="related-section">
            <h2 class="section-header">SẢN PHẨM LIÊN QUAN</h2>
            <div class="related-grid">
                <?php foreach($related_products as $rel): 
                     $rel_is_sale = ($rel['Sale_Price'] > 0 && $rel['Sale_Price'] < $rel['Price']);
                     $rel_price = $rel_is_sale ? $rel['Sale_Price'] : $rel['Price'];
                ?>
                    <div class="r-card">
                        <a href="detail.php?id=<?php echo $rel['Product_Id']; ?>">
                            <img src="<?php echo htmlspecialchars($rel['Image_Path']); ?>" class="r-img" alt="Rel">
                        </a>
                        <div class="r-info">
                            <a href="detail.php?id=<?php echo $rel['Product_Id']; ?>" class="r-name"><?php echo htmlspecialchars($rel['Name']); ?></a>
                            <div class="r-price"><?php echo number_format($rel_price, 0, ',', '.'); ?>₫</div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php else: ?>
            <div style="text-align:center; padding:50px;">
                <h2><?php echo $error_message; ?></h2>
                <a href="index.php" style="color:#ff2e63;">Quay lại trang chủ</a>
            </div>
        <?php endif; ?>
    </main>

    <?php include 'footer.php'; ?>

</body>
</html>