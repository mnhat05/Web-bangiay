<?php
$pdo=db(); $id=filter_var($_GET['id']??null,FILTER_VALIDATE_INT);
$stmt=$pdo->prepare("SELECT p.*, (SELECT image_url FROM product_images i WHERE i.product_id=p.id ORDER BY sort_order,id LIMIT 1) image_url FROM products p WHERE p.id=? AND p.is_active=1"); $stmt->execute([$id ?: 0]); $product=$stmt->fetch();
if (!$product) { http_response_code(404); echo '<div class="container py-5">Không tìm thấy sản phẩm.</div>'; return; }
$pageTitle=$product['name'].' | Sneaker Hub';
$stmt=$pdo->prepare('SELECT * FROM product_variants WHERE product_id=? ORDER BY size,color'); $stmt->execute([$id]); $variants=$stmt->fetchAll();
$stmt=$pdo->prepare('SELECT image_url,alt_text FROM product_images WHERE product_id=? ORDER BY sort_order,id'); $stmt->execute([$id]); $images=$stmt->fetchAll();
$stmt=$pdo->prepare('SELECT r.*,u.name FROM reviews r JOIN users u ON u.id=r.user_id WHERE r.product_id=? ORDER BY r.created_at DESC'); $stmt->execute([$id]); $reviews=$stmt->fetchAll();
$stmt=$pdo->prepare('SELECT p.*, (SELECT image_url FROM product_images i WHERE i.product_id=p.id ORDER BY sort_order,id LIMIT 1) image_url FROM products p WHERE p.category_id=? AND p.id<>? AND p.is_active=1 LIMIT 4'); $stmt->execute([$product['category_id'],$id]); $related=$stmt->fetchAll();
?>
<section class="section-space"><div class="container"><div class="row g-5">
<div class="col-md-6"><img class="product-detail-image" src="<?= e(product_image($product)) ?>" alt="<?= e($product['name']) ?>"><div class="d-flex gap-2 mt-3"><?php foreach($images as $image): ?><img src="<?= e($image['image_url']) ?>" alt="<?= e($image['alt_text']) ?>" width="75" height="75" class="rounded object-fit-cover"><?php endforeach; ?></div></div>
<div class="col-md-6"><div class="eyebrow">Sneaker Hub / Chính hãng</div><h1 class="fw-bold mt-2"><?= e($product['name']) ?></h1><div class="my-3"><span class="price fs-4"><?= e(money(effective_price($product))) ?></span><?php if($product['sale_price']!==null): ?> <span class="old-price fs-6"><?= e(money($product['price'])) ?></span><?php endif; ?></div><p class="text-secondary"><?= nl2br(e($product['description'])) ?></p>
<form method="post" action="<?= e(url('cart')) ?>" class="mt-4">
<?= csrf_field() ?><input type="hidden" name="action" value="add"><label class="form-label fw-bold">Kích cỡ &amp; màu sắc</label><select name="variant_id" class="form-select mb-3" required><option value="">Chọn size và màu</option><?php foreach($variants as $v): ?><option value="<?= (int)$v['id'] ?>" <?= !$v['stock']?'disabled':'' ?>>Size <?= e($v['size']) ?> - <?= e($v['color']) ?> (<?= (int)$v['stock'] ?> còn)</option><?php endforeach; ?></select>
<div class="row g-2"><div class="col-4"><input class="form-control" type="number" name="quantity" value="1" min="1" max="10" aria-label="Số lượng"></div><div class="col"><button class="btn btn-dark w-100">Thêm vào giỏ hàng</button></div></div></form>
<?php if(current_user()): ?><form method="post" action="<?= e(url('wishlist')) ?>" class="mt-2"><?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int)$id ?>"><button class="btn btn-outline-dark w-100">♡ Thêm vào yêu thích</button></form><?php endif; ?>
<hr class="my-4"><h5>Đánh giá khách hàng</h5><?php foreach($reviews as $review): ?><div class="border-bottom py-2"><strong><?= e($review['name']) ?></strong><span class="text-warning ms-2"><?= str_repeat('★',(int)$review['rating']) ?></span><p class="mb-1"><?= e($review['content']) ?></p></div><?php endforeach; ?>
<?php if(current_user()): ?><form method="post" action="<?= e(url('product',['id'=>$id])) ?>" class="mt-3"><?= csrf_field() ?><input type="hidden" name="review" value="1"><select class="form-select mb-2" name="rating" required><option value="">Chọn số sao</option><?php for($r=5;$r>=1;$r--): ?><option value="<?= $r ?>"><?= $r ?> sao</option><?php endfor; ?></select><textarea class="form-control mb-2" name="content" maxlength="1000" placeholder="Chia sẻ cảm nhận"></textarea><button class="btn btn-outline-dark btn-sm">Gửi đánh giá</button></form><?php endif; ?>
</div></div></div></section>
<?php if($related): ?><section class="section-space bg-light"><div class="container"><h2 class="section-title mb-4">Sản phẩm liên quan</h2><div class="row row-cols-2 row-cols-md-4 g-3"><?php foreach($related as $product): require __DIR__.'/../includes/product-card.php'; endforeach; ?></div></div></section><?php endif; ?>
<?php
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['review'])) {
    verify_csrf(); $user=require_login(); $rating=filter_var($_POST['rating']??null,FILTER_VALIDATE_INT);
    if (!$rating || $rating<1 || $rating>5) { set_flash('danger','Số sao đánh giá không hợp lệ.'); redirect(url('product',['id'=>$id])); }
    $stmt=$pdo->prepare('INSERT INTO reviews(user_id,product_id,rating,content) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE rating=VALUES(rating),content=VALUES(content)');
    $stmt->execute([$user['id'],$id,$rating,trim((string)($_POST['content']??''))]); set_flash('success','Cảm ơn bạn đã đánh giá sản phẩm.'); redirect(url('product',['id'=>$id]));
}
?>
