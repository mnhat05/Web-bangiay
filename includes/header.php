<?php
$loggedInUser = current_user();
$styleVersion = substr(hash_file('sha256', __DIR__ . '/../assets/css/style.css'), 0, 16);
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Sneaker Hub - cửa hàng giày trực tuyến, phong cách và tiện lợi.">
  <title><?= e($pageTitle ?? 'Sneaker Hub | Website bán giày') ?></title>
  <link rel="icon" type="image/x-icon" href="favicon.ico?v=<?= e(substr(hash_file('sha256', __DIR__ . '/../favicon.ico'), 0, 12)) ?>" sizes="16x16 32x32 48x48 64x64 128x128">
  <link href="assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
  <link href="assets/css/style.css?v=<?= e($styleVersion) ?>" rel="stylesheet">
</head>
<body class="storefront" id="top">
<div class="shop-topbar"><div class="container d-flex justify-content-between align-items-center gap-2"><span>SNEAKER HUB · Phong cách cho mọi bước chân</span><a class="topbar-extra" href="<?= e(url('contact')) ?>">Hỗ trợ khách hàng ↗</a></div></div>
<nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top border-bottom shop-nav">
 <div class="container">
  <a class="navbar-brand fw-bold text-dark" href="<?= e(url('home')) ?>">SNEAKER<span class="brand-dot">HUB.</span></a>
  <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-label="Mở menu" aria-controls="mainNav" aria-expanded="false"><span class="navbar-toggler-icon"></span></button>
  <div class="collapse navbar-collapse" id="mainNav">
   <ul class="navbar-nav mx-auto gap-lg-3">
    <li class="nav-item"><a class="nav-link <?= $page==='home'?'active':'' ?>" href="<?= e(url('home')) ?>" <?= $page==='home'?'aria-current="page"':'' ?>>Trang chủ</a></li>
    <li class="nav-item"><a class="nav-link <?= $page==='products'?'active':'' ?>" href="<?= e(url('products')) ?>" <?= $page==='products'?'aria-current="page"':'' ?>>Sản phẩm</a></li>
    <li class="nav-item"><a class="nav-link <?= $page==='about'?'active':'' ?>" href="<?= e(url('about')) ?>" <?= $page==='about'?'aria-current="page"':'' ?>>Giới thiệu</a></li>
    <li class="nav-item"><a class="nav-link <?= $page==='contact'?'active':'' ?>" href="<?= e(url('contact')) ?>" <?= $page==='contact'?'aria-current="page"':'' ?>>Liên hệ</a></li>
   </ul>
   <form class="d-flex search-nav me-lg-3" action="index.php" method="get">
    <input type="hidden" name="page" value="products">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4 4"/></svg><input class="form-control form-control-sm" name="q" placeholder="Tìm giày..." value="<?= e($_GET['q'] ?? '') ?>" aria-label="Tìm sản phẩm">
   </form>
   <div class="d-flex align-items-center gap-3 mt-3 mt-lg-0">
    <?php if ($loggedInUser): ?>
      <a class="nav-icon" href="<?= e(url('wishlist')) ?>" aria-label="Yêu thích"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M20.8 8.6c0 4.3-8.8 9.6-8.8 9.6S3.2 12.9 3.2 8.6C3.2 4.1 8.5 3 12 7c3.5-4 8.8-2.9 8.8 1.6Z"/></svg></a>
      <a class="nav-icon" href="<?= e(url('cart')) ?>" aria-label="Giỏ hàng"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 4h2l2.2 12h12l2-9H6"/><circle cx="9" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg></a>
      <div class="dropdown">
       <button class="btn btn-sm btn-outline-dark dropdown-toggle" data-bs-toggle="dropdown"><?= e($loggedInUser['name']) ?></button>
       <ul class="dropdown-menu dropdown-menu-end">
        <li><a class="dropdown-item" href="<?= e(url('profile')) ?>">Thông tin cá nhân</a></li>
        <li><a class="dropdown-item" href="<?= e(url('orders')) ?>">Đơn hàng</a></li>
        <?php if (($loggedInUser['role'] ?? '') === 'admin'): ?><li><a class="dropdown-item" href="admin/index.php">Quản trị (Admin)</a></li><?php elseif (($loggedInUser['role'] ?? '') === 'staff'): ?><li><a class="dropdown-item" href="staff/index.php">Khu vực nhân viên</a></li><?php endif; ?>
        <li><hr class="dropdown-divider"></li><li><form method="post" action="<?= e(url('logout')) ?>" class="px-3 py-1"><?= csrf_field() ?><button class="btn btn-link dropdown-item p-0">Đăng xuất</button></form></li>
       </ul>
      </div>
    <?php else: ?>
      <a class="nav-icon" href="<?= e(url('cart')) ?>" aria-label="Giỏ hàng"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 4h2l2.2 12h12l2-9H6"/><circle cx="9" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg></a>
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
