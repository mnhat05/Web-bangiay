<?php
declare(strict_types=1);
ob_start();
require_once __DIR__ . '/includes/functions.php';

$page = (string) ($_GET['page'] ?? 'home');
$routes = [
    'home' => 'home.php', 'products' => 'products.php', 'product' => 'product.php',
    'login' => 'auth.php', 'register' => 'auth.php', 'logout' => 'auth.php',
    'profile' => 'account.php', 'cart' => 'cart.php', 'checkout' => 'checkout.php',
    'orders' => 'orders.php', 'order' => 'orders.php', 'wishlist' => 'wishlist.php',
    'contact' => 'contact.php', 'about' => 'about.php',
];
if (!isset($routes[$page])) {
    http_response_code(404);
    $page = 'home';
}
$pageTitle = [
    'home' => 'Sneaker Hub | Website bán giày',
    'products' => 'Sản phẩm | Sneaker Hub',
    'login' => 'Đăng nhập | Sneaker Hub',
    'register' => 'Đăng ký | Sneaker Hub',
][$page] ?? 'Sneaker Hub | Website bán giày';
$routeFile = __DIR__ . '/pages/' . $routes[$page];
require __DIR__ . '/includes/header.php';
require $routeFile;
require __DIR__ . '/includes/footer.php';
