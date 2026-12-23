</main>
<footer class="site-footer mt-5">
  <div class="container">
    <div class="footer-main py-4 py-lg-5">
      <div class="row g-4 g-xl-5 align-items-start">
      <div class="footer-brand col-12 col-md-6 col-lg-4">
        <a class="footer-logo d-inline-block fw-bold text-decoration-none" href="<?= e(url('home')) ?>">SNEAKER<span class="brand-dot">HUB.</span></a>
        <p>Tự tin sải bước, thể hiện chất riêng. Khám phá những đôi giày phù hợp với phong cách và nhu cầu của bạn.</p>
      </div>
      <nav class="footer-links col-6 col-md-6 col-lg-2" aria-label="Khám phá cửa hàng">
        <h2 class="h6 fw-bold mb-3">Khám phá</h2>
        <a href="<?= e(url('home')) ?>">Trang chủ</a>
        <a href="<?= e(url('products')) ?>">Tất cả sản phẩm</a>
        <a href="<?= e(url('about')) ?>">Về chúng tôi</a>
        <a href="<?= e(url('contact')) ?>">Liên hệ</a>
      </nav>
      <nav class="footer-links col-6 col-md-6 col-lg-3" aria-label="Hỗ trợ mua sắm">
        <h2 class="h6 fw-bold mb-3">Hỗ trợ mua sắm</h2>
        <a href="<?= e(url('cart')) ?>">Giỏ hàng</a>
        <a href="<?= e(url('orders')) ?>">Đơn hàng của tôi</a>
        <a href="<?= e(url('wishlist')) ?>">Sản phẩm yêu thích</a>
        <a href="<?= e(url('profile')) ?>">Tài khoản</a>
      </nav>
      <div class="footer-contact col-12 col-md-6 col-lg-3">
        <h2 class="h6 fw-bold mb-3">Thông tin liên hệ</h2>
        <a class="footer-hotline d-flex align-items-center justify-content-between rounded-3 p-3 text-decoration-none" href="tel:<?= e(SHOP_HOTLINE) ?>">
          <span class="footer-hotline-copy"><span class="d-block small">Hotline</span><strong class="d-block"><?= e(SHOP_HOTLINE) ?></strong></span>
          <span class="footer-hotline-arrow d-inline-flex align-items-center justify-content-center rounded-circle" aria-hidden="true">↗</span>
        </a>
        <div class="footer-contact-detail"><span class="d-block small">Email</span><a href="mailto:<?= e(SHOP_EMAIL) ?>"><?= e(SHOP_EMAIL) ?></a></div>
        <div class="footer-contact-detail"><span class="d-block small">Địa chỉ</span><address><?= e(SHOP_ADDRESS) ?></address></div>
      </div>
      </div>
    </div>
    <div class="footer-bottom d-flex flex-column flex-sm-row align-items-sm-center justify-content-between">
      <small>© <?= date('Y') ?> Sneaker Hub. Website bán giày trực tuyến.</small>
      <a class="footer-back-top" href="#top">Về đầu trang <span aria-hidden="true">↑</span></a>
    </div>
  </div>
</footer>
<script src="assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
<script src="assets/js/app.js?v=sales-2"></script>
</body></html>
