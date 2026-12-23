<?php
$pdo = db();
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$stmt = $pdo->prepare("SELECT p.*, c.name category_name, b.name brand_name,
    (SELECT image_url FROM product_images i WHERE i.product_id=p.id ORDER BY sort_order,id LIMIT 1) image_url
    FROM products p LEFT JOIN categories c ON c.id=p.category_id LEFT JOIN brands b ON b.id=p.brand_id
    WHERE p.id=? AND p.is_active=1");
$stmt->execute([$id ?: 0]);
$product = $stmt->fetch();
if (!$product) {
    http_response_code(404);
    echo '<div class="container py-5">Không tìm thấy sản phẩm.</div>';
    return;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['review'])) {
    verify_csrf();
    $user = require_login();
    $rating = filter_var($_POST['rating'] ?? null, FILTER_VALIDATE_INT);
    $content = trim((string)($_POST['content'] ?? ''));
    if (!$rating || $rating < 1 || $rating > 5 || mb_strlen($content) > 1000) {
        set_flash('danger', 'Vui lòng kiểm tra số sao và nội dung đánh giá.');
    } else {
        $stmt = $pdo->prepare('INSERT INTO reviews(user_id,product_id,rating,content) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE rating=VALUES(rating),content=VALUES(content)');
        $stmt->execute([$user['id'], $id, $rating, $content]);
        set_flash('success', 'Cảm ơn bạn đã đánh giá sản phẩm.');
    }
    redirect(url('product', ['id' => $id]) . '#reviews');
}

$stmt = $pdo->prepare('SELECT * FROM product_variants WHERE product_id=? ORDER BY size,color');
$stmt->execute([$id]);
$variants = $stmt->fetchAll();
$availableStock = array_sum(array_column($variants, 'stock'));
$stmt = $pdo->prepare('SELECT image_url,alt_text FROM product_images WHERE product_id=? ORDER BY sort_order,id');
$stmt->execute([$id]);
$images = array_column($stmt->fetchAll(), null, 'image_url');
$stmt = $pdo->prepare('SELECT r.*,u.name FROM reviews r JOIN users u ON u.id=r.user_id WHERE r.product_id=? ORDER BY r.created_at DESC');
$stmt->execute([$id]);
$reviews = $stmt->fetchAll();
$ratingAverage = $reviews ? array_sum(array_column($reviews, 'rating')) / count($reviews) : 0;
$stmt = $pdo->prepare('SELECT p.*, (SELECT image_url FROM product_images i WHERE i.product_id=p.id ORDER BY sort_order,id LIMIT 1) image_url FROM products p WHERE p.category_id=? AND p.id<>? AND p.is_active=1 LIMIT 4');
$stmt->execute([$product['category_id'], $id]);
$related = $stmt->fetchAll();
$price = effective_price($product);
$onSale = $product['sale_price'] !== null && $price < (float)$product['price'];
?>
<section class="product-page section-space">
  <div class="container">
    <nav class="product-breadcrumb" aria-label="Đường dẫn">
      <a href="<?= e(url('home')) ?>">Trang chủ</a><span>/</span>
      <a href="<?= e(url('products')) ?>">Sản phẩm</a><span>/</span>
      <span aria-current="page"><?= e($product['name']) ?></span>
    </nav>
    <div class="product-detail-layout">
      <div class="product-gallery">
        <div class="product-photo-frame">
          <img onerror="this.onerror=null;this.src='assets/images/no-product-image.svg';" class="product-detail-image" id="main-product-image" src="<?= e(product_image($product)) ?>" alt="<?= e($product['name']) ?>">
          <?php if ($onSale): ?><span class="product-discount">-<?= (int)round(100 * (1 - $price / (float)$product['price'])) ?>%</span><?php endif; ?>
        </div>
        <?php if (count($images) > 1): ?>
          <div class="gallery-thumbs d-flex gap-2 mt-3">
            <?php foreach ($images as $image): ?>
              <button type="button" class="gallery-thumb" data-gallery-src="<?= e(product_image_url($image['image_url'])) ?>" aria-label="Xem ảnh sản phẩm" aria-pressed="<?= product_image_url($image['image_url']) === product_image($product) ? 'true' : 'false' ?>"><img onerror="this.onerror=null;this.src='assets/images/no-product-image.svg';" src="<?= e(product_image_url($image['image_url'])) ?>" alt="<?= e($image['alt_text'] ?: $product['name']) ?>" loading="lazy"></button>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
      <div class="product-purchase-panel" id="purchase">
        <div class="product-category-line"><?= e($product['brand_name'] ?? 'Sneaker Hub') ?><?php if ($product['category_name']): ?> · <?= e($product['category_name']) ?><?php endif; ?></div>
        <h1><?= e($product['name']) ?></h1>
        <div class="product-rating-row">
          <a href="#reviews" class="product-rating-link"><?php if ($reviews): ?><span class="review-star">★</span> <?= e(number_format($ratingAverage, 1, ',', '.')) ?> (<?= count($reviews) ?> đánh giá)<?php else: ?>Chưa có đánh giá<?php endif; ?></a>
          <span class="availability <?= $availableStock > 0 ? 'in-stock' : 'out-of-stock' ?>"><?= $availableStock > 0 ? 'Còn hàng' : 'Hết hàng' ?></span>
        </div>
        <div class="product-price-row"><strong class="product-detail-price"><?= e(money($price)) ?></strong><?php if ($onSale): ?><del class="old-price"><?= e(money($product['price'])) ?></del><?php endif; ?></div>
        <form method="post" action="<?= e(url('cart')) ?>" data-product-purchase>
          <?= csrf_field() ?>
          <input type="hidden" name="product_id" value="<?= (int)$id ?>">
          <div data-variant-fallback><label for="product-variant" class="form-label">Kích cỡ và màu sắc</label>
            <select id="product-variant" name="variant_id" class="form-select" required data-variant-select>
              <option value="">Chọn kích cỡ và màu sắc</option>
              <?php foreach ($variants as $variant): ?>
                <option value="<?= (int)$variant['id'] ?>" data-size="<?= e($variant['size']) ?>" data-color="<?= e($variant['color']) ?>" data-stock="<?= (int)$variant['stock'] ?>" <?= (int)$variant['stock'] === 0 ? 'disabled' : '' ?>>Size <?= e($variant['size']) ?> · <?= e($variant['color']) ?> (<?= (int)$variant['stock'] ?> còn)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="variant-picker" data-variant-picker hidden>
            <fieldset><legend>Kích cỡ</legend><div class="variant-options" data-size-options></div></fieldset>
            <fieldset><legend>Màu sắc</legend><div class="variant-options" data-color-options></div></fieldset>
          </div>
          <p class="stock-feedback" data-stock-feedback aria-live="polite"><?= $availableStock > 0 ? 'Chọn phiên bản để xem số lượng còn lại.' : 'Sản phẩm hiện đã hết hàng.' ?></p>
          <div class="product-quantity-row">
            <label for="product-quantity" class="form-label mb-0">Số lượng</label>
            <div class="quantity-stepper"><button type="button" data-quantity-step="-1" aria-label="Giảm số lượng">−</button><input id="product-quantity" class="form-control" type="number" name="quantity" min="1" max="10" value="1" required><button type="button" data-quantity-step="1" aria-label="Tăng số lượng">+</button></div>
          </div>
          <div class="product-purchase-actions">
            <button class="btn btn-outline-dark" name="action" value="add" data-purchase-button <?= $availableStock ? '' : 'disabled' ?>>Thêm vào giỏ hàng</button>
            <button class="btn btn-dark" name="action" value="buy_now" data-purchase-button <?= $availableStock ? '' : 'disabled' ?>>Mua ngay <span aria-hidden="true">→</span></button>
          </div>
        </form>
        <?php if (current_user()): ?>
          <form method="post" action="<?= e(url('wishlist')) ?>" class="product-wishlist-form"><?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int)$id ?>"><button type="submit" class="product-wishlist-button">♡ <span>Thêm vào yêu thích</span></button></form>
        <?php endif; ?>
      </div>
      <section class="product-description" aria-labelledby="product-description-title">
        <h2 id="product-description-title">Thông tin sản phẩm</h2>
        <div class="product-meta-grid"><div><span>Thương hiệu</span><strong><?= e($product['brand_name'] ?? 'Đang cập nhật') ?></strong></div><div><span>Danh mục</span><strong><?= e($product['category_name'] ?? 'Đang cập nhật') ?></strong></div></div>
        <p><?= trim((string)($product['description'] ?? '')) !== '' ? nl2br(e($product['description'])) : 'Thông tin mô tả đang được cập nhật.' ?></p>
      </section>
    </div>
    <section class="product-reviews" id="reviews">
      <div class="review-list">
        <h2 class="section-title">Đánh giá khách hàng <span>(<?= count($reviews) ?>)</span></h2>
        <?php if (!$reviews): ?><p class="text-secondary mb-0">Chưa có đánh giá cho sản phẩm này.</p><?php endif; ?>
        <?php foreach ($reviews as $review): ?>
          <article class="customer-review"><div class="d-flex justify-content-between flex-wrap gap-2"><strong><?= e($review['name']) ?></strong><span class="review-star" aria-label="<?= (int)$review['rating'] ?> sao"><?= str_repeat('★', (int)$review['rating']) ?></span></div><p class="mb-0 mt-2"><?= e($review['content']) ?></p></article>
        <?php endforeach; ?>
      </div>
      <div class="review-form-panel">
        <?php if (current_user()): ?>
          <h3>Chia sẻ cảm nhận của bạn</h3>
          <form method="post" action="<?= e(url('product', ['id' => $id])) ?>"><?= csrf_field() ?><input type="hidden" name="review" value="1"><label class="form-label" for="review-rating">Đánh giá</label><select class="form-select mb-3" id="review-rating" name="rating" required><option value="">Chọn số sao</option><?php for ($r = 5; $r >= 1; $r--): ?><option value="<?= $r ?>"><?= $r ?> sao</option><?php endfor; ?></select><label class="form-label" for="review-content">Nội dung</label><textarea class="form-control mb-3" id="review-content" name="content" maxlength="1000" rows="3" placeholder="Chia sẻ cảm nhận"></textarea><button class="btn btn-dark">Gửi đánh giá</button></form>
        <?php else: ?>
          <h3>Đánh giá sản phẩm</h3><a class="btn btn-outline-dark" href="<?= e(url('login')) ?>">Đăng nhập để đánh giá</a>
        <?php endif; ?>
      </div>
    </section>
  </div>
</section>
<?php if ($related): ?>
  <section class="section-space related-products"><div class="container"><h2 class="section-title mb-4">Sản phẩm liên quan</h2><div class="row row-cols-2 row-cols-md-4 g-3 g-md-4"><?php foreach ($related as $product): require __DIR__ . '/../includes/product-card.php'; endforeach; ?></div></div></section>
<?php endif; ?>
