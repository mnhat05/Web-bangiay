<?php
$isBuyNow = ($_GET['mode'] ?? '') === 'buy-now';
$selection = $isBuyNow ? ($_SESSION['buy_now'] ?? null) : null;
if ($isBuyNow) {
    if (!is_array($selection) || !is_string($_GET['selection'] ?? null) || !hash_equals($selection['token'], $_GET['selection'])) {
        set_flash('warning', 'Vui lòng chọn lại sản phẩm bạn muốn mua.');
        redirect(url('products'));
    }
    if (!current_user()) {
        set_flash('warning', 'Vui lòng đăng nhập để tiếp tục mua hàng.');
        redirect(url('login', ['next' => 'buy-now', 'selection' => $selection['token']]));
    }
    if ($selection['user_id'] !== (int)current_user()['id']) {
        set_flash('warning', 'Vui lòng chọn lại sản phẩm bằng tài khoản hiện tại.');
        redirect(url('products'));
    }
}

$user = require_login();
$pdo = db();
$cartId = 0;
if (!$isBuyNow) {
    $stmt = $pdo->prepare('SELECT id FROM carts WHERE user_id=?');
    $stmt->execute([$user['id']]);
    $cartId = (int)$stmt->fetchColumn();
}

function checkout_items(PDO $pdo, int $cartId, ?array $selection, bool $lock = false): array
{
    $columns = 'v.id variant_id, v.size, v.color, v.stock, p.id product_id, p.name, p.price, p.sale_price, p.is_active';
    if ($selection) {
        $sql = "SELECT ? quantity, $columns FROM product_variants v JOIN products p ON p.id=v.product_id WHERE v.id=?";
        $params = [$selection['quantity'], $selection['variant_id']];
    } else {
        $sql = "SELECT ci.quantity, $columns FROM cart_items ci JOIN product_variants v ON v.id=ci.variant_id JOIN products p ON p.id=v.product_id WHERE ci.cart_id=? ORDER BY v.id";
        $params = [$cartId];
    }
    $stmt = $pdo->prepare($sql . ($lock ? ' FOR UPDATE' : ''));
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function checkout_subtotal(array $items): float
{
    $subtotal = 0;
    foreach ($items as $item) $subtotal += effective_price($item) * (int)$item['quantity'];
    return $subtotal;
}

function checkout_discount(PDO $pdo, string $code, float $subtotal, bool $lock = false): array
{
    if ($code === '') return [null, 0];
    $stmt = $pdo->prepare("SELECT * FROM coupons WHERE code=? AND is_active=1 AND (expires_at IS NULL OR expires_at>=NOW()) AND (usage_limit IS NULL OR used_count<usage_limit)" . ($lock ? ' FOR UPDATE' : ''));
    $stmt->execute([$code]);
    $coupon = $stmt->fetch();
    if (!$coupon || $subtotal < (float)$coupon['min_order']) {
        throw new RuntimeException('Mã giảm giá không hợp lệ hoặc chưa đạt giá trị đơn tối thiểu.');
    }
    $discount = $coupon['discount_type'] === 'percent'
        ? $subtotal * (float)$coupon['discount_value'] / 100
        : (float)$coupon['discount_value'];
    return [$coupon, min($subtotal, $discount)];
}

$items = checkout_items($pdo, $cartId, $selection);
if (!$items) {
    if ($isBuyNow) unset($_SESSION['buy_now']);
    set_flash('warning', $isBuyNow ? 'Sản phẩm đã thay đổi, vui lòng chọn lại.' : 'Giỏ hàng đang trống.');
    redirect(url($isBuyNow ? 'products' : 'cart'));
}
$backUrl = $isBuyNow ? url('product', ['id' => $items[0]['product_id']]) . '#purchase' : url('cart');
$checkoutUrl = $isBuyNow ? buy_now_url($selection) : url('checkout');
$subtotal = checkout_subtotal($items);
$errors = [];
$discount = 0;
$couponCode = '';

$stmt = $pdo->prepare('SELECT phone FROM users WHERE id=?');
$stmt->execute([$user['id']]);
$savedPhone = $stmt->fetchColumn();
$regions = json_decode(file_get_contents(__DIR__ . '/../assets/data/vietnam-addresses.json'), true, 512, JSON_THROW_ON_ERROR)['provinces'];
$provinces = array_column($regions, null, 'code');
$provinceCode = is_string($_POST['province'] ?? null) ? $_POST['province'] : '';
$wardCode = is_string($_POST['ward'] ?? null) ? $_POST['ward'] : '';
$province = $provinces[$provinceCode] ?? null;
$wards = $province ? array_column($province['wards'], null, 'code') : [];
$ward = $wards[$wardCode] ?? null;
$name = trim((string)($_POST['name'] ?? $user['name']));
$email = trim((string)($_POST['email'] ?? $user['email']));
$phone = trim((string)($_POST['phone'] ?? $savedPhone));
$addressDetail = trim((string)($_POST['address'] ?? ''));
$note = trim((string)($_POST['note'] ?? ''));
$payment = (string)($_POST['payment_method'] ?? 'cod');

$inventoryValid = true;
foreach ($items as $item) {
    if (!(int)$item['is_active'] || (int)$item['quantity'] < 1 || (int)$item['stock'] < (int)$item['quantity']) {
        $inventoryValid = false;
        break;
    }
}
if (!$inventoryValid) $errors[] = 'Một sản phẩm không còn đủ tồn kho hoặc đã ngừng bán. Vui lòng quay lại để chọn số lượng phù hợp.';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf($checkoutUrl);
    $couponCode = strtoupper(trim((string)($_POST['coupon'] ?? '')));
    if (mb_strlen($name) < 2 || mb_strlen($name) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190 || strlen($phone) < 7 || strlen($phone) > 30) {
        $errors[] = 'Vui lòng kiểm tra họ tên, email và số điện thoại.';
    }
    $address = '';
    if (!$province || !$ward || mb_strlen($addressDetail) < 3) {
        $errors[] = 'Vui lòng chọn tỉnh/thành phố, xã/phường và nhập số nhà, tên đường hoặc thôn/ấp.';
    } else {
        $address = $addressDetail . ', ' . $ward['name'] . ', ' . $province['name'];
        if (mb_strlen($address) > 500) $errors[] = 'Địa chỉ giao hàng quá dài.';
    }
    if (mb_strlen($note) > 1000) $errors[] = 'Ghi chú không được quá 1.000 ký tự.';
    if (!in_array($payment, ['cod', 'bank'], true)) $errors[] = 'Phương thức thanh toán không hợp lệ.';

    try {
        [, $discount] = checkout_discount($pdo, $couponCode, $subtotal);
    } catch (PDOException $error) {
        error_log($error->getMessage());
        $errors[] = 'Không thể kiểm tra mã giảm giá. Vui lòng thử lại.';
    } catch (RuntimeException $error) {
        $errors[] = $error->getMessage();
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $locked = checkout_items($pdo, $cartId, $selection, true);
            if (count($locked) !== count($items)) throw new RuntimeException('Đơn hàng đã thay đổi, vui lòng thử lại.');
            foreach ($locked as $index => $line) {
                if ((int)$line['variant_id'] !== (int)$items[$index]['variant_id'] || (int)$line['quantity'] !== (int)$items[$index]['quantity']) {
                    throw new RuntimeException('Đơn hàng đã thay đổi, vui lòng thử lại.');
                }
                if (!(int)$line['is_active'] || (int)$line['quantity'] < 1 || (int)$line['stock'] < (int)$line['quantity']) {
                    throw new RuntimeException('Một sản phẩm không còn đủ tồn kho, vui lòng chọn lại.');
                }
            }
            $lockedSubtotal = checkout_subtotal($locked);
            [$coupon, $lockedDiscount] = checkout_discount($pdo, $couponCode, $lockedSubtotal, true);
            $code = 'SH' . date('ymd') . strtoupper(bin2hex(random_bytes(3)));
            $stmt = $pdo->prepare('INSERT INTO orders(user_id,order_code,customer_name,customer_email,customer_phone,shipping_address,subtotal,discount,total,coupon_code,payment_method,note) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)');
            $stmt->execute([$user['id'], $code, $name, $email, $phone, $address, $lockedSubtotal, $lockedDiscount, $lockedSubtotal - $lockedDiscount, $couponCode ?: null, $payment, $note ?: null]);
            $orderId = (int)$pdo->lastInsertId();
            $detail = $pdo->prepare('INSERT INTO order_details(order_id,variant_id,product_name,size,color,unit_price,quantity) VALUES(?,?,?,?,?,?,?)');
            $stockUpdate = $pdo->prepare('UPDATE product_variants SET stock=stock-? WHERE id=? AND stock>=?');
            foreach ($locked as $line) {
                $detail->execute([$orderId, $line['variant_id'], $line['name'], $line['size'], $line['color'], effective_price($line), $line['quantity']]);
                $stockUpdate->execute([$line['quantity'], $line['variant_id'], $line['quantity']]);
                if ($stockUpdate->rowCount() !== 1) throw new RuntimeException('Tồn kho vừa thay đổi, vui lòng thử lại.');
            }
            if ($coupon) {
                $stmt = $pdo->prepare('UPDATE coupons SET used_count=used_count+1 WHERE id=? AND (usage_limit IS NULL OR used_count<usage_limit)');
                $stmt->execute([$coupon['id']]);
                if ($stmt->rowCount() !== 1) throw new RuntimeException('Mã giảm giá đã hết lượt sử dụng.');
            }
            if (!$isBuyNow) {
                $stmt = $pdo->prepare('DELETE FROM cart_items WHERE cart_id=?');
                $stmt->execute([$cartId]);
            }
            $pdo->commit();
            if ($isBuyNow) unset($_SESSION['buy_now']);
            set_flash('success', 'Đặt hàng thành công! Mã đơn hàng: ' . $code);
            redirect(url('orders'));
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($error instanceof PDOException) {
                error_log($error->getMessage());
                $errors[] = 'Không thể đặt hàng. Vui lòng thử lại.';
            } else {
                $errors[] = $error->getMessage();
            }
        }
    }
}
?>
<section class="section-space checkout-page">
  <div class="container">
    <a class="checkout-back" href="<?= e($backUrl) ?>">← <?= $isBuyNow ? 'Quay lại sản phẩm' : 'Quay lại giỏ hàng' ?></a>
    <h1 class="section-title my-3">Thanh toán</h1>
    <?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>
    <form method="post" action="<?= e($checkoutUrl) ?>">
      <?= csrf_field() ?>
      <div class="row g-4 align-items-start">
        <div class="col-lg-7">
          <div class="form-card checkout-form">
            <h2 class="h5 fw-bold mb-4">Thông tin giao hàng</h2>
            <div class="row g-3">
              <div class="col-md-6"><label class="form-label" for="shipping-name">Họ và tên</label><input class="form-control" id="shipping-name" name="name" required maxlength="120" autocomplete="name" value="<?= e($name) ?>"></div>
              <div class="col-md-6"><label class="form-label" for="shipping-phone">Số điện thoại</label><input class="form-control" id="shipping-phone" name="phone" required maxlength="30" type="tel" autocomplete="tel" value="<?= e($phone) ?>"></div>
              <div class="col-12"><label class="form-label" for="shipping-email">Email</label><input class="form-control" id="shipping-email" type="email" name="email" required maxlength="190" autocomplete="email" value="<?= e($email) ?>"></div>
              <div class="col-md-6">
                <label class="form-label" for="shipping-province">Tỉnh / Thành phố</label>
                <select class="form-select" id="shipping-province" name="province" required autocomplete="address-level1" data-province-select>
                  <option value="">Chọn tỉnh/thành phố</option>
                  <?php foreach ($regions as $region): ?><option value="<?= e($region['code']) ?>" <?= $provinceCode === $region['code'] ? 'selected' : '' ?>><?= e($region['name']) ?></option><?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="shipping-ward">Xã / Phường / Đặc khu</label>
                <select class="form-select" id="shipping-ward" name="ward" required autocomplete="address-level2" data-ward-select <?= $province ? '' : 'disabled' ?>>
                  <option value=""><?= $province ? 'Chọn xã/phường' : 'Hãy chọn tỉnh/thành phố trước' ?></option>
                  <?php foreach ($wards as $option): ?><option value="<?= e($option['code']) ?>" <?= $wardCode === $option['code'] ? 'selected' : '' ?>><?= e($option['name']) ?></option><?php endforeach; ?>
                </select>
              </div>
              <div class="col-12"><label class="form-label" for="shipping-address">Địa chỉ cụ thể</label><input class="form-control" id="shipping-address" name="address" maxlength="350" required autocomplete="street-address" placeholder="Số nhà, tên đường hoặc thôn/ấp" value="<?= e($addressDetail) ?>"></div>
              <div class="col-12"><label class="form-label" for="shipping-note">Ghi chú (không bắt buộc)</label><textarea class="form-control" id="shipping-note" name="note" rows="3" maxlength="1000" placeholder="Thời gian nhận hàng, hướng dẫn giao hàng..."><?= e($note) ?></textarea></div>
            </div>
          </div>
          <div class="form-card checkout-form mt-4">
            <h2 class="h5 fw-bold mb-3">Phương thức thanh toán</h2>
            <label class="checkout-payment"><input class="form-check-input" type="radio" name="payment_method" value="cod" required <?= $payment === 'cod' ? 'checked' : '' ?>><span>Thanh toán khi nhận hàng (COD)</span></label>
            <label class="checkout-payment"><input class="form-check-input" type="radio" name="payment_method" value="bank" required <?= $payment === 'bank' ? 'checked' : '' ?>><span>Chuyển khoản ngân hàng</span></label>
          </div>
        </div>
        <div class="col-lg-5">
          <div class="checkout-total checkout-order-summary">
            <h2 class="h5 fw-bold mb-3">Đơn hàng của bạn</h2>
            <?php foreach ($items as $item): ?>
              <div class="checkout-line"><div><strong><?= e($item['name']) ?></strong><small>Size <?= e($item['size']) ?> · <?= e($item['color']) ?> · SL <?= (int)$item['quantity'] ?></small></div><span><?= e(money(effective_price($item) * (int)$item['quantity'])) ?></span></div>
            <?php endforeach; ?>
            <label class="form-label mt-3" for="checkout-coupon">Mã giảm giá</label>
            <input class="form-control mb-3" id="checkout-coupon" name="coupon" maxlength="60" value="<?= e($couponCode) ?>" placeholder="Nhập mã giảm giá">
            <div class="d-flex justify-content-between mb-2"><span>Tạm tính</span><span><?= e(money($subtotal)) ?></span></div>
            <?php if ($discount > 0): ?><div class="d-flex justify-content-between mb-2 text-success"><span>Giảm giá</span><span>−<?= e(money($discount)) ?></span></div><?php endif; ?>
            <div class="checkout-grand-total"><span>Tổng cộng</span><strong><?= e(money(max(0, $subtotal - $discount))) ?></strong></div>
            <button type="submit" class="btn btn-dark w-100 py-3" <?= !$inventoryValid ? 'disabled' : '' ?>>Xác nhận đặt hàng</button>
            <small class="text-secondary d-block mt-2">Mã giảm giá được xác nhận khi đặt đơn.</small>
          </div>
        </div>
      </div>
    </form>
    <script type="application/json" id="shipping-regions"><?= json_encode($regions, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) ?></script>
  </div>
</section>
