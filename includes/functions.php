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

function buy_now_url(array $selection): string
{
    return url('checkout', ['mode' => 'buy-now', 'selection' => $selection['token']]);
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

function verify_csrf(?string $retryUrl = null): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        if ($retryUrl !== null) {
            set_flash('warning', 'Phiên đăng nhập đã hết hạn. Vui lòng nhập lại thông tin.');
            redirect($retryUrl);
        }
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

// Chỉ chuyển hướng đến các đường dẫn nội bộ đã định trước.
function role_home(string $role): string
{
    return match ($role) {
        'admin' => 'admin/index.php',
        'staff' => 'staff/index.php',
        default => url('home'),
    };
}

// Kiểm tra vai trò hiện tại trong CSDL, không chỉ dựa vào dữ liệu session cũ.
function require_management_role(string $role): array
{
    $user = current_user();
    if (!$user) {
        set_flash('warning', 'Vui lòng đăng nhập để truy cập khu vực quản lý.');
        redirect('../index.php?page=login&portal=' . $role);
    }
    $stmt = db()->prepare('SELECT id,name,email,role FROM users WHERE id=? LIMIT 1');
    $stmt->execute([(int)$user['id']]);
    $fresh = $stmt->fetch();
    if (!$fresh) {
        unset($_SESSION['user']);
        set_flash('warning', 'Tài khoản không còn tồn tại. Vui lòng đăng nhập lại.');
        redirect('../index.php?page=login&portal=' . $role);
    }
    $_SESSION['user'] = $fresh;
    if ($fresh['role'] !== $role) {
        http_response_code(403);
        $loginUrl = '../index.php?page=login&portal=' . $role;
        exit('Bạn không có quyền truy cập khu vực này. <a href="' . e($loginUrl) . '">Đăng nhập bằng tài khoản khác</a> · <a href="../index.php">Về cửa hàng</a>');
    }
    return $fresh;
}

function require_admin(): array
{
    return require_management_role('admin');
}

function require_staff(): array
{
    return require_management_role('staff');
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

function product_image_url(?string $url): string
{
    if (!$url) return 'assets/images/no-product-image.svg';
    static $sources = null;
    if ($sources === null) {
        $sources = [];
        $file = __DIR__ . '/../assets/images/product-sources.json';
        foreach (json_decode((string) file_get_contents($file), true) ?? [] as $entry) {
            $sources[$entry['url']] = $entry['slug'];
        }
    }
    if (isset($sources[$url])) {
        foreach (['jpg', 'png', 'webp'] as $ext) {
            $local = 'assets/images/products/' . $sources[$url] . '.' . $ext;
            if (is_file(__DIR__ . '/../' . $local)) return $local;
        }
    }
    return $url;
}

function product_image(array $product): string
{
    return product_image_url($product['image_url'] ?? null);
}
