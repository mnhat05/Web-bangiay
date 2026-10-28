# Sneaker Hub - Website bán giày thể thao

Ứng dụng PHP thuần, PDO và MySQL/MariaDB, thiết kế để chạy trong XAMPP.

## Cài đặt trên XAMPP

1. Chép thư mục dự án vào `C:\xampp\htdocs\WEB-BAN-GIAY` (hoặc một thư mục con khác trong `htdocs`).
2. Mở XAMPP Control Panel và bật **Apache** cùng **MySQL**.
3. Truy cập `http://localhost/phpmyadmin`, chọn tab **Import**, chọn `database.sql`, rồi nhấn **Import**.
   - Tệp SQL tạo database `sneaker_store`, các bảng, 20 sản phẩm, danh mục/brand, mã ưu đãi, banner và tài khoản quản trị.
   - Khi import lại, script xóa rồi tạo lại các bảng trong database này; dữ liệu cũ của website sẽ bị thay thế.
4. Kiểm tra `config/config.php`. Giá trị mặc định cho XAMPP là host `127.0.0.1`, database `sneaker_store`, user `root`, mật khẩu rỗng.
5. Mở `http://localhost/WEB-BAN-GIAY/` để sử dụng website. Nếu tên thư mục khác, thay phần `WEB-BAN-GIAY` bằng tên thư mục thực tế.

## Tài khoản quản trị mẫu

- Email: `admin@shoeshop.local`
- Mật khẩu: `password`
- Đăng nhập ở trang cửa hàng, sau đó chọn **Quản trị** trong menu tài khoản hoặc mở `/admin/`.

Đây là thông tin demo công khai; hãy đổi mật khẩu ngay khi triển khai. Website cần PHP 8.0+ có PDO MySQL, Fileinfo và mbstring; XAMPP bản mới thường đã bật sẵn các extension này.

## Cấu trúc chính

- `config/`: cấu hình môi trường và kết nối PDO
- `includes/`: hàm bảo mật, header/footer và component dùng chung
- `pages/`: trang khách hàng và các luồng mua hàng
- `admin/`: khu vực quản trị, yêu cầu role `admin`
- `assets/`: CSS, JavaScript và nơi lưu ảnh tải lên
- `database.sql`: schema MySQL và dữ liệu mẫu

Ảnh sản phẩm mẫu dùng URL từ Unsplash; cần kết nối Internet để tải các ảnh minh họa đó. Ảnh do quản trị viên tải lên được lưu trong `assets/images/`.
