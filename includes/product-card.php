<div class="col"><article class="card product-card">
 <a class="product-image-wrap d-block" href="<?= e(url('product', ['id' => $product['id']])) ?>">
  <img class="product-image" src="<?= e(product_image($product)) ?>" alt="<?= e($product['name']) ?>" loading="lazy">
  <?php if ($product['sale_price'] !== null): ?><span class="sale-badge">Ưu đãi</span><?php endif; ?>
 </a>
 <div class="card-body"><a class="product-name d-block mb-2" href="<?= e(url('product', ['id' => $product['id']])) ?>"><?= e($product['name']) ?></a>
 <span class="price"><?= e(money(effective_price($product))) ?></span>
 <?php if ($product['sale_price'] !== null): ?> <span class="old-price"><?= e(money($product['price'])) ?></span><?php endif; ?>
 </div></article></div>
