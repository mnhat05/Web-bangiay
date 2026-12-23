<?php
// Template nội bộ, dùng chung cho khu vực quản trị và nhân viên.
if (!isset($pdo, $tab) || $tab !== 'orders' || (!isset($admin) && !isset($employee))) {
    http_response_code(403);
    exit;
}
$status = order_status_labels();
$search = trim((string)($_GET['q'] ?? ''));
$statusFilter = (string)($_GET['status'] ?? '');
$dateFilter = ($_GET['date'] ?? '') === 'today' ? 'today' : '';
$customerId = filter_var($_GET['customer_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
$where = [];
$params = [];
if ($search !== '') {
    $where[] = '(order_code LIKE ? OR customer_name LIKE ? OR customer_phone LIKE ? OR customer_email LIKE ?)';
    $pattern = '%' . $search . '%';
    array_push($params, $pattern, $pattern, $pattern, $pattern);
}
if (isset($status[$statusFilter])) {
    $where[] = 'status=?';
    $params[] = $statusFilter;
} else $statusFilter = '';
if ($dateFilter !== '') $where[] = 'created_at >= CURRENT_DATE AND created_at < CURRENT_DATE + INTERVAL 1 DAY';
if ($customerId) {
    $where[] = 'user_id=?';
    $params[] = $customerId;
}
$filterSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$stmt = $pdo->prepare('SELECT COUNT(*) FROM orders' . $filterSql);
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();
$perPage = 20;
$pageCount = max(1, (int)ceil($total / $perPage));
$pageNo = min($pageCount, max(1, (int)($_GET['p'] ?? 1)));
$offset = ($pageNo - 1) * $perPage;
$stmt = $pdo->prepare('SELECT * FROM orders' . $filterSql . " ORDER BY created_at DESC,id DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$rows = $stmt->fetchAll();
$listParams = array_filter(['tab' => 'orders', 'q' => $search, 'status' => $statusFilter, 'date' => $dateFilter, 'customer_id' => $customerId, 'p' => $pageNo], fn($value) => $value !== '' && $value !== null);
$listUrl = '?' . http_build_query($listParams);
$selected = null;
$lines = [];
if (isset($_GET['id'])) {
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE id=?');
    $stmt->execute([(int)$_GET['id']]);
    $selected = $stmt->fetch();
    if ($selected) {
        $stmt = $pdo->prepare('SELECT * FROM order_details WHERE order_id=? ORDER BY id');
        $stmt->execute([$selected['id']]);
        $lines = $stmt->fetchAll();
    }
}
?>
<div class="management-title"><div><h1 class="h3 fw-bold mb-1">Quản lý đơn hàng</h1><p class="text-secondary mb-0">Tra cứu và cập nhật tiến độ giao hàng.</p></div><span class="text-secondary small"><?= $total ?> đơn hàng</span></div>
<?php if (isset($_GET['id']) && !$selected): ?><div class="alert alert-warning">Không tìm thấy đơn hàng.</div><?php endif; ?>
<?php if ($selected): ?>
  <div class="card mb-3"><div class="card-body">
    <div class="d-flex justify-content-between align-items-start gap-2 mb-3"><div><h5 class="fw-bold mb-2">Chi tiết đơn <?= e($selected['order_code']) ?></h5><span class="status-pill status-<?= e($selected['status']) ?>"><?= e($status[$selected['status']] ?? $selected['status']) ?></span></div><a href="<?= e($listUrl) ?>" class="btn btn-sm btn-outline-secondary">Đóng</a></div>
    <div class="row g-3 mb-3">
      <div class="col-md-6"><span class="text-secondary small">Người nhận</span><p class="mb-1 fw-semibold"><?= e($selected['customer_name']) ?> · <?= e($selected['customer_phone']) ?></p><p class="mb-0"><?= e($selected['customer_email']) ?><br><?= e($selected['shipping_address']) ?></p></div>
      <div class="col-md-6"><span class="text-secondary small">Thanh toán</span><p class="mb-1 fw-semibold"><?= e($selected['payment_method'] === 'cod' ? 'COD' : 'Chuyển khoản') ?></p><span class="text-secondary small">Ngày đặt: <?= e($selected['created_at']) ?></span><?php if ($selected['note']): ?><p class="mb-0 mt-2">Ghi chú: <?= e($selected['note']) ?></p><?php endif; ?></div>
    </div>
    <?php foreach ($lines as $line): ?><div class="d-flex justify-content-between gap-3 border-bottom py-2"><span><?= e($line['product_name']) ?> · Size <?= e($line['size']) ?> / <?= e($line['color']) ?> × <?= (int)$line['quantity'] ?></span><span><?= e(money((float)$line['unit_price'] * (int)$line['quantity'])) ?></span></div><?php endforeach; ?>
    <div class="text-end mt-3">Giảm giá: <?= e(money($selected['discount'])) ?><br><strong>Tổng: <?= e(money($selected['total'])) ?></strong></div>
  </div></div>
<?php endif; ?>
<form method="get" class="card management-filter mb-3">
  <input type="hidden" name="tab" value="orders">
  <?php if ($customerId): ?><input type="hidden" name="customer_id" value="<?= $customerId ?>"><p class="small text-secondary mb-2">Đang hiển thị đơn hàng của khách hàng đã chọn.</p><?php endif; ?>
  <div class="row g-2 align-items-end">
    <div class="col-lg-5"><label class="form-label" for="order-search">Tìm đơn hàng</label><input class="form-control" id="order-search" name="q" value="<?= e($search) ?>" placeholder="Mã đơn, tên, số điện thoại, email"></div>
    <div class="col-sm-5 col-lg-3"><label class="form-label" for="order-status-filter">Trạng thái</label><select class="form-select" id="order-status-filter" name="status"><option value="">Tất cả trạng thái</option><?php foreach ($status as $key => $label): ?><option value="<?= e($key) ?>" <?= $key === $statusFilter ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
    <div class="col-sm-4 col-lg-2"><label class="form-label" for="order-date">Thời gian</label><select class="form-select" id="order-date" name="date"><option value="">Tất cả</option><option value="today" <?= $dateFilter ? 'selected' : '' ?>>Hôm nay</option></select></div>
    <div class="col"><button class="btn btn-dark w-100">Lọc</button></div>
    <div class="col"><a class="btn btn-outline-dark w-100" href="?tab=orders">Xóa lọc</a></div>
  </div>
</form>
<div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table management-orders-table align-middle mb-0">
  <thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Ngày đặt</th><th>Tổng</th><th>Trạng thái</th><th>Cập nhật</th></tr></thead><tbody>
  <?php if (!$rows): ?><tr><td colspan="6" class="text-center text-secondary py-4">Không tìm thấy đơn hàng phù hợp.</td></tr><?php endif; ?>
  <?php foreach ($rows as $row): ?>
    <tr><td><a href="<?= e('?' . http_build_query($listParams + ['id' => $row['id']])) ?>"><?= e($row['order_code']) ?></a></td>
      <td><?= e($row['customer_name']) ?><small class="d-block"><?= e($row['customer_phone']) ?></small></td><td><?= e($row['created_at']) ?></td><td><?= e(money($row['total'])) ?></td>
      <td><span class="status-pill status-<?= e($row['status']) ?>"><?= e($status[$row['status']] ?? $row['status']) ?></span></td>
      <td><?php if ($row['status'] !== 'cancelled'): ?><form method="post" class="order-status-form"><?= csrf_field() ?><input type="hidden" name="action" value="order_status"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><select class="form-select form-select-sm order-status-select" name="status" aria-label="Trạng thái đơn <?= e($row['order_code']) ?>"><?php foreach ($status as $key => $label): ?><option value="<?= e($key) ?>" <?= $row['status'] === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select><button class="btn btn-sm btn-dark order-status-save">Lưu</button></form><?php endif; ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div></div>
<?php if ($pageCount > 1): ?>
  <nav class="management-pagination" aria-label="Trang đơn hàng">
    <a class="btn btn-sm btn-outline-dark <?= $pageNo === 1 ? 'disabled' : '' ?>" href="<?= e('?' . http_build_query(array_replace($listParams, ['p' => max(1, $pageNo - 1)]))) ?>">← Trước</a>
    <span>Trang <?= $pageNo ?> / <?= $pageCount ?></span>
    <a class="btn btn-sm btn-outline-dark <?= $pageNo === $pageCount ? 'disabled' : '' ?>" href="<?= e('?' . http_build_query(array_replace($listParams, ['p' => min($pageCount, $pageNo + 1)]))) ?>">Sau →</a>
  </nav>
<?php endif; ?>
