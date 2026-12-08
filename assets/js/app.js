// Xác nhận các hành động có thể làm mất dữ liệu.
document.addEventListener('click', function (event) {
  const target = event.target.closest('[data-confirm]');
  if (target && !window.confirm(target.dataset.confirm || 'Bạn có chắc chắn?')) {
    event.preventDefault();
  }
});

// Tương tác giao diện, không thay đổi dữ liệu hay quyền tài khoản.
document.addEventListener('click', function (event) {
  const toggle = event.target.closest('[data-password-toggle]');
  if (toggle) {
    const field = document.getElementById(toggle.dataset.passwordToggle);
    if (!field) return;
    const visible = field.type === 'password';
    field.type = visible ? 'text' : 'password';
    toggle.textContent = visible ? 'Ẩn' : 'Hiện';
    toggle.setAttribute('aria-pressed', String(visible));
  }
  const thumb = event.target.closest('[data-gallery-src]');
  if (thumb) {
    const main = document.getElementById('main-product-image');
    if (!main) return;
    main.src = thumb.dataset.gallerySrc;
    document.querySelectorAll('[data-gallery-src]').forEach(el => el.setAttribute('aria-pressed', String(el === thumb)));
  }
});
