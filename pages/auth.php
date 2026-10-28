<?php
$pageTitle = $page === 'register' ? 'Tạo tài khoản' : 'Đăng nhập';
if ($page === 'logout') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        $_SESSION = [];
        session_regenerate_id(true);
        set_flash('success', 'Bạn đã đăng xuất.');
    }
    redirect(url('home'));
}
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $pdo = db();
    if ($page === 'register') {
        $name = trim((string)($_POST['name'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        $phone = trim((string)($_POST['phone'] ?? ''));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) $errors[] = 'Họ tên cần từ 2 đến 120 ký tự.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email không hợp lệ.';
        if (strlen($password) < 8) $errors[] = 'Mật khẩu cần tối thiểu 8 ký tự.';
        if (strlen($phone) > 30) $errors[] = 'Số điện thoại không hợp lệ.';
        if (!$errors) {
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email=?');
            $stmt->execute([$email]);
            if ($stmt->fetch()) $errors[] = 'Email này đã được đăng ký.';
            else {
                $stmt=$pdo->prepare("INSERT INTO users(name,email,password,phone) VALUES(?,?,?,?)");
                $stmt->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT),$phone ?: null]);
                session_regenerate_id(true);
                $_SESSION['user']=['id'=>(int)$pdo->lastInsertId(),'name'=>$name,'email'=>$email,'role'=>'customer'];
                set_flash('success','Tạo tài khoản thành công. Chào mừng bạn!');
                redirect(url('home'));
            }
        }
    } else {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $stmt=$pdo->prepare('SELECT id,name,email,password,role FROM users WHERE email=? LIMIT 1');
        $stmt->execute([$email]); $user=$stmt->fetch();
        if ($user && password_verify((string)($_POST['password']??''),$user['password'])) {
            session_regenerate_id(true);
            unset($user['password']); $_SESSION['user']=$user;
            redirect(url('home'));
        }
        $errors[]='Email hoặc mật khẩu chưa chính xác.';
    }
}
?>
<section class="section-space"><div class="container"><div class="form-card">
<h1 class="section-title mb-2"><?= $page==='register'?'Tạo tài khoản':'Chào mừng trở lại' ?></h1><p class="text-secondary mb-4"><?= $page==='register'?'Đăng ký để lưu sản phẩm và theo dõi đơn hàng.':'Đăng nhập để tiếp tục mua sắm.' ?></p>
<?php foreach($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>
<form method="post"><?= csrf_field() ?>
<?php if($page==='register'): ?><label class="form-label">Họ và tên</label><input class="form-control mb-3" name="name" value="<?= e($_POST['name']??'') ?>" required maxlength="120"><?php endif; ?>
<label class="form-label">Email</label><input class="form-control mb-3" type="email" name="email" value="<?= e($_POST['email']??'') ?>" required maxlength="190">
<?php if($page==='register'): ?><label class="form-label">Số điện thoại</label><input class="form-control mb-3" name="phone" value="<?= e($_POST['phone']??'') ?>" maxlength="30"><?php endif; ?>
<label class="form-label">Mật khẩu</label><input class="form-control mb-4" type="password" name="password" required minlength="<?= $page==='register'?'8':'1' ?>">
<button class="btn btn-dark w-100"><?= $page==='register'?'Đăng ký':'Đăng nhập' ?></button></form>
<p class="text-center mt-4 mb-0"><?php if($page==='register'): ?>Đã có tài khoản? <a href="<?= e(url('login')) ?>">Đăng nhập</a><?php else: ?>Chưa có tài khoản? <a href="<?= e(url('register')) ?>">Đăng ký ngay</a><?php endif; ?></p>
</div></div></section>
