// config.php
// Định nghĩa đường dẫn gốc tuyệt đối của dự án
define('ROOT_PATH', $_SERVER['DOCUMENT_ROOT'] . '/website_gaming_db/');
// Trong index.php, admin/product_list.php, cart.php, v.v.
require_once 'config.php'; // Đảm bảo gọi file config trước tiên
require_once ROOT_PATH . 'includes/header.php';