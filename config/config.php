<?php
declare(strict_types=1);

// Cấu hình kết nối MySQL và đường dẫn gốc của ứng dụng.
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'sneaker_store');
define('DB_USER', 'root');
define('DB_PASS', '');
define('BASE_URL', '');
define('SHOP_HOTLINE', '0335357120');
define('SHOP_EMAIL', 'hello@sneakerhub.local');
define('SHOP_ADDRESS', 'Bùi Thị Xuân, Phường 1, Tỉnh Trà Vinh');

if (session_status() !== PHP_SESSION_ACTIVE) {
    // Tách phiên Sneaker Hub khỏi các ứng dụng PHP khác trên localhost.
    session_name('SneakerHubSession');
    session_start();
}

date_default_timezone_set('Asia/Ho_Chi_Minh');
