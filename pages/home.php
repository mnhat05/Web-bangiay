<?php
$pageTitle = 'Sneaker Hub | Website bán giày';
$pdo = db();
$banner = $pdo->query('SELECT * FROM banners WHERE is_active = 1 ORDER BY sort_order, id DESC LIMIT 1')->fetch();
$newProducts = $pdo->query("SELECT p.*, (SELECT image_url FROM product_images i WHERE i.product_id=p.id ORDER BY sort_order,id LIMIT 1) image_url FROM products p WHERE p.is_active=1 ORDER BY p.is_new DESC,p.created_at DESC LIMIT 4")->fetchAll();
$featured = $pdo->query("SELECT p.*, (SELECT image_url FROM product_images i WHERE i.product_id=p.id ORDER BY sort_order,id LIMIT 1) image_url FROM products p WHERE p.is_active=1 AND p.is_featured=1 ORDER BY p.id DESC LIMIT 4")->fetchAll();
$sale = $pdo->query("SELECT p.*, (SELECT image_url FROM product_images i WHERE i.product_id=p.id ORDER BY sort_order,id LIMIT 1) image_url FROM products p WHERE p.is_active=1 AND p.sale_price IS NOT NULL ORDER BY p.id DESC LIMIT 4")->fetchAll();
$homeCategories = $pdo->query('SELECT id,name FROM categories ORDER BY name')->fetchAll();
$homeBrands = $pdo->query('SELECT b.id,b.name,COUNT(p.id) product_count FROM brands b JOIN products p ON p.brand_id=b.id AND p.is_active=1 GROUP BY b.id,b.name ORDER BY b.name')->fetchAll();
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
<?php if($homeCategories): ?><section class="section-space home-category-section"><div class="container"><div class="section-heading"><div><div class="eyebrow">Khám phá bộ sưu tập</div><h2 class="section-title mb-0">Mua theo danh mục</h2></div><a href="<?= e(url('products')) ?>">Tất cả →</a></div><div class="category-grid"><?php foreach($homeCategories as $category): ?><a class="category-tile" href="<?= e(url('products',['category_id'=>$category['id']])) ?>"><span><?= e($category['name']) ?></span><span aria-hidden="true">↗</span></a><?php endforeach; ?></div></div></section><?php endif; ?>
<?php if ($homeBrands): ?>
  <section class="home-brand-section" id="home-brands">
    <div class="container">
      <div class="section-heading">
        <h2 class="section-title mb-0">Mua theo thương hiệu</h2>
        <a href="<?= e(url('products')) ?>">Tất cả sản phẩm →</a>
      </div>
      <div class="brand-grid row row-cols-2 row-cols-sm-3 row-cols-lg-5 g-3">
        <?php foreach ($homeBrands as $brand): ?>
          <div class="col">
            <a class="brand-tile card h-100 d-flex flex-column justify-content-between rounded-4 text-decoration-none p-3 p-xl-4" href="<?= e(url('products', ['brand_id' => $brand['id']])) ?>">
              <span class="brand-tile-name h4 fw-bold mb-0"><?= e($brand['name']) ?></span>
              <span class="brand-tile-bottom d-flex justify-content-between align-items-center small"><span><?= (int)$brand['product_count'] ?> sản phẩm</span><span class="brand-tile-arrow d-inline-flex align-items-center justify-content-center rounded-circle" aria-hidden="true">↗</span></span>
            </a>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
<?php endif; ?>
<?php foreach ([['Vừa cập nhật','Sản phẩm mới', $newProducts], ['Gợi ý cho bạn','Sản phẩm nổi bật', $featured], ['Mua sắm tiết kiệm','Ưu đãi hấp dẫn', $sale]] as [$kicker,$heading,$items]): if(!$items) continue; ?>
<section class="section-space home-section"><div class="container"><div class="section-heading"><div><div class="eyebrow"><?= e($kicker) ?></div><h2 class="section-title mb-0"><?= e($heading) ?></h2></div><a href="<?= e(url('products')) ?>">Xem tất cả →</a></div><div class="row row-cols-2 row-cols-md-4 g-3 g-md-4">
<?php foreach ($items as $product): require __DIR__ . '/../includes/product-card.php'; endforeach; ?>
</div></div></section>
<?php endforeach; ?>
