<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
$admin=require_admin();
require_once __DIR__ . '/../includes/order-management.php';
$pdo=db();
$allowedTabs=['dashboard','products','categories','brands','coupons','banners','orders','customers','staff'];
$tab=(string)($_GET['tab']??'dashboard');
if(!in_array($tab,$allowedTabs,true))$tab='dashboard';

// Lưu ảnh vào thư mục assets/images sau khi xác thực MIME và kích thước.
function admin_upload_image(string $field): ?string
{
    if(!isset($_FILES[$field]) || $_FILES[$field]['error']===UPLOAD_ERR_NO_FILE)return null;
    if($_FILES[$field]['error']!==UPLOAD_ERR_OK || $_FILES[$field]['size']>4*1024*1024)throw new RuntimeException('Ảnh tải lên bị lỗi hoặc vượt quá 4 MB.');
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($_FILES[$field]['tmp_name']);
    $extensions=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
    if(!isset($extensions[$mime]))throw new RuntimeException('Chỉ chấp nhận ảnh JPG, PNG hoặc WEBP.');
    $directory=__DIR__.'/../assets/images';
    if(!is_dir($directory) && !mkdir($directory,0755,true) && !is_dir($directory))throw new RuntimeException('Không thể tạo thư mục lưu ảnh.');
    $name=bin2hex(random_bytes(16)).'.'.$extensions[$mime];
    if(!move_uploaded_file($_FILES[$field]['tmp_name'],$directory.'/'.$name))throw new RuntimeException('Không thể lưu tệp ảnh.');
    return 'assets/images/'.$name;
}

if($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    $action=(string)($_POST['action']??'');
    try {
        $actionsByTab = ['products'=>['delete','save_product'], 'categories'=>['delete','save_simple'], 'brands'=>['delete','save_simple'], 'coupons'=>['delete','save_simple'], 'banners'=>['delete','save_simple'], 'orders'=>['order_status'], 'customers'=>['delete'], 'staff'=>['create_staff','reset_staff_password','delete_staff']];
        if (!in_array($action, $actionsByTab[$tab] ?? [], true)) throw new RuntimeException('Thao tác không hợp lệ cho mục này.');
        if($action==='create_staff') {
            $name=trim((string)($_POST['name']??''));
            $email=strtolower(trim((string)($_POST['email']??'')));
            $password=(string)($_POST['password']??'');
            if(mb_strlen($name)<2 || mb_strlen($name)>120 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>190 || strlen($password)<8) throw new RuntimeException('Họ tên, email hoặc mật khẩu nhân viên không hợp lệ (mật khẩu tối thiểu 8 ký tự).');
            $stmt=$pdo->prepare("INSERT INTO users(name,email,password,role) VALUES(?,?,?,'staff')");
            $stmt->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
            set_flash('success','Đã tạo tài khoản nhân viên.');
        } elseif($action==='reset_staff_password') {
            $password=(string)($_POST['password']??'');
            if(strlen($password)<8) throw new RuntimeException('Mật khẩu mới cần tối thiểu 8 ký tự.');
            $stmt=$pdo->prepare("UPDATE users SET password=? WHERE id=? AND role='staff'");
            $stmt->execute([password_hash($password,PASSWORD_DEFAULT),(int)($_POST['id']??0)]);
            if(!$stmt->rowCount()) throw new RuntimeException('Không tìm thấy nhân viên.');
            set_flash('success','Đã đặt lại mật khẩu nhân viên.');
        } elseif($action==='delete_staff') {
            $stmt=$pdo->prepare("DELETE FROM users WHERE id=? AND role='staff'");
            $stmt->execute([(int)($_POST['id']??0)]);
            if(!$stmt->rowCount()) throw new RuntimeException('Không tìm thấy nhân viên.');
            set_flash('success','Đã xóa tài khoản nhân viên.');
        } elseif($action==='delete') {
            $id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT);
            $tables=['products'=>'products','categories'=>'categories','brands'=>'brands','coupons'=>'coupons','banners'=>'banners','customers'=>'users'];
            if(!isset($tables[$tab]) || !$id)throw new RuntimeException('Yêu cầu xóa không hợp lệ.');
            if($tab==='customers'){$stmt=$pdo->prepare("DELETE FROM users WHERE id=? AND role='customer'");}
            else {$stmt=$pdo->prepare('DELETE FROM '.$tables[$tab].' WHERE id=?');}
            $stmt->execute([$id]);set_flash('success','Đã xóa dữ liệu.');
        } elseif($action==='save_product') {
            $id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT)?:null;
            $name=trim((string)($_POST['name']??''));$description=trim((string)($_POST['description']??''));
            $category=(int)($_POST['category_id']??0)?:null;$brand=(int)($_POST['brand_id']??0)?:null;
            $price=filter_var($_POST['price']??null,FILTER_VALIDATE_FLOAT);$sale=($_POST['sale_price']??'')===''?null:filter_var($_POST['sale_price'],FILTER_VALIDATE_FLOAT);
            if(mb_strlen($name)<2 || $price===false || $price<=0 || ($sale!==null && ($sale===false || $sale<=0 || $sale>$price)))throw new RuntimeException('Tên hoặc giá sản phẩm không hợp lệ.');
            $slug=iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$name);$slug=strtolower(trim((string)preg_replace('/[^a-zA-Z0-9]+/','-',$slug),'-'));
            if($slug==='')$slug='san-pham';
            $image=admin_upload_image('image');
            $pdo->beginTransaction();
            if($id) {
                $stmt=$pdo->prepare('UPDATE products SET name=?,slug=?,category_id=?,brand_id=?,description=?,price=?,sale_price=?,is_featured=?,is_new=?,is_active=? WHERE id=?');
                $stmt->execute([$name,$slug.'-'.$id,$category,$brand,$description,$price,$sale,(int)isset($_POST['is_featured']),(int)isset($_POST['is_new']),(int)isset($_POST['is_active']),$id]);
            } else {
                $stmt=$pdo->prepare('INSERT INTO products(name,slug,category_id,brand_id,description,price,sale_price,is_featured,is_new,is_active) VALUES(?,?,?,?,?,?,?,?,?,?)');
                $stmt->execute([$name,$slug.'-'.bin2hex(random_bytes(3)),$category,$brand,$description,$price,$sale,(int)isset($_POST['is_featured']),(int)isset($_POST['is_new']),(int)isset($_POST['is_active'])]);$id=(int)$pdo->lastInsertId();
            }
            if($image){$stmt=$pdo->prepare('INSERT INTO product_images(product_id,image_url,alt_text,sort_order) VALUES(?,?,?,0)');$stmt->execute([$id,$image,$name]);}
            $lines=preg_split('/\R/',trim((string)($_POST['variants']??'')))?:[];
            foreach($lines as $line) {
                if(trim($line)==='')continue;
                $parts=array_map('trim',explode(',',$line));
                if(count($parts)!==3 || !preg_match('/^[0-9A-Za-z.-]{1,20}$/',$parts[0]) || mb_strlen($parts[1])>60 || filter_var($parts[2],FILTER_VALIDATE_INT)===false || (int)$parts[2]<0)throw new RuntimeException('Biến thể không hợp lệ. Mỗi dòng theo mẫu: size,màu,tồn_kho.');
                $stmt=$pdo->prepare('INSERT INTO product_variants(product_id,size,color,stock) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE stock=VALUES(stock)');
                $stmt->execute([$id,$parts[0],$parts[1],(int)$parts[2]]);
            }
            $pdo->commit();set_flash('success','Đã lưu sản phẩm và các biến thể.');
        } elseif($action==='save_simple') {
            $editId=filter_var($_POST['id']??null,FILTER_VALIDATE_INT)?:null;
            if($tab==='categories') {
                $name=trim((string)($_POST['name']??''));if($name==='')throw new RuntimeException('Tên danh mục không được để trống.');
                if($editId){$stmt=$pdo->prepare('UPDATE categories SET name=?,description=? WHERE id=?');$stmt->execute([$name,trim((string)($_POST['description']??'')),$editId]);}
                else{$slug='cat-'.bin2hex(random_bytes(4));$stmt=$pdo->prepare('INSERT INTO categories(name,slug,description) VALUES(?,?,?)');$stmt->execute([$name,$slug,trim((string)($_POST['description']??''))]);}
            } elseif($tab==='brands') {
                $name=trim((string)($_POST['name']??''));if($name==='')throw new RuntimeException('Tên thương hiệu không được để trống.');
                if($editId){$stmt=$pdo->prepare('UPDATE brands SET name=? WHERE id=?');$stmt->execute([$name,$editId]);}
                else{$stmt=$pdo->prepare('INSERT INTO brands(name,slug) VALUES(?,?)');$stmt->execute([$name,'brand-'.bin2hex(random_bytes(4))]);}
            } elseif($tab==='coupons') {
                $code=strtoupper(trim((string)($_POST['code']??'')));$type=(string)($_POST['discount_type']??'percent');$value=filter_var($_POST['discount_value']??null,FILTER_VALIDATE_FLOAT);
                if(!preg_match('/^[A-Z0-9_-]{3,60}$/',$code) || !in_array($type,['percent','fixed'],true) || $value===false || $value<=0 || ($type==='percent' && $value>100))throw new RuntimeException('Thông tin mã giảm giá không hợp lệ.');
                $limit=($_POST['usage_limit']??'')===''?null:(int)$_POST['usage_limit'];$expiry=trim((string)($_POST['expires_at']??''))?:null;
                if($expiry!==null){$expiry=str_replace('T',' ',$expiry);if(strlen($expiry)===16)$expiry.=':00';}
                if($editId){$stmt=$pdo->prepare('UPDATE coupons SET code=?,discount_type=?,discount_value=?,min_order=?,usage_limit=?,expires_at=?,is_active=? WHERE id=?');$stmt->execute([$code,$type,$value,(float)($_POST['min_order']??0),$limit,$expiry,(int)isset($_POST['is_active']),$editId]);}
                else{$stmt=$pdo->prepare('INSERT INTO coupons(code,discount_type,discount_value,min_order,usage_limit,expires_at,is_active) VALUES(?,?,?,?,?,?,?)');$stmt->execute([$code,$type,$value,(float)($_POST['min_order']??0),$limit,$expiry,(int)isset($_POST['is_active'])]);}
            } elseif($tab==='banners') {
                $title=trim((string)($_POST['title']??''));$image=admin_upload_image('image')??trim((string)($_POST['image_url']??''));
                if($title==='' || !filter_var($image,FILTER_VALIDATE_URL) && !str_starts_with($image,'assets/images/'))throw new RuntimeException('Tiêu đề hoặc ảnh banner không hợp lệ.');
                if($editId){$stmt=$pdo->prepare('UPDATE banners SET title=?,subtitle=?,image_url=?,link_url=?,is_active=?,sort_order=? WHERE id=?');$stmt->execute([$title,trim((string)($_POST['subtitle']??'')),$image,trim((string)($_POST['link_url']??'')),(int)isset($_POST['is_active']),(int)($_POST['sort_order']??0),$editId]);}
                else{$stmt=$pdo->prepare('INSERT INTO banners(title,subtitle,image_url,link_url,is_active,sort_order) VALUES(?,?,?,?,?,?)');$stmt->execute([$title,trim((string)($_POST['subtitle']??'')),$image,trim((string)($_POST['link_url']??'')),(int)isset($_POST['is_active']),(int)($_POST['sort_order']??0)]);}
            } else throw new RuntimeException('Chức năng lưu không hợp lệ.');
            set_flash('success',$editId?'Đã cập nhật dữ liệu.':'Đã thêm dữ liệu.');
        } elseif($action==='order_status') {
            update_managed_order_status($pdo, (int)($_POST['id']??0), (string)($_POST['status']??''));
            set_flash('success','Đã cập nhật trạng thái đơn hàng.');
        } else throw new RuntimeException('Thao tác không hợp lệ.');
    } catch(Throwable $error) {
        if($pdo->inTransaction())$pdo->rollBack();
        if($error instanceof PDOException) {
            if((string)$error->getCode()==='23000')set_flash('danger','Dữ liệu bị trùng hoặc đang được sử dụng bởi dữ liệu khác.');
            else throw $error;
        } else set_flash('danger',$error->getMessage());
    }
    $filters = $tab === 'orders' ? array_intersect_key($_GET, array_flip(['q','status','date','p','id','customer_id'])) : [];
    redirect('index.php?' . http_build_query(['tab'=>$tab] + $filters));
}

$pageTitle='Quản trị | Sneaker Hub';
?><!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e($pageTitle) ?></title><link rel="icon" type="image/x-icon" href="../favicon.ico?v=<?= e(substr(hash_file('sha256', __DIR__ . '/../favicon.ico'), 0, 12)) ?>" sizes="16x16 32x32 48x48 64x64 128x128"><link href="../assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet"><link href="../assets/css/style.css?v=sales-2" rel="stylesheet"></head><body class="management bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark"><div class="container-fluid px-lg-4"><a class="navbar-brand fw-bold" href="index.php">SNEAKER HUB · ADMIN</a><div class="d-flex flex-wrap gap-2"><a class="btn btn-sm btn-outline-light" href="../index.php?page=profile">Tài khoản</a><a class="btn btn-sm btn-outline-light" href="../index.php">Xem cửa hàng</a><a class="btn btn-sm btn-outline-light" href="../index.php?page=login">Đổi tài khoản</a><form method="post" action="../index.php?page=logout"><?= csrf_field() ?><button class="btn btn-sm btn-light">Đăng xuất</button></form></div></div></nav>
<div class="container-fluid px-lg-4 py-4 management-shell"><div class="row g-4">
<aside class="col-lg-2"><div class="list-group shadow-sm"><?php foreach(['dashboard'=>'Tổng quan','products'=>'Sản phẩm','categories'=>'Danh mục','brands'=>'Thương hiệu','coupons'=>'Mã giảm giá','banners'=>'Banner','orders'=>'Đơn hàng','customers'=>'Khách hàng','staff'=>'Nhân viên'] as $key=>$label): ?><a class="list-group-item list-group-item-action <?= $tab===$key?'active':'' ?>" href="?tab=<?= e($key) ?>"><?= e($label) ?></a><?php endforeach; ?></div></aside>
<main class="col-lg-10"><div class="management-user"><div><div class="management-kicker">Quản trị viên</div><strong>Xin chào, <?= e($admin['name']) ?></strong></div><span class="status-pill status-completed">Đang đăng nhập</span></div><?php if($flash=take_flash()): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
<?php if($tab==='dashboard'):
$revenue=(float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status='completed'")->fetchColumn();
$orderCount=(int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$customerCount=(int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn();
$productCount=(int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$best=$pdo->query("SELECT d.product_name,SUM(d.quantity) sold FROM order_details d JOIN orders o ON o.id=d.order_id WHERE o.status<>'cancelled' GROUP BY d.product_name ORDER BY sold DESC LIMIT 5")->fetchAll();
?>
<h1 class="h3 fw-bold mb-4">Tổng quan cửa hàng</h1><div class="row g-3 mb-4"><?php foreach([['Doanh thu hoàn thành',money($revenue)],['Tổng đơn hàng',$orderCount],['Khách hàng',$customerCount],['Sản phẩm',$productCount]] as [$label,$value]): ?><div class="col-sm-6 col-xl-3"><div class="card border-0 shadow-sm metric-card"><div class="card-body"><div class="text-secondary"><?= e($label) ?></div><div class="fs-3 fw-bold mt-2"><?= e($value) ?></div></div></div></div><?php endforeach; ?></div><div class="card border-0 shadow-sm"><div class="card-body"><h5>Sản phẩm bán chạy</h5><?php if(!$best): ?><p class="text-secondary">Chưa có dữ liệu đơn hàng.</p><?php else: ?><table class="table"><thead><tr><th>Sản phẩm</th><th>Đã bán</th></tr></thead><tbody><?php foreach($best as $row): ?><tr><td><?= e($row['product_name']) ?></td><td><?= (int)$row['sold'] ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?></div></div>
<?php elseif($tab==='products'):
$categories=$pdo->query('SELECT id,name FROM categories ORDER BY name')->fetchAll();$brands=$pdo->query('SELECT id,name FROM brands ORDER BY name')->fetchAll();
$edit=null;$variants=[];if(isset($_GET['edit'])){$stmt=$pdo->prepare('SELECT * FROM products WHERE id=?');$stmt->execute([(int)$_GET['edit']]);$edit=$stmt->fetch();if($edit){$stmt=$pdo->prepare('SELECT * FROM product_variants WHERE product_id=? ORDER BY size,color');$stmt->execute([$edit['id']]);$variants=$stmt->fetchAll();}}
$list=$pdo->query('SELECT p.*,c.name category,b.name brand FROM products p LEFT JOIN categories c ON c.id=p.category_id LEFT JOIN brands b ON b.id=p.brand_id ORDER BY p.id DESC')->fetchAll();
?>
<h1 class="h3 fw-bold">Quản lý sản phẩm</h1><div class="card border-0 shadow-sm my-3"><div class="card-body"><h5><?= $edit?'Sửa sản phẩm':'Thêm sản phẩm' ?></h5>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="action" value="save_product"><input type="hidden" name="id" value="<?= (int)($edit['id']??0) ?>"><div class="row g-3">
<div class="col-md-6"><label class="form-label">Tên sản phẩm</label><input class="form-control" name="name" required value="<?= e($edit['name']??'') ?>"></div><div class="col-md-3"><label class="form-label">Danh mục</label><select class="form-select" name="category_id"><option value="">Chọn</option><?php foreach($categories as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (($edit['category_id']??'')==$c['id'])?'selected':'' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-3"><label class="form-label">Thương hiệu</label><select class="form-select" name="brand_id"><option value="">Chọn</option><?php foreach($brands as $b): ?><option value="<?= (int)$b['id'] ?>" <?= (($edit['brand_id']??'')==$b['id'])?'selected':'' ?>><?= e($b['name']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-3"><label class="form-label">Giá</label><input class="form-control" type="number" min="1" name="price" required value="<?= e($edit['price']??'') ?>"></div><div class="col-md-3"><label class="form-label">Giá ưu đãi</label><input class="form-control" type="number" min="1" name="sale_price" value="<?= e($edit['sale_price']??'') ?>"></div><div class="col-md-6"><label class="form-label">Ảnh sản phẩm (JPG/PNG/WEBP, tối đa 4MB)</label><input class="form-control" type="file" name="image" accept="image/jpeg,image/png,image/webp"></div>
<div class="col-12"><label class="form-label">Mô tả chi tiết sản phẩm</label><textarea class="form-control" name="description" rows="5" placeholder="Mô tả kiểu dáng, đặc điểm, cảm giác mang và mục đích sử dụng dựa trên thông tin sản phẩm thực tế."><?= e($edit['description']??'') ?></textarea><small class="text-secondary">Mô tả càng cụ thể, khách hàng càng dễ chọn đúng sản phẩm.</small></div>
<div class="col-12"><label class="form-label">Biến thể, mỗi dòng: size,màu,tồn_kho (<?= $edit?'chỉ thêm/cập nhật, không ghi đè dòng cũ':'ví dụ 40,Đen,10' ?>)</label><textarea class="form-control" name="variants" rows="3" placeholder="40,Đen,10&#10;41,Trắng,8"></textarea><?php if($variants): ?><small class="text-secondary">Hiện có: <?php foreach($variants as $v): ?><?= e($v['size'].'/'.$v['color'].' ('.$v['stock'].')') ?> · <?php endforeach; ?></small><?php endif; ?></div>
<div class="col-12 d-flex gap-3"><label><input type="checkbox" name="is_featured" <?= !isset($edit)||$edit['is_featured']?'checked':'' ?>> Nổi bật</label><label><input type="checkbox" name="is_new" <?= !isset($edit)||$edit['is_new']?'checked':'' ?>> Mới</label><label><input type="checkbox" name="is_active" <?= !isset($edit)||$edit['is_active']?'checked':'' ?>> Đang bán</label></div><div class="col-12"><button class="btn btn-dark">Lưu sản phẩm</button><?php if($edit): ?> <a href="?tab=products" class="btn btn-outline-secondary">Hủy sửa</a><?php endif; ?></div></div></form></div></div>
<div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Tên</th><th>Danh mục</th><th>Thương hiệu</th><th>Giá</th><th></th></tr></thead><tbody><?php foreach($list as $p): ?><tr><td><?= e($p['name']) ?></td><td><?= e($p['category']??'—') ?></td><td><?= e($p['brand']??'—') ?></td><td><?= e(money($p['sale_price']??$p['price'])) ?></td><td class="text-end"><a class="btn btn-sm btn-outline-dark" href="?tab=products&edit=<?= (int)$p['id'] ?>">Sửa</a> <form class="d-inline" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn btn-sm btn-outline-danger" data-confirm="Xóa sản phẩm này?">Xóa</button></form></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php elseif(in_array($tab,['categories','brands','coupons','banners'],true)):
$config=['categories'=>['Danh mục','name,description'],'brands'=>['Thương hiệu','name'],'coupons'=>['Mã giảm giá','code,discount_type,discount_value,min_order,usage_limit,expires_at,is_active'],'banners'=>['Banner','title,subtitle,image_url,link_url,is_active,sort_order']][$tab];
$rows=$pdo->query('SELECT * FROM '.$tab.' ORDER BY id DESC')->fetchAll();
$editSimple=null;if(isset($_GET['edit'])){$stmt=$pdo->prepare('SELECT * FROM '.$tab.' WHERE id=?');$stmt->execute([(int)$_GET['edit']]);$editSimple=$stmt->fetch()?:null;}
?>
<h1 class="h3 fw-bold mb-3">Quản lý <?= e($config[0]) ?></h1><div class="card border-0 shadow-sm mb-3"><div class="card-body"><form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="action" value="save_simple"><input type="hidden" name="id" value="<?= (int)($editSimple['id']??0) ?>"><div class="row g-2 align-items-end">
<?php if($tab==='categories'): ?><div class="col-md-4"><label class="form-label">Tên danh mục</label><input class="form-control" name="name" required value="<?= e($editSimple['name']??'') ?>"></div><div class="col-md-6"><label class="form-label">Mô tả</label><input class="form-control" name="description" value="<?= e($editSimple['description']??'') ?>"></div>
<?php elseif($tab==='brands'): ?><div class="col-md-6"><label class="form-label">Tên thương hiệu</label><input class="form-control" name="name" required value="<?= e($editSimple['name']??'') ?>"></div>
<?php elseif($tab==='coupons'): ?><div class="col-md-2"><label class="form-label">Mã</label><input class="form-control" name="code" required value="<?= e($editSimple['code']??'') ?>"></div><div class="col-md-2"><label class="form-label">Kiểu</label><select class="form-select" name="discount_type"><option value="percent" <?= ($editSimple['discount_type']??'percent')==='percent'?'selected':'' ?>>%</option><option value="fixed" <?= ($editSimple['discount_type']??'')==='fixed'?'selected':'' ?>>Số tiền</option></select></div><div class="col-md-2"><label class="form-label">Giá trị</label><input class="form-control" name="discount_value" type="number" min="1" required value="<?= e($editSimple['discount_value']??'') ?>"></div><div class="col-md-2"><label class="form-label">Đơn tối thiểu</label><input class="form-control" name="min_order" type="number" value="<?= e($editSimple['min_order']??0) ?>"></div><div class="col-md-2"><label class="form-label">Lượt dùng</label><input class="form-control" name="usage_limit" type="number" min="1" value="<?= e($editSimple['usage_limit']??'') ?>"></div><div class="col-md-2"><label class="form-label">Hết hạn</label><input class="form-control" name="expires_at" type="datetime-local" value="<?= e(isset($editSimple['expires_at'])?str_replace(' ','T',substr($editSimple['expires_at'],0,16)):'') ?>"></div><div class="col-12"><label><input type="checkbox" name="is_active" <?= !isset($editSimple)||$editSimple['is_active']?'checked':'' ?>> Đang hoạt động</label></div>
<?php else: ?><div class="col-md-3"><label class="form-label">Tiêu đề</label><input class="form-control" name="title" required value="<?= e($editSimple['title']??'') ?>"></div><div class="col-md-3"><label class="form-label">Mô tả ngắn</label><input class="form-control" name="subtitle" value="<?= e($editSimple['subtitle']??'') ?>"></div><div class="col-md-3"><label class="form-label">URL ảnh (hoặc tải tệp)</label><input class="form-control" name="image_url" type="text" value="<?= e($editSimple['image_url']??'') ?>"></div><div class="col-md-3"><label class="form-label">Tải ảnh mới</label><input class="form-control" name="image" type="file" accept="image/jpeg,image/png,image/webp"></div><div class="col-md-4"><label class="form-label">Liên kết</label><input class="form-control" name="link_url" value="<?= e($editSimple['link_url']??'') ?>"></div><div class="col-md-2"><label class="form-label">Thứ tự</label><input class="form-control" name="sort_order" type="number" value="<?= e($editSimple['sort_order']??0) ?>"></div><div class="col-md-2"><label><input type="checkbox" name="is_active" <?= !isset($editSimple)||$editSimple['is_active']?'checked':'' ?>> Hiển thị</label></div><?php endif; ?>
<div class="col-12 mt-2"><button class="btn btn-dark"><?= $editSimple?'Lưu thay đổi':'Thêm mới' ?></button><?php if($editSimple): ?> <a class="btn btn-outline-secondary" href="?tab=<?= e($tab) ?>">Hủy sửa</a><?php endif; ?></div></div></form></div></div>
<div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>ID</th><?php foreach(explode(',',$config[1]) as $column): ?><th><?= e($column) ?></th><?php endforeach; ?><th></th></tr></thead><tbody><?php foreach($rows as $row): ?><tr><td><?= (int)$row['id'] ?></td><?php foreach(explode(',',$config[1]) as $column): ?><td><?= e($row[$column]??'—') ?></td><?php endforeach; ?><td><a class="btn btn-sm btn-outline-dark" href="?tab=<?= e($tab) ?>&edit=<?= (int)$row['id'] ?>">Sửa</a> <form class="d-inline" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button class="btn btn-sm btn-outline-danger" data-confirm="Xóa mục này?">Xóa</button></form></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php elseif($tab==='orders'):
require __DIR__ . '/../includes/managed-orders-view.php';
?>
<?php elseif($tab==='customers'):
$rows=$pdo->query("SELECT id,name,email,phone,address,created_at FROM users WHERE role='customer' ORDER BY created_at DESC")->fetchAll();
?><h1 class="h3 fw-bold mb-3">Quản lý khách hàng</h1><div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table"><thead><tr><th>Họ tên</th><th>Email</th><th>Điện thoại</th><th>Địa chỉ</th><th>Ngày tham gia</th><th></th></tr></thead><tbody><?php foreach($rows as $row): ?><tr><td><?= e($row['name']) ?></td><td><?= e($row['email']) ?></td><td><?= e($row['phone']) ?></td><td><?= e($row['address']) ?></td><td><?= e($row['created_at']) ?></td><td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button class="btn btn-sm btn-outline-danger" data-confirm="Xóa tài khoản khách hàng này?">Xóa</button></form></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php elseif($tab==='staff'):
$staffRows=$pdo->query("SELECT id,name,email,created_at FROM users WHERE role='staff' ORDER BY id DESC")->fetchAll();
?>
<h1 class="h3 fw-bold mb-3">Quản lý nhân viên</h1>
<div class="card border-0 shadow-sm mb-3"><div class="card-body"><h5>Thêm nhân viên</h5>
<form method="post" class="row g-2 align-items-end"><?= csrf_field() ?><input type="hidden" name="action" value="create_staff">
<div class="col-md-4"><label class="form-label">Họ tên</label><input class="form-control" name="name" required maxlength="120"></div>
<div class="col-md-4"><label class="form-label">Email</label><input class="form-control" name="email" type="email" required maxlength="190"></div>
<div class="col-md-3"><label class="form-label">Mật khẩu</label><input class="form-control" name="password" type="password" required minlength="8" autocomplete="new-password"></div>
<div class="col-md-1"><button class="btn btn-dark">Thêm</button></div></form></div></div>
<div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Họ tên</th><th>Email</th><th>Ngày tạo</th><th>Đặt lại mật khẩu</th><th></th></tr></thead><tbody>
<?php if(!$staffRows): ?><tr><td colspan="5" class="text-secondary">Chưa có nhân viên.</td></tr><?php endif; ?>
<?php foreach($staffRows as $employee): ?><tr><td><?= e($employee['name']) ?></td><td><?= e($employee['email']) ?></td><td><?= e($employee['created_at']) ?></td><td>
<form method="post" class="staff-password-form"><?= csrf_field() ?><input type="hidden" name="action" value="reset_staff_password"><input type="hidden" name="id" value="<?= (int)$employee['id'] ?>"><input class="form-control form-control-sm staff-password-input" type="password" name="password" required minlength="8" autocomplete="new-password" aria-label="Mật khẩu mới" placeholder="Tối thiểu 8 ký tự"><button class="btn btn-sm btn-outline-dark staff-password-save">Lưu</button></form></td><td>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delete_staff"><input type="hidden" name="id" value="<?= (int)$employee['id'] ?>"><button class="btn btn-sm btn-outline-danger" data-confirm="Xóa tài khoản nhân viên này?">Xóa</button></form></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php endif; ?></main></div></div><script src="../assets/vendor/bootstrap/bootstrap.bundle.min.js"></script><script src="../assets/js/app.js?v=sales-2"></script></body></html>
