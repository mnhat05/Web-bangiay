<?php
$pageTitle='Liên hệ | Sneaker Hub';
if($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();$name=trim((string)($_POST['name']??''));$email=trim((string)($_POST['email']??''));$message=trim((string)($_POST['message']??''));
    if(mb_strlen($name)>=2 && filter_var($email,FILTER_VALIDATE_EMAIL) && mb_strlen($message)>=10) set_flash('success','Cảm ơn bạn đã liên hệ. Chúng tôi sẽ phản hồi sớm!');
    else set_flash('danger','Vui lòng kiểm tra lại thông tin và nội dung (ít nhất 10 ký tự).');
    redirect(url('contact'));
}
?>
<section class="section-space contact-page">
  <div class="container">
    <div class="row g-4 g-lg-5 align-items-start">
      <div class="col-md-5">
        <div class="eyebrow">Chúng tôi luôn sẵn sàng hỗ trợ</div>
        <h1 class="section-title mt-2">Liên hệ với Sneaker Hub</h1>
        <p class="text-secondary">Đội ngũ của chúng tôi sẽ hỗ trợ bạn về sản phẩm, đơn hàng và đổi trả.</p>
        <div class="contact-details">
          <div class="contact-detail contact-detail-phone"><span>Hotline</span><a href="tel:<?= e(SHOP_HOTLINE) ?>"><?= e(SHOP_HOTLINE) ?> <span aria-hidden="true">↗</span></a></div>
          <div class="contact-detail"><span>Email</span><a href="mailto:<?= e(SHOP_EMAIL) ?>"><?= e(SHOP_EMAIL) ?></a></div>
          <div class="contact-detail"><span>Địa chỉ</span><address><?= e(SHOP_ADDRESS) ?></address></div>
        </div>
      </div>
      <div class="col-md-7">
        <form class="form-card contact-form" method="post">
          <?= csrf_field() ?>
          <h2 class="h5 fw-bold mb-4">Gửi liên hệ</h2>
          <label class="form-label" for="contact-name">Họ tên</label><input class="form-control mb-3" id="contact-name" name="name" autocomplete="name" required>
          <label class="form-label" for="contact-email">Email</label><input class="form-control mb-3" id="contact-email" name="email" type="email" autocomplete="email" required>
          <label class="form-label" for="contact-message">Nội dung</label><textarea class="form-control mb-3" id="contact-message" name="message" rows="5" minlength="10" required></textarea>
          <button class="btn btn-dark">Gửi liên hệ</button>
        </form>
      </div>
    </div>
  </div>
</section>
