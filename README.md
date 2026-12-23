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
| Admin | `admin@shoeshop.local` | `Admin@12345` | http://localhost/web-bangiay/Web-bangiay/admin/ |
| Nhân viên | `staff@shoeshop.local` | `Staff@12345` | http://localhost/web-bangiay/Web-bangiay/staff/ |
| Khách hàng | Tự đăng ký | Do người dùng đặt | http://localhost/web-bangiay/Web-bangiay/ |

Trang đăng nhập chung tự chuyển hướng theo vai trò. Admin và Nhân viên đăng nhập qua cùng form, còn đăng ký công khai tạo tài khoản khách hàng. Mỗi khu vực kiểm tra vai trò và quyền thao tác tại máy chủ.

| Chức năng | Admin | Nhân viên |
|---|---|---|
| Tổng quan | Thống kê đầy đủ | Đơn hàng hôm nay, trạng thái đơn hàng và cảnh báo tồn kho |
| Đơn hàng | Xem, tìm kiếm, lọc và cập nhật trạng thái | Xem, tìm kiếm, lọc và cập nhật trạng thái |
| Sản phẩm và tồn kho | Quản lý sản phẩm, giá, ảnh, biến thể và tồn kho | Tra cứu sản phẩm, giá, size/màu và cập nhật số lượng của biến thể đang bán |
| Khách hàng | Xem danh sách và xóa tài khoản khách hàng | Tra cứu thông tin liên hệ và tìm đơn hàng để hỗ trợ khách |
| Danh mục, thương hiệu, banner, mã giảm giá | Quản lý | — |
| Tài khoản nhân viên | Tạo, đặt lại mật khẩu và xóa | — |

Hai tài khoản mẫu có sẵn ngay sau khi import `database.sql`. Mở [trang đăng nhập chung](http://localhost/web-bangiay/Web-bangiay/index.php?page=login) và dùng thông tin trong bảng trên. Để chuyển tài khoản trong khu vực Admin hoặc Nhân viên, chọn **Đổi tài khoản**. Tại cửa hàng, đăng xuất rồi đăng nhập lại bằng tài khoản khác. Khi mở khu vực không thuộc vai trò hiện tại, chọn **Đăng nhập bằng tài khoản khác** trên trang báo lỗi. Nếu phiên đăng nhập cũ hết hạn, trang sẽ yêu cầu nhập lại thông tin.

Để bổ sung mô tả giúp khách chọn mua, vào Admin → Sản phẩm → Sửa sản phẩm và nhập thông tin chi tiết vào ô “Mô tả chi tiết sản phẩm”. Nội dung này hiển thị cùng thương hiệu và danh mục ở trang chi tiết sản phẩm; nên chỉ ghi thông tin đã xác nhận về sản phẩm.

Mật khẩu trên chỉ dùng thử ở localhost. Đổi mật khẩu sau khi đăng nhập qua mục Tài khoản; không triển khai công khai với tài khoản mẫu. Khi nâng cấp, đăng xuất phiên cũ và đăng nhập lại.

## 3. Kiểm tra sau khi cài đặt

- Đăng nhập Admin: vào dashboard, mục Nhân viên và Đơn hàng.
- Đăng xuất, đăng nhập nhân viên: kiểm tra Tổng quan, Đơn hàng, Sản phẩm & tồn kho và Khách hàng. Thử mở `/admin/` (phải bị từ chối 403).
- Đăng ký khách hàng và thử truy cập `/admin/` hoặc `/staff/` (phải bị từ chối).
- Đặt một đơn hàng bằng khách hàng, sau đó đăng nhập nhân viên và cập nhật trạng thái. Kiểm tra lại bằng tài khoản khách hàng.
- Chọn size, màu và số lượng tại trang chi tiết sản phẩm rồi bấm **Mua ngay**. Kiểm tra trang thanh toán hiển thị đúng sản phẩm đã chọn. Chọn tỉnh/thành phố, xã/phường/đặc khu và nhập địa chỉ cụ thể để đặt hàng.

## 4. Cấu trúc

- `config/`: kết nối và cấu hình; `includes/`: hàm chung, xử lý đơn hàng và giao diện dùng chung.
- `pages/`: cửa hàng, đăng ký/đăng nhập và các chức năng mua hàng.
- `admin/`: quản trị; `staff/`: khu vực nhân viên.
- `assets/`: CSS/JS và ảnh tải lên; `database.sql`: tạo CSDL cùng 42 sản phẩm mẫu khi cài mới.

Bootstrap 5.3.6 được lưu cục bộ tại assets/vendor/bootstrap, nên giao diện và menu không phụ thuộc CDN. Phông Be Vietnam Pro cho nội dung và Manrope cho tiêu đề (Google Fonts) cần Internet; khi không tải được phông, giao diện dùng Segoe UI hoặc Arial. Ảnh tải lên lưu tại `assets/images/`. Chức năng liên hệ hiện vẫn như bản cũ, chưa có lưu nội dung liên hệ vào cơ sở dữ liệu.

## 5. Nâng cấp giao diện

Bản giao diện mới dùng màu xanh nước biển, bố cục responsive, phông Be Vietnam Pro cho nội dung và Manrope cho tiêu đề, danh mục lấy trực tiếp từ CSDL, thẻ sản phẩm, ảnh chi tiết có thể chọn, nút hiện/ẩn mật khẩu và giao diện quản trị/nhân viên đồng bộ. Không thay đổi schema hoặc tài khoản so với bản Admin_NhanVien. Nếu đang dùng bản đó và đăng nhập được thì chỉ thay mã nguồn, không cần import SQL lại. Giữ lại ảnh tải lên trong assets/images và cấu hình DB riêng.

Mục Mua theo thương hiệu trên trang chủ tự lấy các thương hiệu có sản phẩm đang bán. Thông tin hotline, email và địa chỉ cửa hàng dùng chung trong `config/config.php` để cập nhật đồng thời trang Liên hệ và chân trang.

## 6. Mua ngay và địa chỉ giao hàng

- Nút **Mua ngay** mở thanh toán cho phiên bản và số lượng đang chọn, giữ nguyên các sản phẩm trong giỏ hàng. Khách chưa đăng nhập sẽ được chuyển đến trang đăng nhập hoặc đăng ký rồi quay lại thanh toán.
- Địa chỉ giao hàng gồm tỉnh/thành phố, xã/phường/đặc khu phụ thuộc tỉnh đã chọn và địa chỉ cụ thể. Địa chỉ đầy đủ được lưu vào đơn hàng để khách hàng, Admin và nhân viên có thể xem lại.
- Dữ liệu địa chỉ trong `assets/data/vietnam-addresses.json` gồm 34 tỉnh/thành phố và 3.321 xã/phường/đặc khu, theo danh mục hành chính hai cấp. Dữ liệu được đóng gói vào website, có thể sử dụng trên localhost khi không có Internet. Nguồn [Địa Chỉ Việt](https://diachiviet.com/du-lieu-mo/), giấy phép [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/), dữ liệu theo văn bản đến 20/09/2026. Bản dữ liệu đã được rút gọn và nhóm xã/phường theo mã tỉnh để sử dụng trong biểu mẫu.
