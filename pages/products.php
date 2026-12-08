<?php
$pageTitle = 'Sản phẩm | Sneaker Hub';
$pdo = db();
$categories = $pdo->query('SELECT id,name FROM categories ORDER BY name')->fetchAll();
$brands = $pdo->query('SELECT id,name FROM brands ORDER BY name')->fetchAll();
$where = ['p.is_active=1']; $params = [];
if (trim((string)($_GET['q'] ?? '')) !== '') { $where[] = 'p.name LIKE :q'; $params['q'] = '%' . trim((string)$_GET['q']) . '%'; }
foreach (['category_id'=>'p.category_id','brand_id'=>'p.brand_id'] as $key=>$column) {
    if (filter_var($_GET[$key] ?? null, FILTER_VALIDATE_INT)) { $where[] = "$column = :$key"; $params[$key] = (int)$_GET[$key]; }
}
if (is_numeric($_GET['min'] ?? null)) { $where[] = 'COALESCE(p.sale_price,p.price) >= :min'; $params['min']=(float)$_GET['min']; }
if (is_numeric($_GET['max'] ?? null)) { $where[] = 'COALESCE(p.sale_price,p.price) <= :max'; $params['max']=(float)$_GET['max']; }
if (trim((string)($_GET['size'] ?? '')) !== '') { $where[] = 'EXISTS (SELECT 1 FROM product_variants v WHERE v.product_id=p.id AND v.size=:size AND v.stock>0)'; $params['size']=trim((string)$_GET['size']); }
$sort = ($_GET['sort'] ?? '') === 'price_asc' ? 'COALESCE(p.sale_price,p.price) ASC' : (($_GET['sort'] ?? '') === 'price_desc' ? 'COALESCE(p.sale_price,p.price) DESC' : 'p.created_at DESC');
$pageNo = max(1, (int)($_GET['p'] ?? 1)); $perPage=9;
$stmt=$pdo->prepare('SELECT COUNT(*) FROM products p WHERE '.implode(' AND ',$where)); $stmt->execute($params); $total=(int)$stmt->fetchColumn();
$stmt=$pdo->prepare('SELECT p.*, (SELECT image_url FROM product_images i WHERE i.product_id=p.id ORDER BY sort_order,id LIMIT 1) image_url FROM products p WHERE '.implode(' AND ',$where)." ORDER BY $sort LIMIT $perPage OFFSET ".(($pageNo-1)*$perPage)); $stmt->execute($params); $products=$stmt->fetchAll();
?>
<div class="page-heading"><div class="container"><div class="eyebrow">Bộ sưu tập Sneaker Hub</div><h1 class="section-title mb-0">Tất cả sản phẩm</h1></div></div>
<section class="section-space pt-4"><div class="container"><div class="row g-4">
<aside class="col-lg-3"><form class="filter-panel" method="get"><input type="hidden" name="page" value="products"><h5 class="fw-bold mb-3">Lọc sản phẩm</h5>
<label class="form-label">Tìm kiếm</label><input class="form-control mb-3" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Tên sản phẩm">
<label class="form-label">Danh mục</label><select class="form-select mb-3" name="category_id"><option value="">Tất cả</option><?php foreach($categories as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (($_GET['category_id']??'')==$c['id'])?'selected':'' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select>
<label class="form-label">Thương hiệu</label><select class="form-select mb-3" name="brand_id"><option value="">Tất cả</option><?php foreach($brands as $b): ?><option value="<?= (int)$b['id'] ?>" <?= (($_GET['brand_id']??'')==$b['id'])?'selected':'' ?>><?= e($b['name']) ?></option><?php endforeach; ?></select>
<div class="row g-2"><div class="col"><label class="form-label">Giá từ</label><input class="form-control" type="number" min="0" name="min" value="<?= e($_GET['min'] ?? '') ?>"></div><div class="col"><label class="form-label">Đến</label><input class="form-control" type="number" min="0" name="max" value="<?= e($_GET['max'] ?? '') ?>"></div></div>
<label class="form-label mt-3">Size</label><select class="form-select mb-3" name="size"><option value="">Tất cả</option><?php foreach(['39','40','41','42','43'] as $size): ?><option <?= (($_GET['size']??'')===$size)?'selected':'' ?>><?= $size ?></option><?php endforeach; ?></select>
<label class="form-label">Sắp xếp</label><select class="form-select mb-3" name="sort"><option value="">Mới nhất</option><option value="price_asc" <?= (($_GET['sort']??'')==='price_asc')?'selected':'' ?>>Giá thấp đến cao</option><option value="price_desc" <?= (($_GET['sort']??'')==='price_desc')?'selected':'' ?>>Giá cao đến thấp</option></select>
<button class="btn btn-dark w-100">Áp dụng bộ lọc</button><a class="btn btn-outline-dark w-100 mt-2" href="<?= e(url('products')) ?>">Xóa bộ lọc</a></form></aside>
<div class="col-lg-9"><p class="text-secondary">Tìm thấy <?= $total ?> sản phẩm</p><div class="row row-cols-2 row-cols-md-3 g-3 g-md-4"><?php foreach($products as $product): require __DIR__.'/../includes/product-card.php'; endforeach; ?></div>
<?php if (!$products): ?><div class="alert alert-light mt-3">Không tìm thấy sản phẩm phù hợp.</div><?php endif; ?>
<?php if($total>$perPage): ?><nav class="mt-4"><ul class="pagination"><?php for($i=1;$i<=ceil($total/$perPage);$i++): $query=$_GET; $query['p']=$i; ?><li class="page-item <?= $i===$pageNo?'active':'' ?>"><a class="page-link" href="<?= e(url('products',$query)) ?>"><?= $i ?></a></li><?php endfor; ?></ul></nav><?php endif; ?>
</div></div></div></section>
