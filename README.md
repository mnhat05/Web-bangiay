# Sneaker Hub - Website bán giày

Ứng dụng PHP thuần, PDO và MySQL/MariaDB, chạy trên XAMPP. Yêu cầu PHP 8.1+ với PDO MySQL, Fileinfo và mbstring.

## 1. Cài đặt / nâng cấp trên XAMPP

1. Sao lưu thư mục web cũ, đặc biệt `assets/images/`, và xuất database `sneaker_store` từ phpMyAdmin nếu đã có dữ liệu.
2. Giải nén, chép thư mục `Web-bangiay` vào `C:\xampp\htdocs\Web-bangiay` (hoặc đường dẫn htdocs của máy). Nếu thay thế bản cũ, giữ lại ảnh tải lên và cấu hình DB riêng nếu có.
3. Bật Apache và MySQL trong XAMPP. Truy cập `http://localhost/phpmyadmin`.
   - **Cài mới:** Import `database.sql` từ màn hình chính phpMyAdmin. Tệp tạo CSDL và 42 sản phẩm mẫu. **Không import tệp này nếu muốn giữ dữ liệu cũ** vì nó DROP các bảng.
   - **Đã có CSDL sneaker_store:** không import `database.sql` vì tệp này xóa và tạo lại các bảng. Nếu database cũ chưa có vai trò `staff` hoặc chưa có tài khoản mẫu, hãy sao lưu dữ liệu rồi cập nhật schema/tài khoản phù hợp trong phpMyAdmin trước khi sử dụng. Có thể thêm sản phẩm mới trong Admin → Sản phẩm.
   - Giá, tồn kho và ảnh trong danh mục mẫu chỉ để minh họa; hãy xác minh và cập nhật theo sản phẩm thực tế trước khi mở bán.
4. Kiểm tra `config/config.php`: mặc định host `127.0.0.1`, database `sneaker_store`, user `root`, mật khẩu rỗng.
5. Nếu thư mục dự án nằm tại `htdocs\web-bangiay\Web-bangiay` như cấu hình hiện tại, mở `http://localhost/web-bangiay/Web-bangiay/` để vào thẳng trang chủ, không cần chọn thư mục. Nếu đã chép trực tiếp dự án vào `htdocs\Web-bangiay`, mở `http://localhost/Web-bangiay/`.

## 2. Đăng nhập và phân quyền

| Vai trò | Email mẫu | Mật khẩu mẫu | Đường dẫn |
|---|---|---|---|
| Admin | admin@shoeshop.local | Admin@12345 | http://localhost/web-bangiay/Web-bangiay/admin/ |
| Nhân viên | staff@shoeshop.local | Staff@12345 | http://localhost/web-bangiay/Web-bangiay/staff/ |
| Khách hàng | Tự đăng ký | Do người dùng đặt | http://localhost/web-bangiay/Web-bangiay/ |

Trang đăng nhập chung tự chuyển hướng theo vai trò; Admin và Nhân viên đăng nhập qua cùng form. Khách chưa đăng nhập bị đưa về trang đăng nhập, sai vai trò bị từ chối. Đăng ký công khai chỉ tạo tài khoản customer. Admin quản lý toàn bộ chức năng trước đây và tạo/đặt lại mật khẩu/xóa tài khoản nhân viên tại mục Nhân viên. Nhân viên xem danh sách và chi tiết đơn, cập nhật trạng thái; không có quyền vào Admin hoặc quản lý sản phẩm, khách hàng, mã giảm giá. Admin có thể xử lý đơn ngay tại khu vực Admin, không cần truy cập trang nhân viên.

Để bổ sung mô tả giúp khách chọn mua, vào Admin → Sản phẩm → Sửa sản phẩm và nhập thông tin chi tiết vào ô “Mô tả chi tiết sản phẩm”. Nội dung này hiển thị cùng thương hiệu và danh mục ở trang chi tiết sản phẩm; nên chỉ ghi thông tin đã xác nhận về sản phẩm.

Mật khẩu trên chỉ dùng thử ở localhost. Đổi mật khẩu sau khi đăng nhập qua mục Tài khoản; không triển khai công khai với tài khoản mẫu. Khi nâng cấp, đăng xuất phiên cũ và đăng nhập lại.

## 3. Kiểm tra sau khi cài đặt

- Đăng nhập Admin: vào dashboard, mục Nhân viên và Đơn hàng.
- Đăng xuất, đăng nhập nhân viên: vào trang Đơn hàng; thử mở `/admin/` (phải bị từ chối 403).
- Đăng ký khách hàng và thử truy cập `/admin/` hoặc `/staff/` (phải bị từ chối).
- Đặt một đơn hàng bằng khách hàng, sau đó đăng nhập nhân viên và cập nhật trạng thái. Kiểm tra lại bằng tài khoản khách hàng.

## 4. Cấu trúc

- `config/`: kết nối và cấu hình; `includes/`: hàm chung, xử lý đơn hàng và giao diện dùng chung.
- `pages/`: cửa hàng, đăng ký/đăng nhập và các chức năng mua hàng.
- `admin/`: quản trị; `staff/`: khu vực nhân viên.
- `assets/`: CSS/JS và ảnh tải lên; `database.sql`: tạo CSDL cùng 42 sản phẩm mẫu khi cài mới.

Bootstrap 5.3.6 được lưu cục bộ tại assets/vendor/bootstrap, nên giao diện và menu không phụ thuộc CDN. Phông Be Vietnam Pro cho nội dung và Manrope cho tiêu đề (Google Fonts) cần Internet; khi không tải được phông, giao diện dùng Segoe UI hoặc Arial. Ảnh tải lên lưu tại `assets/images/`. Chức năng liên hệ hiện vẫn như bản cũ, chưa có lưu nội dung liên hệ vào cơ sở dữ liệu.

## 5. Nâng cấp giao diện

Bản giao diện mới dùng màu xanh nước biển, bố cục responsive, phông Be Vietnam Pro cho nội dung và Manrope cho tiêu đề, danh mục lấy trực tiếp từ CSDL, thẻ sản phẩm, ảnh chi tiết có thể chọn, nút hiện/ẩn mật khẩu và giao diện quản trị/nhân viên đồng bộ. Không thay đổi schema hoặc tài khoản so với bản Admin_NhanVien. Nếu đang dùng bản đó và đăng nhập được thì chỉ thay mã nguồn, không cần import SQL lại. Giữ lại ảnh tải lên trong assets/images và cấu hình DB riêng.
