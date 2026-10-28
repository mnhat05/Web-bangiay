// Xác nhận các hành động có thể làm mất dữ liệu.
document.addEventListener('click', function (event) {
  const target = event.target.closest('[data-confirm]');
  if (target && !window.confirm(target.dataset.confirm || 'Bạn có chắc chắn?')) {
    event.preventDefault();
  }
});
