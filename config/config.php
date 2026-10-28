<?php
declare(strict_types=1);

// Cấu hình kết nối MySQL và đường dẫn gốc của ứng dụng.
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'sneaker_store');
define('DB_USER', 'root');
define('DB_PASS', '');
define('BASE_URL', '');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

date_default_timezone_set('Asia/Ho_Chi_Minh');
