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
$portal = $page === 'login' ? (string)($_GET['portal'] ?? '') : '';
if (!in_array($portal, ['admin','staff'], true)) $portal = '';
$portalLabel = $portal === 'admin' ? 'Quản trị viên' : ($portal === 'staff' ? 'Nhân viên' : '');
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
                $stmt=$pdo->prepare("INSERT INTO users(name,email,password,phone,role) VALUES(?,?,?,?,'customer')");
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
            if ($portal !== '' && $user['role'] !== $portal) {
                $errors[] = 'Tài khoản không có quyền đăng nhập khu vực ' . $portalLabel . '.';
            } elseif (in_array($user['role'], ['customer','admin','staff'], true)) {
                session_regenerate_id(true);
                unset($user['password'], $_SESSION['csrf_token']);
                $_SESSION['user']=$user;
                redirect(role_home($user['role']));
            } else {
                $errors[] = 'Vai trò tài khoản không hợp lệ.';
            }
        } else {
            $errors[]='Email hoặc mật khẩu chưa chính xác.';
        }
    }
}
?>
<section class="section-space auth-section"><div class="container"><div class="auth-shell"><div class="auth-intro"><div class="eyebrow">Sneaker Hub</div><h2><?= $portalLabel ? 'Khu vực quản lý' : 'Bước vào phong cách của bạn.' ?></h2><p><?= $portalLabel ? 'Đăng nhập an toàn để tiếp tục công việc theo quyền được cấp.' : 'Lưu sản phẩm yêu thích, mua sắm và theo dõi đơn hàng trong một tài khoản.' ?></p></div><div class="form-card">
<h1 class="section-title mb-2"><?= $page==='register'?'Tạo tài khoản':($portalLabel ? 'Đăng nhập · '.e($portalLabel) : 'Chào mừng trở lại') ?></h1><p class="text-secondary mb-4"><?= $page==='register'?'Đăng ký để lưu sản phẩm và theo dõi đơn hàng.':($portalLabel ? 'Đăng nhập bằng tài khoản được cấp quyền.' : 'Đăng nhập để mua sắm hoặc vào khu vực quản lý theo vai trò.') ?></p>
<?php foreach($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>
<form method="post"><?= csrf_field() ?>
<?php if($page==='register'): ?><label class="form-label">Họ và tên</label><input class="form-control mb-3" name="name" value="<?= e($_POST['name']??'') ?>" required maxlength="120"><?php endif; ?>
<label class="form-label">Email</label><input class="form-control mb-3" type="email" name="email" value="<?= e($_POST['email']??'') ?>" required maxlength="190">
<?php if($page==='register'): ?><label class="form-label">Số điện thoại</label><input class="form-control mb-3" name="phone" value="<?= e($_POST['phone']??'') ?>" maxlength="30"><?php endif; ?>
<label class="form-label">Mật khẩu</label><div class="password-field mb-4"><input class="form-control" id="auth-password" type="password" name="password" autocomplete="<?= $page==='register'?'new-password':'current-password' ?>" required minlength="<?= $page==='register'?'8':'1' ?>"><button type="button" class="password-toggle" data-password-toggle="auth-password" aria-pressed="false">Hiện</button></div>
<button class="btn btn-dark w-100"><?= $page==='register'?'Đăng ký':'Đăng nhập' ?></button></form>
<p class="text-center mt-4 mb-0"><?php if($page==='register'): ?>Đã có tài khoản? <a href="<?= e(url('login')) ?>">Đăng nhập</a><?php else: ?>Chưa có tài khoản? <a href="<?= e(url('register')) ?>">Đăng ký ngay</a><?php endif; ?></p>
</div></div></div></section>
