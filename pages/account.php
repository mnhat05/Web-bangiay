<?php
$user=require_login(); $pdo=db(); $errors=[];
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    $name=trim((string)($_POST['name']??'')); $phone=trim((string)($_POST['phone']??'')); $address=trim((string)($_POST['address']??''));
    $password=(string)($_POST['password']??'');
    if(mb_strlen($name)<2 || mb_strlen($name)>120) $errors[]='Họ tên cần từ 2 đến 120 ký tự.';
    if(strlen($phone)>30 || mb_strlen($address)>255) $errors[]='Số điện thoại hoặc địa chỉ quá dài.';
    if(!$errors) {
        if($password!=='') {
            if(strlen($password)<8) $errors[]='Mật khẩu mới cần tối thiểu 8 ký tự.';
            else {$stmt=$pdo->prepare('UPDATE users SET name=?,phone=?,address=?,password=? WHERE id=?');$stmt->execute([$name,$phone?:null,$address?:null,password_hash($password,PASSWORD_DEFAULT),$user['id']]);}
        } else {$stmt=$pdo->prepare('UPDATE users SET name=?,phone=?,address=? WHERE id=?');$stmt->execute([$name,$phone?:null,$address?:null,$user['id']]);}
        if(!$errors) {$_SESSION['user']['name']=$name;set_flash('success','Đã cập nhật thông tin cá nhân.');redirect(url('profile'));}
    }
}
$stmt=$pdo->prepare('SELECT name,email,phone,address FROM users WHERE id=?');$stmt->execute([$user['id']]);$profile=$stmt->fetch();
?>
<section class="section-space"><div class="container"><div class="form-card"><h1 class="section-title mb-4">Thông tin cá nhân</h1><?php foreach($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>
<form method="post"><?= csrf_field() ?><label class="form-label">Họ tên</label><input class="form-control mb-3" name="name" required maxlength="120" value="<?= e($profile['name']) ?>"><label class="form-label">Email</label><input class="form-control mb-3" value="<?= e($profile['email']) ?>" disabled><label class="form-label">Điện thoại</label><input class="form-control mb-3" name="phone" maxlength="30" value="<?= e($profile['phone']) ?>"><label class="form-label">Địa chỉ</label><textarea class="form-control mb-3" name="address" maxlength="255"><?= e($profile['address']) ?></textarea><label class="form-label">Mật khẩu mới (để trống nếu không đổi)</label><input class="form-control mb-4" type="password" name="password" minlength="8"><button class="btn btn-dark">Lưu thay đổi</button></form></div></div></section>
