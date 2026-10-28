<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

// Mã hóa dữ liệu trước khi in ra HTML để chống XSS.
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $page, array $params = []): string
{
    return 'index.php?' . http_build_query(['page' => $page] + $params);
}

function money(int|float|string $amount): string
{
    return number_format((float) $amount, 0, ',', '.') . '₫';
}

function redirect(string $location): never
{
    if (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Location: ' . $location);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit('Yêu cầu không hợp lệ hoặc đã hết phiên. Vui lòng tải lại trang.');
    }
}

function current_user(): ?array
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        set_flash('warning', 'Vui lòng đăng nhập để tiếp tục.');
        redirect(url('login'));
    }
    return $user;
}

function require_admin(): array
{
    $user = current_user();
    if (!$user) {
        set_flash('warning', 'Vui lòng đăng nhập để truy cập khu vực quản trị.');
        redirect('../index.php?page=login');
    }
    if (($user['role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('Bạn không có quyền truy cập khu vực này.');
    }
    return $user;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($flash) ? $flash : null;
}

function effective_price(array $product): float
{
    return isset($product['sale_price']) && $product['sale_price'] !== null
        ? (float) $product['sale_price']
        : (float) $product['price'];
}

function product_image(array $product): string
{
    return (string) ($product['image_url'] ?? 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=900&q=85');
}
