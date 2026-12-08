<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
$employee = require_staff();
require_once __DIR__ . '/../includes/order-management.php';
$pdo = db();
$tab = (string)($_GET['tab'] ?? 'orders');
if ($tab !== 'orders') { http_response_code(403); exit('Nhân viên chỉ có quyền quản lý đơn hàng.'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (($_POST['action'] ?? '') !== 'order_status') { http_response_code(403); exit('Thao tác không thuộc quyền nhân viên.'); }
    try {
        update_managed_order_status($pdo, (int)($_POST['id'] ?? 0), (string)($_POST['status'] ?? ''));
        set_flash('success', 'Đã cập nhật trạng thái đơn hàng.');
    } catch (Throwable $error) {
        if ($error instanceof PDOException) { error_log($error->getMessage()); set_flash('danger','Không thể cập nhật đơn hàng.'); }
        else set_flash('danger', $error->getMessage());
    }
    redirect('index.php?tab=orders');
}
?><!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Nhân viên | Sneaker Hub</title><link href="../assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet"><link href="../assets/css/style.css?v=product-info-1" rel="stylesheet"></head><body class="management bg-light">
<nav class="navbar navbar-dark bg-dark"><div class="container-fluid px-lg-4"><a class="navbar-brand fw-bold" href="index.php">SNEAKER HUB · NHÂN VIÊN</a><div class="d-flex flex-wrap gap-2"><a class="btn btn-sm btn-outline-light" href="../index.php?page=profile">Tài khoản</a><a class="btn btn-sm btn-outline-light" href="../index.php">Xem cửa hàng</a><form method="post" action="../index.php?page=logout"><?= csrf_field() ?><button class="btn btn-sm btn-light">Đăng xuất</button></form></div></div></nav>
<div class="container-fluid px-lg-4 py-4 management-shell"><div class="row g-4"><aside class="col-lg-2"><div class="list-group shadow-sm"><a class="list-group-item list-group-item-action active" href="?tab=orders">Đơn hàng</a></div></aside><main class="col-lg-10"><div class="management-user"><div><div class="management-kicker">Nhân viên</div><strong>Xin chào, <?= e($employee['name']) ?></strong></div><span class="status-pill status-completed">Đang đăng nhập</span></div>
<p class="text-secondary">Xin chào, <?= e($employee['name']) ?>. Bạn có quyền xem và xử lý đơn hàng.</p>
<?php if($flash=take_flash()): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
<?php require __DIR__ . '/../includes/managed-orders-view.php'; ?>
</main></div></div><script src="../assets/vendor/bootstrap/bootstrap.bundle.min.js"></script><script src="../assets/js/app.js"></script></body></html>
