<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
$employee = require_staff();
require_once __DIR__ . '/../includes/order-management.php';
$pdo = db();

$tabs = ['dashboard' => 'Tổng quan', 'orders' => 'Đơn hàng', 'products' => 'Sản phẩm & tồn kho', 'customers' => 'Khách hàng'];
$tab = (string)($_GET['tab'] ?? 'dashboard');
if (!isset($tabs[$tab])) {
    http_response_code(403);
    exit('Chức năng này không thuộc quyền nhân viên.');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    if (!(($tab === 'orders' && $action === 'order_status') || ($tab === 'products' && $action === 'stock_update'))) {
        http_response_code(403);
        exit('Thao tác không thuộc quyền nhân viên.');
    }
    verify_csrf();
    try {
        if ($action === 'order_status') {
            update_managed_order_status($pdo, (int)($_POST['id'] ?? 0), (string)($_POST['status'] ?? ''));
            set_flash('success', 'Đã cập nhật trạng thái đơn hàng.');
        } else {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
            $range = ['options' => ['min_range' => 0, 'max_range' => 4294967295]];
            $stock = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT, $range);
            $expected = filter_var($_POST['expected_stock'] ?? null, FILTER_VALIDATE_INT, $range);
            if (!$id || $stock === false || $expected === false) throw new RuntimeException('Số lượng tồn kho không hợp lệ.');
            if ($stock === $expected) throw new RuntimeException('Số lượng tồn kho chưa thay đổi.');
            // Chỉ cập nhật số lượng của biến thể đang bán và tránh ghi đè tồn kho khi vừa có đơn hàng.
            $stmt = $pdo->prepare('UPDATE product_variants v JOIN products p ON p.id=v.product_id SET v.stock=? WHERE v.id=? AND p.is_active=1 AND v.stock=?');
            $stmt->execute([$stock, $id, $expected]);
            if ($stmt->rowCount() !== 1) throw new RuntimeException('Tồn kho hoặc trạng thái sản phẩm vừa thay đổi. Vui lòng kiểm tra lại.');
            set_flash('success', 'Đã cập nhật tồn kho.');
        }
    } catch (Throwable $error) {
        if ($error instanceof PDOException) {
            error_log($error->getMessage());
            set_flash('danger', 'Không thể lưu thay đổi. Vui lòng thử lại.');
        } else set_flash('danger', $error->getMessage());
    }
    $filters = array_intersect_key($_GET, array_flip(['q', 'status', 'date', 'stock', 'p', 'id', 'customer_id']));
    redirect('index.php?' . http_build_query(['tab' => $tab] + $filters));
}

function staff_page(PDO $pdo, string $select, string $from, array $params, string $orderBy): array
{
    $stmt = $pdo->prepare('SELECT COUNT(*) ' . $from);
    $stmt->execute($params);
    $total = (int)$stmt->fetchColumn();
    $perPage = 25;
    $pageCount = max(1, (int)ceil($total / $perPage));
    $pageNo = min($pageCount, max(1, (int)($_GET['p'] ?? 1)));
    $offset = ($pageNo - 1) * $perPage;
    $stmt = $pdo->prepare($select . ' ' . $from . ' ORDER BY ' . $orderBy . " LIMIT $perPage OFFSET $offset");
    $stmt->execute($params);
    return [$stmt->fetchAll(), $total, $pageNo, $pageCount];
}

function staff_pagination(array $params, int $pageNo, int $pageCount): void
{
    if ($pageCount <= 1) return;
    ?>
    <nav class="management-pagination" aria-label="Chuyển trang">
      <a class="btn btn-sm btn-outline-dark <?= $pageNo === 1 ? 'disabled' : '' ?>" href="<?= e('?' . http_build_query($params + ['p' => max(1, $pageNo - 1)])) ?>">← Trước</a>
      <span>Trang <?= $pageNo ?> / <?= $pageCount ?></span>
      <a class="btn btn-sm btn-outline-dark <?= $pageNo === $pageCount ? 'disabled' : '' ?>" href="<?= e('?' . http_build_query($params + ['p' => min($pageCount, $pageNo + 1)])) ?>">Sau →</a>
    </nav>
    <?php
}

$statusLabels = order_status_labels();
$search = trim((string)($_GET['q'] ?? ''));
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($tabs[$tab]) ?> | Nhân viên Sneaker Hub</title>
  <link rel="icon" type="image/x-icon" href="../favicon.ico?v=<?= e(substr(hash_file('sha256', __DIR__ . '/../favicon.ico'), 0, 12)) ?>" sizes="16x16 32x32 48x48 64x64 128x128">
  <link href="../assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/css/style.css?v=sales-2" rel="stylesheet">
</head>
<body class="management bg-light staff-management">
<nav class="navbar navbar-dark bg-dark">
  <div class="container-fluid px-lg-4">
    <a class="navbar-brand fw-bold" href="index.php">SNEAKER HUB · NHÂN VIÊN</a>
    <div class="d-flex flex-wrap gap-2">
      <a class="btn btn-sm btn-outline-light" href="../index.php?page=profile">Tài khoản</a>
      <a class="btn btn-sm btn-outline-light" href="../index.php">Xem cửa hàng</a>
      <a class="btn btn-sm btn-outline-light" href="../index.php?page=login">Đổi tài khoản</a>
      <form method="post" action="../index.php?page=logout"><?= csrf_field() ?><button class="btn btn-sm btn-light">Đăng xuất</button></form>
    </div>
  </div>
</nav>
<div class="container-fluid px-lg-4 py-4 management-shell">
  <div class="row g-4">
    <aside class="col-lg-2">
      <div class="list-group shadow-sm"><?php foreach ($tabs as $key => $label): ?><a class="list-group-item list-group-item-action <?= $tab === $key ? 'active' : '' ?>" href="?tab=<?= e($key) ?>" <?= $tab === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a><?php endforeach; ?></div>
    </aside>
    <main class="col-lg-10">
      <div class="management-user"><div><div class="management-kicker">Nhân viên</div><strong>Xin chào, <?= e($employee['name']) ?></strong></div><span class="status-pill status-completed">Đang đăng nhập</span></div>
      <?php if ($flash = take_flash()): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
      <?php if ($tab === 'dashboard'):
          $counts = $pdo->query("SELECT status, COUNT(*) amount FROM orders GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
          $today = (int)$pdo->query('SELECT COUNT(*) FROM orders WHERE created_at >= CURRENT_DATE AND created_at < CURRENT_DATE + INTERVAL 1 DAY')->fetchColumn();
          $low = (int)$pdo->query('SELECT COUNT(*) FROM product_variants v JOIN products p ON p.id=v.product_id WHERE p.is_active=1 AND v.stock BETWEEN 1 AND 5')->fetchColumn();
          $out = (int)$pdo->query('SELECT COUNT(*) FROM product_variants v JOIN products p ON p.id=v.product_id WHERE p.is_active=1 AND v.stock=0')->fetchColumn();
          $recent = $pdo->query('SELECT id,order_code,customer_name,created_at,status FROM orders ORDER BY created_at DESC,id DESC LIMIT 6')->fetchAll();
      ?>
        <div class="management-title"><div><h1 class="h3 fw-bold mb-1">Tổng quan công việc</h1><p class="text-secondary mb-0">Theo dõi đơn hàng và tình hình tồn kho.</p></div><a class="btn btn-dark" href="?tab=orders&status=pending">Xử lý đơn mới</a></div>
        <div class="staff-metrics">
          <a href="?tab=orders&date=today" class="staff-metric"><span>Đơn hàng hôm nay</span><strong><?= $today ?></strong><small>Xem đơn hôm nay →</small></a>
          <?php foreach ($statusLabels as $key => $label): ?><a href="?tab=orders&status=<?= e($key) ?>" class="staff-metric"><span><?= e($label) ?></span><strong><?= (int)($counts[$key] ?? 0) ?></strong><small>Xem danh sách →</small></a><?php endforeach; ?>
        </div>
        <div class="row g-3 my-2">
          <div class="col-md-6"><a href="?tab=products&stock=low" class="staff-stock-alert"><div><span>Sắp hết hàng</span><small>Biến thể còn 1–5 đôi</small></div><strong><?= $low ?></strong></a></div>
          <div class="col-md-6"><a href="?tab=products&stock=out" class="staff-stock-alert staff-out-alert"><div><span>Hết hàng</span><small>Biến thể cần bổ sung tồn kho</small></div><strong><?= $out ?></strong></a></div>
        </div>
        <div class="card mt-3"><div class="card-body d-flex align-items-center justify-content-between"><h2 class="h5 mb-0 fw-bold">Đơn hàng gần đây</h2><a href="?tab=orders">Tất cả đơn hàng →</a></div><div class="table-responsive"><table class="table staff-table"><thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Ngày đặt</th><th>Trạng thái</th></tr></thead><tbody>
          <?php if (!$recent): ?><tr><td colspan="4" class="text-secondary text-center py-4">Chưa có đơn hàng.</td></tr><?php endif; ?>
          <?php foreach ($recent as $order): ?><tr><td><a href="?tab=orders&id=<?= (int)$order['id'] ?>"><?= e($order['order_code']) ?></a></td><td><?= e($order['customer_name']) ?></td><td><?= e($order['created_at']) ?></td><td><span class="status-pill status-<?= e($order['status']) ?>"><?= e($statusLabels[$order['status']]) ?></span></td></tr><?php endforeach; ?>
        </tbody></table></div></div>
      <?php elseif ($tab === 'orders'): ?>
        <?php require __DIR__ . '/../includes/managed-orders-view.php'; ?>
      <?php elseif ($tab === 'products'):
          $stockFilter = (string)($_GET['stock'] ?? '');
          $stockFilters = ['' => 'Tất cả', 'available' => 'Còn hàng', 'low' => 'Sắp hết (1–5)', 'out' => 'Hết hàng'];
          if (!isset($stockFilters[$stockFilter])) $stockFilter = '';
          $from = 'FROM products p LEFT JOIN product_variants v ON v.product_id=p.id LEFT JOIN brands b ON b.id=p.brand_id LEFT JOIN categories c ON c.id=p.category_id WHERE 1=1';
          $params = [];
          if ($search !== '') {
              $from .= ' AND (p.name LIKE ? OR b.name LIKE ? OR c.name LIKE ? OR v.color LIKE ? OR v.size=?)';
              $pattern = '%' . $search . '%';
              $params = [$pattern, $pattern, $pattern, $pattern, $search];
          }
          $from .= match ($stockFilter) {
              'available' => ' AND p.is_active=1 AND v.stock>0',
              'low' => ' AND p.is_active=1 AND v.stock BETWEEN 1 AND 5',
              'out' => ' AND p.is_active=1 AND v.stock=0',
              default => '',
          };
          [$rows, $total, $pageNo, $pageCount] = staff_page($pdo, 'SELECT p.id product_id,p.name,p.price,p.sale_price,p.is_active,b.name brand,v.id variant_id,v.size,v.color,v.stock', $from, $params, 'p.name,v.size,v.color');
      ?>
        <div class="management-title"><div><h1 class="h3 fw-bold mb-1">Sản phẩm và tồn kho</h1><p class="text-secondary mb-0">Tra cứu phiên bản, giá bán và cập nhật số lượng thực tế.</p></div><span class="text-secondary small"><?= $total ?> kết quả</span></div>
        <form method="get" class="card management-filter mb-3"><input type="hidden" name="tab" value="products"><div class="row g-2 align-items-end">
          <div class="col-md-6"><label class="form-label" for="stock-search">Tìm sản phẩm</label><input class="form-control" id="stock-search" name="q" value="<?= e($search) ?>" placeholder="Tên giày, thương hiệu, size hoặc màu"></div>
          <div class="col-md-4"><label class="form-label" for="stock-filter">Tồn kho</label><select class="form-select" id="stock-filter" name="stock"><?php foreach ($stockFilters as $key => $label): ?><option value="<?= e($key) ?>" <?= $key === $stockFilter ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
          <div class="col"><button class="btn btn-dark w-100">Tìm</button></div><div class="col"><a class="btn btn-outline-dark w-100" href="?tab=products">Xóa lọc</a></div>
        </div></form>
        <div class="card"><div class="table-responsive"><table class="table staff-table align-middle"><thead><tr><th>Sản phẩm</th><th>Size / màu</th><th>Giá bán</th><th>Tồn kho</th><th>Trạng thái bán</th><th>Cập nhật số lượng</th></tr></thead><tbody>
          <?php if (!$rows): ?><tr><td colspan="6" class="text-center text-secondary py-4">Không tìm thấy sản phẩm phù hợp.</td></tr><?php endif; ?>
          <?php foreach ($rows as $row): ?>
            <tr><td><strong><?= e($row['name']) ?></strong><small class="d-block text-secondary"><?= e($row['brand'] ?? '') ?></small></td><td><?= $row['variant_id'] ? e($row['size'] . ' / ' . $row['color']) : 'Chưa có biến thể' ?></td><td><?= e(money(effective_price($row))) ?></td><td><?php if ($row['variant_id']): ?><span class="status-pill <?= (int)$row['stock'] === 0 ? 'status-cancelled' : ((int)$row['stock'] <= 5 ? 'status-pending' : 'status-completed') ?>"><?= (int)$row['stock'] ?> đôi</span><?php else: ?>—<?php endif; ?></td><td><?= (int)$row['is_active'] ? 'Đang bán' : 'Ngừng bán' ?></td>
              <td><?php if ($row['variant_id'] && (int)$row['is_active']): ?><form method="post" class="staff-stock-form"><?= csrf_field() ?><input type="hidden" name="action" value="stock_update"><input type="hidden" name="id" value="<?= (int)$row['variant_id'] ?>"><input type="hidden" name="expected_stock" value="<?= (int)$row['stock'] ?>"><input type="number" class="form-control form-control-sm" min="0" max="4294967295" name="stock" value="<?= (int)$row['stock'] ?>" required aria-label="Số lượng tồn kho"><button class="btn btn-sm btn-dark">Lưu</button></form><?php else: ?>—<?php endif; ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody></table></div></div>
        <?php staff_pagination(['tab' => 'products', 'q' => $search, 'stock' => $stockFilter], $pageNo, $pageCount); ?>
      <?php elseif ($tab === 'customers'):
          $from = "FROM users u WHERE u.role='customer'";
          $params = [];
          if ($search !== '') {
              $from .= ' AND (u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
              $pattern = '%' . $search . '%';
              $params = [$pattern, $pattern, $pattern];
          }
          [$rows, $total, $pageNo, $pageCount] = staff_page($pdo, 'SELECT u.id,u.name,u.email,u.phone,u.created_at,(SELECT COUNT(*) FROM orders o WHERE o.user_id=u.id) order_count', $from, $params, 'u.created_at DESC,u.id DESC');
      ?>
        <div class="management-title"><div><h1 class="h3 fw-bold mb-1">Tra cứu khách hàng</h1><p class="text-secondary mb-0">Xem thông tin liên hệ và tìm đơn hàng để hỗ trợ khách.</p></div><span class="text-secondary small"><?= $total ?> khách hàng</span></div>
        <form method="get" class="card management-filter mb-3"><input type="hidden" name="tab" value="customers"><div class="row g-2 align-items-end"><div class="col-md-8"><label class="form-label" for="customer-search">Tìm khách hàng</label><input class="form-control" id="customer-search" name="q" value="<?= e($search) ?>" placeholder="Họ tên, email hoặc số điện thoại"></div><div class="col"><button class="btn btn-dark w-100">Tìm</button></div><div class="col"><a class="btn btn-outline-dark w-100" href="?tab=customers">Xóa lọc</a></div></div></form>
        <div class="card"><div class="table-responsive"><table class="table staff-table"><thead><tr><th>Họ tên</th><th>Email</th><th>Điện thoại</th><th>Ngày tham gia</th><th>Số đơn</th><th>Tra cứu</th></tr></thead><tbody>
          <?php if (!$rows): ?><tr><td colspan="6" class="text-secondary text-center py-4">Không tìm thấy khách hàng phù hợp.</td></tr><?php endif; ?>
          <?php foreach ($rows as $row): ?><tr><td><?= e($row['name']) ?></td><td><?= e($row['email']) ?></td><td><?= e($row['phone'] ?: '—') ?></td><td><?= e($row['created_at']) ?></td><td><?= (int)$row['order_count'] ?></td><td><a class="btn btn-sm btn-outline-dark" href="<?= e('?' . http_build_query(['tab' => 'orders', 'customer_id' => $row['id']])) ?>">Tìm đơn hàng</a></td></tr><?php endforeach; ?>
        </tbody></table></div></div>
        <?php staff_pagination(['tab' => 'customers', 'q' => $search], $pageNo, $pageCount); ?>
      <?php endif; ?>
    </main>
  </div>
</div>
<script src="../assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
<script src="../assets/js/app.js?v=sales-2"></script>
</body>
</html>
