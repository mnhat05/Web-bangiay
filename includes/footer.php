<?php
$footerCategories = db()->query('SELECT id,name FROM categories ORDER BY name LIMIT 4')->fetchAll();
$footerAccountUrl = current_user() ? url('profile') : url('login');
?>
</main>
<footer class="site-footer">
 <div class="container">
  <section class="footer-invite">
   <div>
    <span class="footer-eyebrow">Sneaker Hub · Chọn giày theo cách của bạn</span>
    <h2>Sẵn sàng cho bước đi tiếp theo?</h2>
    <p>Khám phá những lựa chọn phù hợp cho luyện tập, thi đấu và phong cách mỗi ngày.</p>
   </div>
   <a class="footer-cta" href="<?= e(url('products')) ?>">
    Xem bộ sưu tập
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 12h15M13 5l7 7-7 7"/></svg>
   </a>
  </section>

  <div class="footer-main row g-4 g-lg-5">
   <section class="col-lg-4 col-md-6">
    <a class="footer-logo" href="<?= e(url('home')) ?>" aria-label="Sneaker Hub - Trang chủ">SNEAKER<span>HUB.</span></a>
    <p class="footer-description">Sneaker Hub giúp bạn tìm kiếm và chọn mua giày thể thao phù hợp, từ chạy bộ, bóng rổ đến phong cách thường ngày.</p>
    <div class="footer-highlights">
     <span><b aria-hidden="true">✓</b> Nhiều phong cách</span>
     <span><b aria-hidden="true">✓</b> Lọc theo kích cỡ</span>
     <span><b aria-hidden="true">✓</b> Đặt hàng trực tuyến</span>
    </div>
   </section>

   <nav class="col-6 col-lg-2 col-md-3" aria-label="Danh mục sản phẩm">
    <h3 class="footer-heading">Danh mục</h3>
    <ul class="footer-links">
     <li><a href="<?= e(url('products')) ?>">Tất cả sản phẩm</a></li>
     <?php foreach ($footerCategories as $category): ?>
      <li><a href="<?= e(url('products', ['category_id' => (int)$category['id']])) ?>"><?= e($category['name']) ?></a></li>
     <?php endforeach; ?>
    </ul>
   </nav>

   <nav class="col-6 col-lg-2 col-md-3" aria-label="Liên kết hữu ích">
    <h3 class="footer-heading">Khám phá</h3>
    <ul class="footer-links">
     <li><a href="<?= e(url('about')) ?>">Về Sneaker Hub</a></li>
     <li><a href="<?= e(url('contact')) ?>">Liên hệ</a></li>
     <li><a href="<?= e($footerAccountUrl) ?>">Tài khoản</a></li>
     <li><a href="<?= e(url('orders')) ?>">Theo dõi đơn hàng</a></li>
     <li><a href="<?= e(url('cart')) ?>">Giỏ hàng</a></li>
    </ul>
   </nav>

   <section class="col-lg-4 col-md-6">
    <h3 class="footer-heading">Chúng tôi sẵn sàng hỗ trợ</h3>
    <ul class="footer-contact">
     <li>
      <span class="footer-contact-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M7 3h3l2 5-2.2 1.5a15 15 0 0 0 4.7 4.7L16 12l5 2v3c0 1.1-.9 2-2 2C10.7 19 5 13.3 5 6c0-1.7.7-3 2-3Z"/></svg></span>
      <span><small>Hotline</small><a href="tel:19001234">1900 1234</a></span>
     </li>
     <li>
      <span class="footer-contact-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/></svg></span>
      <span><small>Email</small><a href="mailto:hello@sneakerhub.local">hello@sneakerhub.local</a></span>
     </li>
     <li>
      <span class="footer-contact-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg></span>
      <span><small>Địa chỉ</small><span>123 Nguyễn Trãi, Quận 1, TP. Hồ Chí Minh</span></span>
     </li>
    </ul>
   </section>
  </div>

  <div class="footer-bottom">
   <small>© <?= date('Y') ?> Sneaker Hub. Website bán giày trực tuyến.</small>
   <div class="footer-payments" aria-label="Phương thức thanh toán">
    <span>Thanh toán khi nhận hàng</span>
    <span>Chuyển khoản ngân hàng</span>
   </div>
  </div>
 </div>
</footer>
<script src="assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
<script src="assets/js/app.js"></script>
</body></html>
