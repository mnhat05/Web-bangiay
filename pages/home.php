<?php
$pageTitle = 'Sneaker Hub | Giày thể thao';
$pdo = db();
$banner = $pdo->query('SELECT * FROM banners WHERE is_active = 1 ORDER BY sort_order, id DESC LIMIT 1')->fetch();
$newProducts = $pdo->query("SELECT p.*, (SELECT image_url FROM product_images i WHERE i.product_id=p.id ORDER BY sort_order,id LIMIT 1) image_url FROM products p WHERE p.is_active=1 ORDER BY p.is_new DESC,p.created_at DESC LIMIT 4")->fetchAll();
$featured = $pdo->query("SELECT p.*, (SELECT image_url FROM product_images i WHERE i.product_id=p.id ORDER BY sort_order,id LIMIT 1) image_url FROM products p WHERE p.is_active=1 AND p.is_featured=1 ORDER BY p.id DESC LIMIT 4")->fetchAll();
$sale = $pdo->query("SELECT p.*, (SELECT image_url FROM product_images i WHERE i.product_id=p.id ORDER BY sort_order,id LIMIT 1) image_url FROM products p WHERE p.is_active=1 AND p.sale_price IS NOT NULL ORDER BY p.id DESC LIMIT 4")->fetchAll();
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
<section class="hero"><?php if($banner): ?><img class="hero-image" src="<?= e($banner['image_url']) ?>" alt=""><?php endif; ?><div class="container"><div class="hero-content"><div class="eyebrow text-white"><?= e($banner['subtitle'] ?? 'Bộ sưu tập mới') ?></div><h1><?= e($banner['title'] ?? 'Bứt tốc cùng phong cách của bạn') ?></h1><p class="lead my-4">Khám phá những đôi sneaker truyền cảm hứng cho mọi chuyển động.</p><a class="btn btn-light btn-lg fw-bold" href="<?= e($bannerLink) ?>">Khám phá ngay</a></div></div></section>
<?php foreach ([['Sản phẩm mới', $newProducts], ['Nổi bật', $featured], ['Ưu đãi hấp dẫn', $sale]] as [$heading, $items]): ?>
<section class="section-space"><div class="container"><div class="d-flex justify-content-between align-items-center mb-4"><h2 class="section-title mb-0"><?= e($heading) ?></h2><a class="text-dark fw-bold" href="<?= e(url('products')) ?>">Xem tất cả →</a></div><div class="row row-cols-2 row-cols-md-4 g-3 g-md-4">
<?php foreach ($items as $product): require __DIR__ . '/../includes/product-card.php'; endforeach; ?>
</div></div></section>
<?php endforeach; ?>
