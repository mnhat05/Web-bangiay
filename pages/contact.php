<?php
$pageTitle='Liên hệ | Sneaker Hub';
if($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();$name=trim((string)($_POST['name']??''));$email=trim((string)($_POST['email']??''));$message=trim((string)($_POST['message']??''));
    if(mb_strlen($name)>=2 && filter_var($email,FILTER_VALIDATE_EMAIL) && mb_strlen($message)>=10) set_flash('success','Cảm ơn bạn đã liên hệ. Chúng tôi sẽ phản hồi sớm!');
    else set_flash('danger','Vui lòng kiểm tra lại thông tin và nội dung (ít nhất 10 ký tự).');
    redirect(url('contact'));
}
?>
<section class="section-space"><div class="container"><div class="row g-5"><div class="col-md-5"><div class="eyebrow">Chúng tôi luôn sẵn sàng hỗ trợ</div><h1 class="section-title mt-2">Liên hệ với Sneaker Hub</h1><p class="text-secondary">Đội ngũ của chúng tôi sẽ hỗ trợ bạn về sản phẩm, đơn hàng và đổi trả.</p><p><strong>Hotline:</strong> 1900 1234</p><p><strong>Email:</strong> hello@sneakerhub.local</p><p><strong>Địa chỉ:</strong> 123 Nguyễn Trãi, Quận 1, TP. Hồ Chí Minh</p></div><div class="col-md-7"><form class="form-card" method="post"><?= csrf_field() ?><label class="form-label">Họ tên</label><input class="form-control mb-3" name="name" required><label class="form-label">Email</label><input class="form-control mb-3" name="email" type="email" required><label class="form-label">Nội dung</label><textarea class="form-control mb-3" name="message" rows="5" minlength="10" required></textarea><button class="btn btn-dark">Gửi liên hệ</button></form></div></div></div></section>
