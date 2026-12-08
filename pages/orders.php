<?php
$user=require_login();$pdo=db();
if($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    $orderId=filter_var($_POST['order_id']??null,FILTER_VALIDATE_INT);
    $pdo->beginTransaction();
    $stmt=$pdo->prepare("SELECT id,status FROM orders WHERE id=? AND user_id=? FOR UPDATE");$stmt->execute([$orderId?:0,$user['id']]);$order=$stmt->fetch();
    if($order && $order['status']==='pending') {
        $stmt=$pdo->prepare("UPDATE orders SET status='cancelled' WHERE id=?");$stmt->execute([$orderId]);
        $stmt=$pdo->prepare('SELECT variant_id,quantity FROM order_details WHERE order_id=? AND variant_id IS NOT NULL');$stmt->execute([$orderId]);$lines=$stmt->fetchAll();
        $restore=$pdo->prepare('UPDATE product_variants SET stock=stock+? WHERE id=?');
        foreach($lines as $line)$restore->execute([$line['quantity'],$line['variant_id']]);
        $pdo->commit();set_flash('success','Đơn hàng đã được hủy, tồn kho đã cập nhật.');
    } else {$pdo->rollBack();set_flash('warning','Chỉ có thể hủy đơn đang chờ xác nhận.');}
    redirect(url('orders'));
}
$pageTitle='Đơn hàng của tôi | Sneaker Hub';
$stmt=$pdo->prepare('SELECT * FROM orders WHERE user_id=? ORDER BY created_at DESC');$stmt->execute([$user['id']]);$orders=$stmt->fetchAll();
$statusNames=['pending'=>'Chờ xác nhận','shipping'=>'Đang giao','completed'=>'Hoàn thành','cancelled'=>'Đã hủy'];
?>
<div class="page-heading"><div class="container"><h1 class="section-title">Đơn hàng của tôi</h1></div></div>
<section class="section-space"><div class="container"><?php if(!$orders): ?><p>Bạn chưa có đơn hàng nào. <a href="<?= e(url('products')) ?>">Mua sắm ngay</a></p><?php else: ?>
<?php foreach($orders as $order): ?><article class="card mb-3"><div class="card-body"><div class="d-flex flex-wrap justify-content-between gap-2"><div><h5 class="fw-bold"><?= e($order['order_code']) ?></h5><small class="text-secondary"><?= e($order['created_at']) ?></small></div><span class="status-pill status-<?= e($order['status']) ?>"><?= e($statusNames[$order['status']]??$order['status']) ?></span></div>
<div class="d-flex flex-wrap justify-content-between align-items-center mt-3"><span><?= e($order['customer_name']) ?> · <?= e($order['payment_method']==='cod'?'COD':'Chuyển khoản') ?></span><strong><?= e(money($order['total'])) ?></strong></div>
<a class="btn btn-sm btn-outline-dark mt-3" href="<?= e(url('order',['id'=>$order['id']])) ?>">Xem chi tiết</a>
<?php if($order['status']==='pending'): ?><form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>"><button class="btn btn-sm btn-outline-danger mt-3" data-confirm="Bạn chắc chắn muốn hủy đơn hàng này?">Hủy đơn hàng</button></form><?php endif; ?>
</div></article><?php endforeach; endif; ?></div></section>
<?php
if($page==='order' && isset($_GET['id'])):
$stmt=$pdo->prepare('SELECT * FROM orders WHERE id=? AND user_id=?');$stmt->execute([(int)$_GET['id'],$user['id']]);$detailOrder=$stmt->fetch();
if($detailOrder): $stmt=$pdo->prepare('SELECT * FROM order_details WHERE order_id=?');$stmt->execute([$detailOrder['id']]);$orderLines=$stmt->fetchAll(); ?>
<section class="container pb-5"><div class="card"><div class="card-body"><h4>Chi tiết đơn <?= e($detailOrder['order_code']) ?></h4><p><?= e($detailOrder['shipping_address']) ?> · <?= e($detailOrder['customer_phone']) ?></p><?php foreach($orderLines as $line): ?><div class="d-flex justify-content-between border-bottom py-2"><span><?= e($line['product_name']) ?> · size <?= e($line['size']) ?> / <?= e($line['color']) ?> × <?= (int)$line['quantity'] ?></span><span><?= e(money((float)$line['unit_price']*(int)$line['quantity'])) ?></span></div><?php endforeach; ?><div class="text-end mt-3 fw-bold">Tổng: <?= e(money($detailOrder['total'])) ?></div></div></div></section>
<?php else: ?><section class="container pb-5"><div class="alert alert-warning">Không tìm thấy đơn hàng.</div></section><?php endif; endif; ?>
