<?php
// Template nội bộ, không truy cập trực tiếp từ trình duyệt.
if (!isset($pdo, $tab) || $tab !== 'orders' || (!isset($admin) && !isset($employee))) { http_response_code(403); exit; }
$status=['pending'=>'Chờ xác nhận','shipping'=>'Đang giao','completed'=>'Hoàn thành','cancelled'=>'Đã hủy'];
$rows=$pdo->query('SELECT * FROM orders ORDER BY created_at DESC')->fetchAll();
$selected=null; $lines=[];
if(isset($_GET['id'])) {
    $stmt=$pdo->prepare('SELECT * FROM orders WHERE id=?'); $stmt->execute([(int)$_GET['id']]); $selected=$stmt->fetch();
    if($selected) { $stmt=$pdo->prepare('SELECT * FROM order_details WHERE order_id=? ORDER BY id'); $stmt->execute([$selected['id']]); $lines=$stmt->fetchAll(); }
}
?>
<h1 class="h3 fw-bold mb-3">Quản lý đơn hàng</h1>
<?php if(isset($_GET['id']) && !$selected): ?><div class="alert alert-warning">Không tìm thấy đơn hàng.</div><?php endif; ?>
<?php if($selected): ?><div class="card border-0 shadow-sm mb-3"><div class="card-body"><div class="d-flex justify-content-between"><h5>Chi tiết đơn <?= e($selected['order_code']) ?></h5><a href="?tab=orders" class="btn btn-sm btn-outline-secondary">Đóng</a></div><p><?= e($selected['customer_name']) ?> · <?= e($selected['customer_phone']) ?><br><?= e($selected['shipping_address']) ?><br>Thanh toán: <?= e($selected['payment_method']==='cod'?'COD':'Chuyển khoản') ?></p>
<?php foreach($lines as $line): ?><div class="d-flex justify-content-between border-bottom py-2"><span><?= e($line['product_name']) ?> · <?= e($line['size']) ?> / <?= e($line['color']) ?> × <?= (int)$line['quantity'] ?></span><span><?= e(money((float)$line['unit_price']*(int)$line['quantity'])) ?></span></div><?php endforeach; ?>
<div class="text-end mt-3">Giảm giá: <?= e(money($selected['discount'])) ?><br><strong>Tổng: <?= e(money($selected['total'])) ?></strong></div></div></div><?php endif; ?>
<div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Ngày đặt</th><th>Tổng</th><th>Trạng thái</th><th>Cập nhật</th></tr></thead><tbody>
<?php if(!$rows): ?><tr><td colspan="6" class="text-center text-secondary py-4">Chưa có đơn hàng. Đơn mới sẽ hiển thị tại đây.</td></tr><?php endif; ?>
<?php foreach($rows as $row): ?><tr><td><a href="?tab=orders&id=<?= (int)$row['id'] ?>"><?= e($row['order_code']) ?></a></td><td><?= e($row['customer_name']) ?><small class="d-block"><?= e($row['customer_phone']) ?></small></td><td><?= e($row['created_at']) ?></td><td><?= e(money($row['total'])) ?></td><td><span class="status-pill status-<?= e($row['status']) ?>"><?= e($status[$row['status']]??$row['status']) ?></span></td><td><?php if($row['status']!=='cancelled'): ?><form method="post" class="order-status-form"><?= csrf_field() ?><input type="hidden" name="action" value="order_status"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><select class="form-select form-select-sm order-status-select" name="status"><?php foreach($status as $key=>$label): ?><option value="<?= e($key) ?>" <?= $row['status']===$key?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select><button class="btn btn-sm btn-dark order-status-save">Lưu</button></form><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div></div>
