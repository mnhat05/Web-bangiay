<?php
$pageTitle = 'Sneaker Hub | Website bán giày';
$pdo = db();
$banner = $pdo->query('SELECT * FROM banners WHERE is_active = 1 ORDER BY sort_order, id DESC LIMIT 1')->fetch();
$newProducts = $pdo->query("SELECT p.*, (SELECT image_url FROM product_images i WHERE i.product_id=p.id ORDER BY sort_order,id LIMIT 1) image_url FROM products p WHERE p.is_active=1 ORDER BY p.is_new DESC,p.created_at DESC LIMIT 4")->fetchAll();
$featured = $pdo->query("SELECT p.*, (SELECT image_url FROM product_images i WHERE i.product_id=p.id ORDER BY sort_order,id LIMIT 1) image_url FROM products p WHERE p.is_active=1 AND p.is_featured=1 ORDER BY p.id DESC LIMIT 4")->fetchAll();
$sale = $pdo->query("SELECT p.*, (SELECT image_url FROM product_images i WHERE i.product_id=p.id ORDER BY sort_order,id LIMIT 1) image_url FROM products p WHERE p.is_active=1 AND p.sale_price IS NOT NULL ORDER BY p.id DESC LIMIT 4")->fetchAll();
$homeCategories = $pdo->query('SELECT id,name FROM categories ORDER BY name')->fetchAll();
$bannerLink = (string)($banner['link_url'] ?? '');
$bannerLinkParts = parse_url($bannerLink);
$isWebLink = is_array($bannerLinkParts)
    && in_array(strtolower($bannerLinkParts['scheme'] ?? ''), ['http', 'https'], true)
    && !empty($bannerLinkParts['host']);
$isLocalLink = (bool) preg_match('#^(?:index\.php\?|/(?!/))[a-zA-Z0-9/?&=._%-]*$#', $bannerLink);
if (!$isWebLink && !$isLocalLink) {
    $bannerLink = url('products');
}
?>
<section class="hero"><?php if($banner): ?><img class="hero-image" src="<?= e($banner['image_url']) ?>" alt=""><?php endif; ?><div class="container"><div class="hero-content"><div class="eyebrow text-white"><?= e($banner['subtitle'] ?? 'Bộ sưu tập mới') ?></div><h1><?= e($banner['title'] ?? 'Tìm đôi giày cho phong cách của bạn') ?></h1><p class="lead my-4">Khám phá bộ sưu tập giày đa dạng, tìm kích cỡ phù hợp và tự tin thể hiện phong cách riêng.</p><a class="btn btn-light btn-lg fw-bold" href="<?= e($bannerLink) ?>">Khám phá ngay →</a><div class="hero-note">Tìm theo danh mục · thương hiệu · kích cỡ</div></div></div></section>
<div class="container"><div class="shop-values"><div><span class="value-icon">01</span><div><strong>Khám phá dễ dàng</strong><small>Tìm kiếm và lọc sản phẩm</small></div></div><div><span class="value-icon">02</span><div><strong>Chọn đúng phong cách</strong><small>Kích cỡ và màu sắc đa dạng</small></div></div><div><span class="value-icon">03</span><div><strong>Mua sắm thuận tiện</strong><small>Theo dõi đơn hàng trực tuyến</small></div></div></div></div>
<?php if($homeCategories): ?><section class="section-space"><div class="container"><div class="section-heading"><div><div class="eyebrow">Khám phá bộ sưu tập</div><h2 class="section-title mb-0">Mua theo danh mục</h2></div><a href="<?= e(url('products')) ?>">Tất cả →</a></div><div class="category-grid"><?php foreach($homeCategories as $category): ?><a class="category-tile" href="<?= e(url('products',['category_id'=>$category['id']])) ?>"><span><?= e($category['name']) ?></span><span aria-hidden="true">↗</span></a><?php endforeach; ?></div></div></section><?php endif; ?>
<?php foreach ([['Vừa cập nhật','Sản phẩm mới', $newProducts], ['Gợi ý cho bạn','Sản phẩm nổi bật', $featured], ['Mua sắm tiết kiệm','Ưu đãi hấp dẫn', $sale]] as [$kicker,$heading,$items]): if(!$items) continue; ?>
<section class="section-space home-section"><div class="container"><div class="section-heading"><div><div class="eyebrow"><?= e($kicker) ?></div><h2 class="section-title mb-0"><?= e($heading) ?></h2></div><a href="<?= e(url('products')) ?>">Xem tất cả →</a></div><div class="row row-cols-2 row-cols-md-4 g-3 g-md-4">
<?php foreach ($items as $product): require __DIR__ . '/../includes/product-card.php'; endforeach; ?>
</div></div></section>
<?php endforeach; ?>
