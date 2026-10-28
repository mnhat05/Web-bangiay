<?php $loggedInUser = current_user(); ?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Sneaker Hub - giày thể thao chính hãng, phong cách và năng động.">
  <title><?= e($pageTitle ?? 'Sneaker Hub | Giày thể thao') ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top border-bottom">
 <div class="container">
  <a class="navbar-brand fw-bold text-dark" href="<?= e(url('home')) ?>">SNEAKER<span class="brand-dot">HUB.</span></a>
  <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-label="Mở menu"><span class="navbar-toggler-icon"></span></button>
  <div class="collapse navbar-collapse" id="mainNav">
   <ul class="navbar-nav mx-auto gap-lg-3">
    <li class="nav-item"><a class="nav-link" href="<?= e(url('home')) ?>">Trang chủ</a></li>
    <li class="nav-item"><a class="nav-link" href="<?= e(url('products')) ?>">Sản phẩm</a></li>
    <li class="nav-item"><a class="nav-link" href="<?= e(url('about')) ?>">Giới thiệu</a></li>
    <li class="nav-item"><a class="nav-link" href="<?= e(url('contact')) ?>">Liên hệ</a></li>
   </ul>
   <form class="d-flex search-nav me-lg-3" action="index.php" method="get">
    <input type="hidden" name="page" value="products">
    <input class="form-control form-control-sm" name="q" placeholder="Tìm giày..." value="<?= e($_GET['q'] ?? '') ?>" aria-label="Tìm sản phẩm">
   </form>
   <div class="d-flex align-items-center gap-3 mt-3 mt-lg-0">
    <?php if ($loggedInUser): ?>
      <a class="nav-icon" href="<?= e(url('wishlist')) ?>" aria-label="Yêu thích">♡</a>
      <a class="nav-icon" href="<?= e(url('cart')) ?>" aria-label="Giỏ hàng">🛒</a>
      <div class="dropdown">
       <button class="btn btn-sm btn-outline-dark dropdown-toggle" data-bs-toggle="dropdown"><?= e($loggedInUser['name']) ?></button>
       <ul class="dropdown-menu dropdown-menu-end">
        <li><a class="dropdown-item" href="<?= e(url('profile')) ?>">Thông tin cá nhân</a></li>
        <li><a class="dropdown-item" href="<?= e(url('orders')) ?>">Đơn hàng</a></li>
        <?php if (($loggedInUser['role'] ?? '') === 'admin'): ?><li><a class="dropdown-item" href="admin/index.php">Quản trị</a></li><?php endif; ?>
        <li><hr class="dropdown-divider"></li><li><form method="post" action="<?= e(url('logout')) ?>" class="px-3 py-1"><?= csrf_field() ?><button class="btn btn-link dropdown-item p-0">Đăng xuất</button></form></li>
       </ul>
      </div>
    <?php else: ?>
      <a class="nav-icon" href="<?= e(url('cart')) ?>" aria-label="Giỏ hàng">🛒</a>
      <a class="btn btn-dark btn-sm px-3" href="<?= e(url('login')) ?>">Đăng nhập</a>
    <?php endif; ?>
   </div>
  </div>
 </div>
</nav>
<main>
<?php if ($flash = take_flash()): ?>
<div class="container pt-3"><div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert"><?= e($flash['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button></div></div>
<?php endif; ?>
