// Xác nhận các hành động có thể làm mất dữ liệu.
document.addEventListener('click', function (event) {
  const target = event.target.closest('[data-confirm]');
  if (target && !window.confirm(target.dataset.confirm || 'Bạn có chắc chắn?')) {
    event.preventDefault();
  }
});

// Chọn size và màu theo các biến thể có thật trong kho.
document.querySelectorAll('[data-product-purchase]').forEach(form => {
  const select = form.querySelector('[data-variant-select]');
  const picker = form.querySelector('[data-variant-picker]');
  const options = Array.from(select.options).filter(option => option.value);
  const variants = options.map(option => ({
    id: option.value,
    size: option.dataset.size,
    color: option.dataset.color,
    stock: Number(option.dataset.stock)
  }));
  const quantity = form.querySelector('[name="quantity"]');
  const feedback = form.querySelector('[data-stock-feedback]');
  const actions = form.querySelectorAll('[data-purchase-button]');
  let size = '';
  let color = '';

  function createOptions(container, values, onSelect) {
    return values.map(value => {
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'variant-option';
      button.textContent = value;
      button.setAttribute('aria-pressed', 'false');
      button.addEventListener('click', () => onSelect(value));
      container.append(button);
      return { value, button };
    });
  }

  const sizeOptions = createOptions(picker.querySelector('[data-size-options]'), [...new Set(variants.map(v => v.size))], value => {
    size = value;
    if (!variants.some(v => v.size === size && v.color === color && v.stock > 0)) color = '';
    const colors = variants.filter(v => v.size === size && v.stock > 0);
    if (colors.length === 1) color = colors[0].color;
    updateSelection();
  });
  const colorOptions = createOptions(picker.querySelector('[data-color-options]'), [...new Set(variants.map(v => v.color))], value => {
    color = value;
    updateSelection();
  });

  function updateSelection() {
    sizeOptions.forEach(({ value, button }) => {
      button.disabled = !variants.some(v => v.size === value && v.stock > 0);
      button.setAttribute('aria-pressed', String(size === value));
    });
    colorOptions.forEach(({ value, button }) => {
      button.disabled = !variants.some(v => v.color === value && (!size || v.size === size) && v.stock > 0);
      button.setAttribute('aria-pressed', String(color === value));
    });
    const selected = variants.find(v => v.size === size && v.color === color && v.stock > 0);
    select.value = selected ? selected.id : '';
    quantity.max = selected ? Math.min(10, selected.stock) : 10;
    if (Number(quantity.value) > Number(quantity.max)) quantity.value = quantity.max;
    actions.forEach(button => { button.disabled = !selected; });
    if (selected) feedback.textContent = 'Còn ' + selected.stock + ' đôi · Size ' + selected.size + ' · ' + selected.color;
    else feedback.textContent = variants.some(v => v.stock > 0) ? 'Chọn kích cỡ và màu sắc để mua hàng.' : 'Sản phẩm hiện đã hết hàng.';
  }

  form.querySelectorAll('[data-quantity-step]').forEach(button => {
    button.addEventListener('click', () => {
      const next = (Number(quantity.value) || 1) + Number(button.dataset.quantityStep);
      quantity.value = Math.min(Number(quantity.max), Math.max(1, next));
    });
  });
  form.addEventListener('submit', event => {
    if (!select.value) {
      event.preventDefault();
      feedback.textContent = 'Vui lòng chọn kích cỡ và màu sắc còn hàng.';
    }
  });
  // Giữ select để gửi đúng mã biến thể, hiển thị lựa chọn trực quan khi JS hoạt động.
  if (variants.length) {
    form.querySelector('[data-variant-fallback]').hidden = true;
    select.required = false;
    picker.hidden = false;
    updateSelection();
  }
});

// Danh mục địa chỉ đã đóng gói cùng website, không cần kết nối API bên ngoài.
const provinceSelect = document.querySelector('[data-province-select]');
const wardSelect = document.querySelector('[data-ward-select]');
const regionData = document.getElementById('shipping-regions');
if (provinceSelect && wardSelect && regionData) {
  const provinces = JSON.parse(regionData.textContent);
  function updateWards(selectedWard = '') {
    const province = provinces.find(region => region.code === provinceSelect.value);
    wardSelect.replaceChildren(new Option(province ? 'Chọn xã/phường' : 'Hãy chọn tỉnh/thành phố trước', ''));
    if (province) {
      const wards = [...province.wards].sort((a, b) => a.name.localeCompare(b.name, 'vi'));
      wards.forEach(ward => wardSelect.add(new Option(ward.name, ward.code)));
      if (wards.some(ward => ward.code === selectedWard)) wardSelect.value = selectedWard;
    }
    wardSelect.disabled = !province;
  }
  provinceSelect.addEventListener('change', () => updateWards());
  updateWards(wardSelect.value);
}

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
