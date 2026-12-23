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
$pendingBuyNow = $_SESSION['buy_now'] ?? null;
$resumeBuyNow = $portal === '' && ($_GET['next'] ?? '') === 'buy-now'
    && is_array($pendingBuyNow) && $pendingBuyNow['user_id'] === null
    && is_string($_GET['selection'] ?? null) && hash_equals($pendingBuyNow['token'], $_GET['selection']);
$continuation = $resumeBuyNow ? ['next' => 'buy-now', 'selection' => $pendingBuyNow['token']] : [];
$authUrl = url($page, $portal !== '' ? ['portal' => $portal] : $continuation);
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf($authUrl);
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
                if ($resumeBuyNow) {
                    $_SESSION['buy_now']['user_id'] = $_SESSION['user']['id'];
                    redirect(buy_now_url($_SESSION['buy_now']));
                }
                unset($_SESSION['buy_now']);
                redirect(url('home'));
            }
        }
    } else {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        $stmt=$pdo->prepare('SELECT id,name,email,password,role FROM users WHERE email=? LIMIT 1');
        $stmt->execute([$email]); $user=$stmt->fetch();
        $validPassword = $user && password_verify($password, $user['password']);
        if ($user && !$validPassword) {
            // Cho phép dán mật khẩu có khoảng trắng thừa, ưu tiên mật khẩu đã nhập nguyên văn.
            $trimmedPassword = trim($password, " \t\r\n");
            $validPassword = $trimmedPassword !== '' && $trimmedPassword !== $password
                && password_verify($trimmedPassword, $user['password']);
        }
        if ($validPassword) {
            if ($portal !== '' && $user['role'] !== $portal) {
                $errors[] = 'Tài khoản không có quyền đăng nhập khu vực ' . $portalLabel . '.';
            } elseif (in_array($user['role'], ['customer','admin','staff'], true)) {
                session_regenerate_id(true);
                unset($user['password'], $_SESSION['csrf_token']);
                $_SESSION['user']=$user;
                if ($resumeBuyNow) {
                    $_SESSION['buy_now']['user_id'] = (int)$user['id'];
                    redirect(buy_now_url($_SESSION['buy_now']));
                }
                if (($pendingBuyNow['user_id'] ?? null) !== (int)$user['id']) unset($_SESSION['buy_now']);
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
<?php if ($page === 'login' && ($signedInUser = current_user())): ?><p class="text-secondary mb-3">Đang đăng nhập với tài khoản <?= e($signedInUser['email']) ?>. Nhập thông tin bên dưới để đổi tài khoản.</p><?php endif; ?>
<form method="post" action="<?= e($authUrl) ?>"><?= csrf_field() ?>
<?php if($page==='register'): ?><label class="form-label">Họ và tên</label><input class="form-control mb-3" name="name" value="<?= e($_POST['name']??'') ?>" required maxlength="120"><?php endif; ?>
<label class="form-label">Email</label><input class="form-control mb-3" type="email" name="email" value="<?= e($_POST['email']??'') ?>" required maxlength="190">
<?php if($page==='register'): ?><label class="form-label">Số điện thoại</label><input class="form-control mb-3" name="phone" value="<?= e($_POST['phone']??'') ?>" maxlength="30"><?php endif; ?>
<label class="form-label">Mật khẩu</label><div class="password-field mb-4"><input class="form-control" id="auth-password" type="password" name="password" autocomplete="<?= $page==='register'?'new-password':'current-password' ?>" required minlength="<?= $page==='register'?'8':'1' ?>"><button type="button" class="password-toggle" data-password-toggle="auth-password" aria-pressed="false">Hiện</button></div>
<button class="btn btn-dark w-100"><?= $page==='register'?'Đăng ký':'Đăng nhập' ?></button></form>
<p class="text-center mt-4 mb-0"><?php if($page==='register'): ?>Đã có tài khoản? <a href="<?= e(url('login', $continuation)) ?>">Đăng nhập</a><?php elseif($portal !== ''): ?><a href="<?= e(url('login')) ?>">Đăng nhập tài khoản khác</a><?php else: ?>Chưa có tài khoản? <a href="<?= e(url('register', $continuation)) ?>">Đăng ký ngay</a><?php endif; ?></p>
</div></div></div></section>
