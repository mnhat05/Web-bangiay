<?php
$user=require_login();$pdo=db();
if($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();$productId=filter_var($_POST['product_id']??null,FILTER_VALIDATE_INT);
    if($productId){$stmt=$pdo->prepare('DELETE FROM wishlists WHERE user_id=? AND product_id=?');$stmt->execute([$user['id'],$productId]);if(!$stmt->rowCount()){$stmt=$pdo->prepare('INSERT IGNORE INTO wishlists(user_id,product_id) VALUES(?,?)');$stmt->execute([$user['id'],$productId]);}}
    set_flash('success','Đã cập nhật danh sách yêu thích.');redirect(url('wishlist'));
}
$stmt=$pdo->prepare('SELECT p.*, (SELECT image_url FROM product_images i WHERE i.product_id=p.id ORDER BY sort_order,id LIMIT 1) image_url FROM wishlists w JOIN products p ON p.id=w.product_id WHERE w.user_id=? ORDER BY w.created_at DESC');$stmt->execute([$user['id']]);$products=$stmt->fetchAll();
?>
<div class="page-heading"><div class="container"><h1 class="section-title">Sản phẩm yêu thích</h1></div></div><section class="section-space"><div class="container"><div class="row row-cols-2 row-cols-md-4 g-3"><?php foreach($products as $product): ?><div class="col"><?php require __DIR__.'/../includes/product-card.php'; ?><form method="post" class="mt-2"><?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>"><button class="btn btn-sm btn-outline-danger">Bỏ yêu thích</button></form></div><?php endforeach; ?></div><?php if(!$products): ?><p>Danh sách đang trống.</p><?php endif; ?></div></section>
