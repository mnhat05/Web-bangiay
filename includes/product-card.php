<div class="col"><article class="card product-card">
 <a class="product-image-wrap d-block" href="<?= e(url('product', ['id' => $product['id']])) ?>">
  <img onerror="this.onerror=null;this.src='assets/images/no-product-image.svg';" class="product-image" src="<?= e(product_image($product)) ?>" alt="<?= e($product['name']) ?>" loading="lazy">
  <?php if ($product['sale_price'] !== null): ?><span class="sale-badge">Ưu đãi</span><?php endif; ?>
 </a>
 <div class="card-body"><a class="product-name d-block" href="<?= e(url('product', ['id' => $product['id']])) ?>"><?= e($product['name']) ?></a>
 <div><span class="price"><?= e(money(effective_price($product))) ?></span>
 <?php if ($product['sale_price'] !== null): ?> <span class="old-price"><?= e(money($product['price'])) ?></span><?php endif; ?>
 </div><div class="product-card-actions"><a class="product-card-link" href="<?= e(url('product', ['id' => $product['id']])) ?>">Chi tiết</a><a class="btn btn-dark btn-sm" href="<?= e(url('product', ['id' => $product['id']])) ?>#purchase">Chọn mua <span aria-hidden="true">→</span></a></div></div></article></div>
