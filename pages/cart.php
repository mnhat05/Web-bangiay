<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'buy_now') {
    verify_csrf();
    $pdo = db();
    $variantId = filter_var($_POST['variant_id'] ?? null, FILTER_VALIDATE_INT);
    $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
    $stmt = $pdo->prepare('SELECT v.stock, p.id product_id FROM product_variants v JOIN products p ON p.id=v.product_id WHERE v.id=? AND p.is_active=1');
    $stmt->execute([$variantId ?: 0]);
    $variant = $stmt->fetch();
    if (!$variant || !$quantity || $quantity < 1 || $quantity > $variant['stock'] || $quantity > 10 || (int)$variant['product_id'] !== (int)($_POST['product_id'] ?? 0)) {
        set_flash('danger', 'Vui lòng chọn đúng size, màu và số lượng còn hàng.');
        redirect(url('product', ['id' => (int)($_POST['product_id'] ?? 0)]));
    }
    $signedInUser = current_user();
    $selection = [
        'variant_id' => $variantId,
        'quantity' => $quantity,
        'user_id' => $signedInUser ? (int)$signedInUser['id'] : null,
        'token' => bin2hex(random_bytes(16)),
    ];
    $_SESSION['buy_now'] = $selection;
    redirect(buy_now_url($selection));
}
$user=require_login(); $pdo=db();
$stmt=$pdo->prepare('INSERT INTO carts(user_id) VALUES(?) ON DUPLICATE KEY UPDATE user_id=VALUES(user_id)');$stmt->execute([$user['id']]);
$stmt=$pdo->prepare('SELECT id FROM carts WHERE user_id=?');$stmt->execute([$user['id']]);$cartId=(int)$stmt->fetchColumn();
if($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();$action=(string)($_POST['action']??'');
    if($action==='add') {
        $variantId=filter_var($_POST['variant_id']??null,FILTER_VALIDATE_INT);$quantity=filter_var($_POST['quantity']??1,FILTER_VALIDATE_INT);
        $stmt=$pdo->prepare('SELECT v.stock FROM product_variants v JOIN products p ON p.id=v.product_id WHERE v.id=? AND p.is_active=1');$stmt->execute([$variantId?:0]);$stock=$stmt->fetchColumn();
        if($stock===false || !$quantity || $quantity<1 || $quantity>$stock) set_flash('danger','Size hoặc số lượng không hợp lệ/tồn kho không đủ.');
        else {$stmt=$pdo->prepare('INSERT INTO cart_items(cart_id,variant_id,quantity) VALUES(?,?,?) ON DUPLICATE KEY UPDATE quantity=LEAST(quantity+VALUES(quantity),?)');$stmt->execute([$cartId,$variantId,$quantity,(int)$stock]);set_flash('success','Đã thêm sản phẩm vào giỏ hàng.');}
    } elseif($action==='update') {
        $itemId=filter_var($_POST['item_id']??null,FILTER_VALIDATE_INT);$quantity=filter_var($_POST['quantity']??null,FILTER_VALIDATE_INT);
        $stmt=$pdo->prepare('SELECT ci.id,v.stock FROM cart_items ci JOIN product_variants v ON v.id=ci.variant_id WHERE ci.id=? AND ci.cart_id=?');$stmt->execute([$itemId?:0,$cartId]);$item=$stmt->fetch();
        if($item && $quantity && $quantity>0 && $quantity<=$item['stock']) {$stmt=$pdo->prepare('UPDATE cart_items SET quantity=? WHERE id=? AND cart_id=?');$stmt->execute([$quantity,$itemId,$cartId]);set_flash('success','Đã cập nhật giỏ hàng.');} else set_flash('danger','Số lượng cập nhật không hợp lệ.');
    } elseif($action==='remove') {$stmt=$pdo->prepare('DELETE FROM cart_items WHERE id=? AND cart_id=?');$stmt->execute([(int)($_POST['item_id']??0),$cartId]);set_flash('success','Đã xóa sản phẩm khỏi giỏ.');}
    redirect(url('cart'));
}
$stmt=$pdo->prepare('SELECT ci.id,ci.quantity,v.size,v.color,v.stock,p.name,p.price,p.sale_price,pi.image_url FROM cart_items ci JOIN product_variants v ON v.id=ci.variant_id JOIN products p ON p.id=v.product_id LEFT JOIN product_images pi ON pi.id=(SELECT MIN(i.id) FROM product_images i WHERE i.product_id=p.id) WHERE ci.cart_id=? ORDER BY ci.id DESC');
$stmt->execute([$cartId]);$items=$stmt->fetchAll();$total=0;foreach($items as $item)$total+=effective_price($item)*(int)$item['quantity'];
?>
<div class="page-heading"><div class="container"><h1 class="section-title">Giỏ hàng của bạn</h1></div></div><section class="section-space"><div class="container">
<?php if(!$items): ?><div class="text-center py-5"><h3>Giỏ hàng đang trống</h3><a class="btn btn-dark mt-3" href="<?= e(url('products')) ?>">Tiếp tục mua sắm</a></div><?php else: ?>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Sản phẩm</th><th>Đơn giá</th><th>Số lượng</th><th>Tạm tính</th><th></th></tr></thead><tbody>
<?php foreach($items as $item): $line=effective_price($item)*(int)$item['quantity']; ?><tr><td><div class="d-flex align-items-center gap-3"><img onerror="this.onerror=null;this.src='assets/images/no-product-image.svg';" src="<?= e(product_image($item)) ?>" alt="<?= e($item['name']) ?>"><div><strong><?= e($item['name']) ?></strong><div class="text-secondary small">Size <?= e($item['size']) ?> · <?= e($item['color']) ?></div></div></div></td><td><?= e(money(effective_price($item))) ?></td><td><form class="d-flex gap-2" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>"><input class="form-control form-control-sm" style="width:75px" type="number" name="quantity" min="1" max="<?= (int)$item['stock'] ?>" value="<?= (int)$item['quantity'] ?>"><button class="btn btn-sm btn-outline-dark">Lưu</button></form></td><td><?= e(money($line)) ?></td><td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>"><button class="btn btn-sm btn-link text-danger">Xóa</button></form></td></tr><?php endforeach; ?>
</tbody></table></div><div class="row justify-content-end"><div class="col-md-5 col-lg-4"><div class="checkout-total"><div class="d-flex justify-content-between mb-3"><strong>Tổng cộng</strong><strong class="fs-5"><?= e(money($total)) ?></strong></div><a class="btn btn-dark w-100" href="<?= e(url('checkout')) ?>">Tiến hành thanh toán</a></div></div></div>
<?php endif; ?></div></section>
