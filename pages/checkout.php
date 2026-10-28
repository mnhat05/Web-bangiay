<?php
$user=require_login();$pdo=db();$stmt=$pdo->prepare('SELECT id FROM carts WHERE user_id=?');$stmt->execute([$user['id']]);$cartId=(int)$stmt->fetchColumn();
$stmt=$pdo->prepare('SELECT ci.quantity,v.id variant_id,v.size,v.color,v.stock,p.name,p.price,p.sale_price FROM cart_items ci JOIN product_variants v ON v.id=ci.variant_id JOIN products p ON p.id=v.product_id WHERE ci.cart_id=?');$stmt->execute([$cartId]);$items=$stmt->fetchAll();
if(!$items){set_flash('warning','Giỏ hàng đang trống.');redirect(url('cart'));}
$subtotal=0;foreach($items as $item)$subtotal+=effective_price($item)*(int)$item['quantity'];
$errors=[];$discount=0;$couponCode='';
if($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    $name=trim((string)($_POST['name']??''));$email=trim((string)($_POST['email']??''));$phone=trim((string)($_POST['phone']??''));$address=trim((string)($_POST['address']??''));$note=trim((string)($_POST['note']??''));$couponCode=strtoupper(trim((string)($_POST['coupon']??'')));$payment=(string)($_POST['payment_method']??'cod');
    if(mb_strlen($name)<2 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($phone)<7 || mb_strlen($address)<8) $errors[]='Vui lòng nhập đầy đủ và chính xác thông tin giao hàng.';
    if(!in_array($payment,['cod','bank'],true))$errors[]='Phương thức thanh toán không hợp lệ.';
    $coupon=null;
    if($couponCode!=='') {
        $stmt=$pdo->prepare("SELECT * FROM coupons WHERE code=? AND is_active=1 AND (expires_at IS NULL OR expires_at>=NOW()) AND (usage_limit IS NULL OR used_count<usage_limit)");
        $stmt->execute([$couponCode]);$coupon=$stmt->fetch();
        if(!$coupon || $subtotal<(float)$coupon['min_order'])$errors[]='Mã giảm giá không hợp lệ hoặc chưa đạt giá trị đơn tối thiểu.';
        else $discount=$coupon['discount_type']==='percent'?$subtotal*(float)$coupon['discount_value']/100:(float)$coupon['discount_value'];
    }
    $discount=min($subtotal,$discount);
    if(!$errors) {
        try {
            $pdo->beginTransaction();
            $stmt=$pdo->prepare('SELECT ci.quantity,v.id variant_id,v.size,v.color,v.stock,p.name,p.price,p.sale_price FROM cart_items ci JOIN product_variants v ON v.id=ci.variant_id JOIN products p ON p.id=v.product_id WHERE ci.cart_id=? FOR UPDATE');$stmt->execute([$cartId]);$locked=$stmt->fetchAll();
            if(count($locked)!==count($items))throw new RuntimeException('Giỏ hàng đã thay đổi, vui lòng thử lại.');
            $lockedSubtotal=0;
            foreach($locked as $line) {
                if((int)$line['stock']<(int)$line['quantity'])throw new RuntimeException('Một sản phẩm không đủ tồn kho, vui lòng cập nhật giỏ hàng.');
                $lockedSubtotal+=effective_price($line)*(int)$line['quantity'];
            }
            if($coupon && $lockedSubtotal<(float)$coupon['min_order'])throw new RuntimeException('Đơn hàng không còn đạt giá trị tối thiểu của mã giảm giá.');
            $lockedDiscount=$coupon
                ? ($coupon['discount_type']==='percent'?$lockedSubtotal*(float)$coupon['discount_value']/100:(float)$coupon['discount_value'])
                : 0;
            $lockedDiscount=min($lockedSubtotal,$lockedDiscount);
            $code='SH'.date('ymd').strtoupper(bin2hex(random_bytes(3)));
            $stmt=$pdo->prepare("INSERT INTO orders(user_id,order_code,customer_name,customer_email,customer_phone,shipping_address,subtotal,discount,total,coupon_code,payment_method,note) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([$user['id'],$code,$name,$email,$phone,$address,$lockedSubtotal,$lockedDiscount,$lockedSubtotal-$lockedDiscount,$couponCode?:null,$payment,$note?:null]);$orderId=(int)$pdo->lastInsertId();
            $detail=$pdo->prepare('INSERT INTO order_details(order_id,variant_id,product_name,size,color,unit_price,quantity) VALUES(?,?,?,?,?,?,?)');$stockUpdate=$pdo->prepare('UPDATE product_variants SET stock=stock-? WHERE id=? AND stock>=?');
            foreach($locked as $line) {
                $price=effective_price($line);$detail->execute([$orderId,$line['variant_id'],$line['name'],$line['size'],$line['color'],$price,$line['quantity']]);
                $stockUpdate->execute([$line['quantity'],$line['variant_id'],$line['quantity']]);if($stockUpdate->rowCount()!==1)throw new RuntimeException('Tồn kho vừa thay đổi, vui lòng thử lại.');
            }
            if($coupon){$stmt=$pdo->prepare('UPDATE coupons SET used_count=used_count+1 WHERE id=? AND (usage_limit IS NULL OR used_count<usage_limit)');$stmt->execute([$coupon['id']]);if($stmt->rowCount()!==1)throw new RuntimeException('Mã giảm giá đã hết lượt sử dụng.');}
            $stmt=$pdo->prepare('DELETE FROM cart_items WHERE cart_id=?');$stmt->execute([$cartId]);$pdo->commit();
            set_flash('success','Đặt hàng thành công! Mã đơn hàng: '.$code);redirect(url('orders'));
        } catch(Throwable $error) {
            if($pdo->inTransaction())$pdo->rollBack();
            if($error instanceof PDOException)throw $error;
            $errors[]=$error->getMessage();
        }
    }
}
?>
<section class="section-space"><div class="container"><h1 class="section-title mb-4">Thanh toán</h1><?php foreach($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>
<form method="post"><?= csrf_field() ?><div class="row g-4"><div class="col-lg-7"><div class="form-card"><h5 class="fw-bold mb-3">Thông tin giao hàng</h5><label class="form-label">Họ tên</label><input class="form-control mb-3" name="name" required value="<?= e($_POST['name']??$user['name']) ?>"><label class="form-label">Email</label><input class="form-control mb-3" type="email" name="email" required value="<?= e($_POST['email']??$user['email']) ?>"><label class="form-label">Số điện thoại</label><input class="form-control mb-3" name="phone" required value="<?= e($_POST['phone']??'') ?>"><label class="form-label">Địa chỉ nhận hàng</label><textarea class="form-control mb-3" name="address" required><?= e($_POST['address']??'') ?></textarea><label class="form-label">Ghi chú</label><textarea class="form-control mb-3" name="note"><?= e($_POST['note']??'') ?></textarea><label class="form-label">Mã giảm giá</label><input class="form-control" name="coupon" value="<?= e($couponCode) ?>" placeholder="Ví dụ: WELCOME10"></div></div>
<div class="col-lg-5"><div class="checkout-total"><h5 class="fw-bold">Đơn hàng</h5><?php foreach($items as $item): ?><div class="d-flex justify-content-between py-2 border-bottom"><span><?= e($item['name']) ?> × <?= (int)$item['quantity'] ?><small class="d-block text-secondary">Size <?= e($item['size']) ?> / <?= e($item['color']) ?></small></span><span><?= e(money(effective_price($item)*$item['quantity'])) ?></span></div><?php endforeach; ?><div class="d-flex justify-content-between mt-3"><span>Tạm tính</span><span><?= e(money($subtotal)) ?></span></div><label class="form-label mt-3">Thanh toán</label><select class="form-select mb-3" name="payment_method"><option value="cod">Thanh toán khi nhận hàng (COD)</option><option value="bank">Chuyển khoản ngân hàng</option></select><button class="btn btn-dark w-100">Xác nhận đặt hàng · <?= e(money(max(0,$subtotal-$discount))) ?></button><small class="text-secondary d-block mt-2">Giảm giá sẽ được xác nhận khi đặt đơn.</small></div></div></div></form></div></section>
