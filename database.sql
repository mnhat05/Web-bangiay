-- Cơ sở dữ liệu website bán giày thể thao (MySQL 8.0+)
CREATE DATABASE IF NOT EXISTS sneaker_store CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sneaker_store;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS reviews, wishlists, order_details, orders, cart_items, carts,
  product_images, product_variants, products, coupons, banners, brands, categories, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  phone VARCHAR(30) NULL,
  address VARCHAR(255) NULL,
  role ENUM('customer','admin','staff') NOT NULL DEFAULT 'customer',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  slug VARCHAR(150) NOT NULL UNIQUE,
  description TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE brands (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  slug VARCHAR(150) NOT NULL UNIQUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE products (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id BIGINT UNSIGNED NULL,
  brand_id BIGINT UNSIGNED NULL,
  name VARCHAR(200) NOT NULL,
  slug VARCHAR(220) NOT NULL UNIQUE,
  description TEXT NULL,
  price DECIMAL(12,2) NOT NULL DEFAULT 0,
  sale_price DECIMAL(12,2) NULL,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  is_new TINYINT(1) NOT NULL DEFAULT 1,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
  CONSTRAINT fk_products_brand FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE SET NULL,
  INDEX idx_products_catalog (is_active, category_id, brand_id, price)
) ENGINE=InnoDB;

CREATE TABLE product_variants (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id BIGINT UNSIGNED NOT NULL,
  size VARCHAR(20) NOT NULL,
  color VARCHAR(60) NOT NULL DEFAULT 'Đen',
  stock INT UNSIGNED NOT NULL DEFAULT 0,
  CONSTRAINT fk_variants_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  UNIQUE KEY uq_product_variant (product_id, size, color)
) ENGINE=InnoDB;

CREATE TABLE product_images (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id BIGINT UNSIGNED NOT NULL,
  image_url VARCHAR(500) NOT NULL,
  alt_text VARCHAR(200) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  CONSTRAINT fk_images_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE carts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL UNIQUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_carts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE cart_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cart_id BIGINT UNSIGNED NOT NULL,
  variant_id BIGINT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_cart_items_cart FOREIGN KEY (cart_id) REFERENCES carts(id) ON DELETE CASCADE,
  CONSTRAINT fk_cart_items_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE CASCADE,
  UNIQUE KEY uq_cart_variant (cart_id, variant_id)
) ENGINE=InnoDB;

CREATE TABLE coupons (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(60) NOT NULL UNIQUE,
  discount_type ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
  discount_value DECIMAL(12,2) NOT NULL,
  min_order DECIMAL(12,2) NOT NULL DEFAULT 0,
  usage_limit INT UNSIGNED NULL,
  used_count INT UNSIGNED NOT NULL DEFAULT 0,
  expires_at DATETIME NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE orders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NULL,
  order_code VARCHAR(32) NOT NULL UNIQUE,
  customer_name VARCHAR(120) NOT NULL,
  customer_email VARCHAR(190) NOT NULL,
  customer_phone VARCHAR(30) NOT NULL,
  shipping_address VARCHAR(500) NOT NULL,
  subtotal DECIMAL(12,2) NOT NULL,
  discount DECIMAL(12,2) NOT NULL DEFAULT 0,
  total DECIMAL(12,2) NOT NULL,
  coupon_code VARCHAR(60) NULL,
  payment_method ENUM('cod','bank') NOT NULL DEFAULT 'cod',
  status ENUM('pending','shipping','completed','cancelled') NOT NULL DEFAULT 'pending',
  note TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_orders_status_date (status, created_at)
) ENGINE=InnoDB;

CREATE TABLE order_details (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  variant_id BIGINT UNSIGNED NULL,
  product_name VARCHAR(200) NOT NULL,
  size VARCHAR(20) NOT NULL,
  color VARCHAR(60) NOT NULL,
  unit_price DECIMAL(12,2) NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  CONSTRAINT fk_order_details_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_order_details_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE reviews (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  content TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_reviews_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  UNIQUE KEY uq_review_user_product (user_id, product_id)
) ENGINE=InnoDB;

CREATE TABLE wishlists (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_wishlists_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_wishlists_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  UNIQUE KEY uq_wishlist_item (user_id, product_id)
) ENGINE=InnoDB;

CREATE TABLE banners (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(180) NOT NULL,
  subtitle VARCHAR(255) NULL,
  image_url VARCHAR(500) NOT NULL,
  link_url VARCHAR(500) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO users (name, email, password, role)
VALUES ('Quản trị viên', 'admin@shoeshop.local', '$2y$12$afX523LABxYmVEcpRIv7mOy9a2.6TQ8EOyRNmkVIrF2HrrsbXbg0m', 'admin'),
       ('Nhân viên', 'staff@shoeshop.local', '$2y$12$J9Yu7rKIemyrwXrcr/sEye472RnvJEOSMX/BRdPdx/zFtfuYrP2uq', 'staff');
-- Tài khoản demo: admin@shoeshop.local / Admin@12345; staff@shoeshop.local / Staff@12345. Đổi mật khẩu sau khi đăng nhập.

INSERT INTO categories (name, slug, description) VALUES
('Giày chạy bộ', 'giay-chay-bo', 'Giày nhẹ êm cho chạy bộ và luyện tập.'),
('Giày bóng rổ', 'giay-bong-ro', 'Giày hỗ trợ chuyển động trên sân.'),
('Giày thời trang', 'giay-thoi-trang', 'Sneaker phong cách sử dụng hằng ngày.'),
('Giày tập luyện', 'giay-tap-luyen', 'Giày đa năng cho phòng tập và vận động.');

INSERT INTO brands (name, slug) VALUES
('Nike', 'nike'), ('Adidas', 'adidas'), ('Puma', 'puma'), ('New Balance', 'new-balance'), ('Converse', 'converse');

INSERT INTO products (category_id, brand_id, name, slug, description, price, sale_price, is_featured, is_new) VALUES
(1,1,'Nike Air Zoom Pegasus 40','nike-air-zoom-pegasus-40','Nike Air Zoom Pegasus 40 là giày chạy bộ với lớp đệm êm nhẹ, hỗ trợ từng bước chạy hằng ngày. Đây là lựa chọn dành cho người tìm một đôi giày để chạy bộ và luyện tập. Hãy chọn size, màu sắc phù hợp và kiểm tra tình trạng còn hàng trước khi đặt mua.',3290000,2890000,1,1),
(1,2,'Adidas Ultraboost Light','adidas-ultraboost-light','Adidas Ultraboost Light có đế Boost hoàn trả năng lượng và thân giày thoáng khí. Sản phẩm thuộc danh mục giày chạy bộ, phù hợp để tìm hiểu cho nhu cầu chạy bộ và luyện tập. Chọn size, màu sắc bên dưới để xem phiên bản và số lượng còn hàng.',4200000,3890000,1,1),
(1,4,'New Balance Fresh Foam 1080','new-balance-fresh-foam-1080','New Balance Fresh Foam 1080 sử dụng đệm Fresh Foam mềm mại, hướng đến những cung đường chạy dài. Sản phẩm thuộc danh mục giày chạy bộ; hãy cân nhắc nhu cầu và quãng đường tập luyện của bạn khi chọn mua. Chọn size, màu sắc bên dưới để kiểm tra tồn kho.',3750000,NULL,1,1),
(2,1,'Nike LeBron Witness 8','nike-lebron-witness-8','Nike LeBron Witness 8 có độ bám sân tốt cùng cấu trúc ổn định, thuộc danh mục giày bóng rổ. Mô tả này phù hợp cho người đang tìm giày phục vụ vận động trên sân; hãy kiểm tra size và màu còn hàng trước khi mua.',2850000,2490000,1,0),
(2,2,'Adidas Dame Certified 2','adidas-dame-certified-2','Adidas Dame Certified 2 có thiết kế linh hoạt dành cho các trận đấu tốc độ và thuộc danh mục giày bóng rổ. Hãy xem kỹ các lựa chọn size, màu sắc và tồn kho ở phần chọn phiên bản để tìm đôi giày phù hợp với nhu cầu của bạn.',2450000,NULL,0,1),
(3,2,'Adidas Samba OG','adidas-samba-og','Adidas Samba OG có thiết kế cổ điển, dễ phối đồ mỗi ngày. Đây là mẫu giày thời trang dành cho người yêu thích phong cách sneaker kinh điển. Kiểm tra size, màu sắc và tình trạng hàng bên dưới trước khi đặt mua.',2800000,NULL,1,1),
(3,3,'Puma Suede Classic XXI','puma-suede-classic-xxi','Puma Suede Classic XXI nổi bật với phom dáng kinh điển và chất liệu da lộn mềm. Sản phẩm thuộc danh mục giày thời trang; hãy cân nhắc cách phối đồ và nhu cầu sử dụng của bạn khi chọn mua. Chọn size, màu sắc phù hợp và xem tồn kho trước khi đặt hàng.',2100000,1890000,0,0),
(3,5,'Converse Chuck 70 High','converse-chuck-70-high','Converse Chuck 70 High là phiên bản cổ cao thuộc dòng Chuck 70, với đệm lót êm ái và thiết kế bền bỉ theo mô tả sản phẩm. Mẫu giày thuộc danh mục thời trang. Hãy kiểm tra lựa chọn size, màu sắc và tồn kho trước khi mua.',1950000,NULL,0,1),
(3,4,'New Balance 574 Core','new-balance-574-core','New Balance 574 Core kết hợp đệm ENCAP êm ái với phong cách retro đặc trưng. Mẫu giày thuộc danh mục thời trang và phù hợp để tham khảo nếu bạn yêu thích kiểu dáng cổ điển. Chọn size, màu sắc bên dưới để xem tình trạng còn hàng.',2650000,2390000,1,0),
(1,1,'Nike Revolution 7','nike-revolution-7','Nike Revolution 7 là lựa chọn nhẹ nhàng cho những buổi chạy đầu tiên. Sản phẩm thuộc danh mục giày chạy bộ, hướng đến người đang tìm giày cho các buổi chạy và luyện tập. Hãy chọn size, màu sắc phù hợp và kiểm tra tồn kho trước khi đặt mua.',1790000,1590000,0,1),
(1,2,'Adidas Runfalcon 3.0','adidas-runfalcon-3','Adidas Runfalcon 3.0 được mô tả là thoải mái và bền bỉ trong các hoạt động hằng ngày. Sản phẩm thuộc danh mục giày chạy bộ; hãy cân nhắc mục đích sử dụng của bạn khi chọn mua. Chọn size, màu sắc bên dưới để kiểm tra phiên bản còn hàng.',1650000,NULL,0,0),
(4,3,'Puma PWRFrame TR 3','puma-pwrframe-tr-3','Puma PWRFrame TR 3 có thiết kế ổn định cho các bài tập cường độ cao. Đây là mẫu thuộc danh mục giày tập luyện, dành cho người đang tìm giày phục vụ các buổi vận động và tập luyện. Hãy kiểm tra size, màu sắc và tồn kho trước khi đặt hàng.',2650000,2290000,0,1),
(4,1,'Nike Metcon 9','nike-metcon-9','Nike Metcon 9 có đế vững chắc và thân giày bền bỉ khi tập luyện. Sản phẩm thuộc danh mục giày tập luyện, phù hợp để tham khảo cho các buổi tập cần sự ổn định. Chọn size, màu sắc ở phần bên dưới để kiểm tra hàng còn sẵn.',3850000,NULL,1,1),
(3,3,'Puma RS-X Efekt','puma-rs-x-efekt','Puma RS-X Efekt có phong cách chunky nổi bật cùng phần đệm êm. Mẫu giày thuộc danh mục thời trang và phù hợp để tham khảo nếu bạn yêu thích kiểu dáng sneaker cá tính. Chọn size, màu sắc phù hợp rồi kiểm tra tồn kho trước khi đặt hàng.',3100000,NULL,1,1),
(1,4,'New Balance 880v14','new-balance-880v14','New Balance 880v14 hướng đến độ bền, cân bằng giữa sự êm ái và ổn định. Sản phẩm thuộc danh mục giày chạy bộ; hãy cân nhắc nhu cầu chạy và luyện tập của bạn khi chọn mua. Kiểm tra các size, màu sắc còn hàng ở phần chọn phiên bản.',3450000,3190000,0,1),
(3,5,'Converse Run Star Hike','converse-run-star-hike','Converse Run Star Hike gây chú ý với phần đế răng cưa cá tính trên phom Chuck Taylor. Mẫu giày thuộc danh mục thời trang và dành cho người yêu thích thiết kế nổi bật. Hãy chọn size, màu sắc đang có và kiểm tra tồn kho trước khi đặt mua.',2550000,NULL,0,0),
(1,1,'Nike Structure 25','nike-structure-25','Nike Structure 25 là giày chạy bộ dành cho người quan tâm đến cảm giác nâng đỡ và sự ổn định trong mỗi buổi chạy. Sản phẩm thuộc danh mục chạy bộ; xem thông tin size, màu sắc và tồn kho trước khi đặt mua.',3690000,NULL,0,1),
(1,1,'Nike ZoomX Invincible Run 3','nike-zoomx-invincible-run-3','Nike ZoomX Invincible Run 3 thuộc dòng giày chạy bộ ZoomX của Nike. Mẫu giày dành cho người đang tìm lựa chọn cho các buổi chạy và luyện tập; hãy kiểm tra size, màu sắc và hàng còn trước khi đặt mua.',4590000,4290000,1,1),
(2,1,'Nike Sabrina 1','nike-sabrina-1','Nike Sabrina 1 là giày bóng rổ thuộc dòng Sabrina. Sản phẩm phù hợp để tham khảo cho người chơi bóng rổ đang tìm một mẫu giày mang dấu ấn riêng của Nike; chọn size, màu sắc và kiểm tra tồn kho trước khi mua.',3490000,NULL,0,1),
(2,1,'Nike Giannis Immortality 3','nike-giannis-immortality-3','Nike Giannis Immortality 3 thuộc danh mục giày bóng rổ và mang tên dòng giày gắn với Giannis Antetokounmpo. Hãy tham khảo mẫu này nếu bạn cần giày cho hoạt động bóng rổ, đồng thời kiểm tra size, màu sắc và tồn kho trước khi đặt hàng.',2690000,2390000,0,1),
(3,1,'Nike Dunk Low Retro','nike-dunk-low-retro','Nike Dunk Low Retro có phom cổ thấp và phong cách sneaker lấy cảm hứng từ dòng Dunk. Sản phẩm thuộc danh mục giày thời trang, phù hợp tham khảo cho trang phục thường ngày; chọn size, màu sắc và xem tồn kho trước khi mua.',2990000,NULL,1,1),
(1,2,'Adidas Adizero Boston 12','adidas-adizero-boston-12','Adidas Adizero Boston 12 là giày chạy bộ thuộc dòng Adizero. Mẫu này phù hợp để tìm hiểu cho các buổi chạy và luyện tập; hãy xem size, màu sắc, tồn kho và chọn theo nhu cầu sử dụng của bạn.',3790000,3490000,0,1),
(1,2,'Adidas Supernova Rise','adidas-supernova-rise','Adidas Supernova Rise là mẫu giày chạy bộ dành cho các buổi chạy thường ngày. Sản phẩm thuộc dòng Supernova của Adidas; hãy kiểm tra size, màu sắc và tồn kho để chọn phiên bản phù hợp.',3290000,NULL,0,1),
(1,2,'Adidas Adizero Adios 8','adidas-adizero-adios-8','Adidas Adizero Adios 8 thuộc dòng Adizero và danh mục giày chạy bộ. Mẫu giày dành cho người đang tìm lựa chọn cho chạy bộ và luyện tập; kiểm tra size, màu sắc và hàng còn trước khi đặt mua.',3490000,3190000,0,1),
(2,2,'Adidas Harden Vol. 8','adidas-harden-vol-8','Adidas Harden Vol. 8 là mẫu giày bóng rổ thuộc dòng Harden. Thiết kế hướng đến người chơi bóng rổ và yêu thích dòng giày gắn với James Harden; hãy chọn size, màu sắc và xem tồn kho trước khi mua.',4290000,NULL,1,1),
(3,2,'Adidas Campus 00s','adidas-campus-00s','Adidas Campus 00s mang phom dáng cổ điển với phong cách streetwear đặc trưng của dòng Campus. Sản phẩm thuộc danh mục giày thời trang, dễ tham khảo cho trang phục thường ngày; hãy xem size, màu sắc và tồn kho trước khi đặt hàng.',2890000,2590000,1,1),
(4,2,'Adidas Rapidmove ADV','adidas-rapidmove-adv','Adidas Rapidmove ADV thuộc danh mục giày tập luyện, dành cho người cần một mẫu giày phục vụ vận động trong phòng tập. Chọn size, màu sắc phù hợp và kiểm tra số lượng còn hàng trước khi mua.',2790000,NULL,0,1),
(1,3,'Puma Velocity Nitro 3','puma-velocity-nitro-3','Puma Velocity Nitro 3 là giày chạy bộ thuộc dòng Velocity Nitro. Mẫu này dành cho người tìm giày để chạy và luyện tập thường xuyên; hãy kiểm tra size, màu sắc cùng tình trạng tồn kho trước khi đặt mua.',3290000,2990000,0,1),
(1,3,'Puma Deviate Nitro 2','puma-deviate-nitro-2','Puma Deviate Nitro 2 thuộc dòng giày chạy bộ Deviate Nitro của Puma. Sản phẩm phù hợp để tham khảo cho nhu cầu chạy bộ và tập luyện; hãy chọn size, màu sắc và kiểm tra tồn kho trước khi mua.',3990000,NULL,1,1),
(1,3,'Puma ForeverRun Nitro','puma-foreverrun-nitro','Puma ForeverRun Nitro là mẫu giày chạy bộ thuộc dòng ForeverRun Nitro. Người mua có thể tham khảo sản phẩm cho các buổi chạy và luyện tập; kiểm tra size, màu sắc và số lượng còn hàng trước khi đặt mua.',3590000,3290000,0,1),
(2,3,'Puma All Pro Nitro','puma-all-pro-nitro','Puma All Pro Nitro thuộc danh mục giày bóng rổ. Đây là lựa chọn để người chơi bóng rổ tham khảo trong bộ sưu tập Puma; vui lòng kiểm tra size, màu sắc và tồn kho trước khi đặt hàng.',3790000,NULL,0,1),
(2,3,'Puma MB.03','puma-mb-03','Puma MB.03 là mẫu giày bóng rổ thuộc dòng MB gắn với LaMelo Ball. Sản phẩm phù hợp để tham khảo nếu bạn yêu thích dòng giày này; hãy xem size, màu sắc và tồn kho trước khi mua.',4290000,3990000,1,1),
(3,3,'Puma Palermo','puma-palermo','Puma Palermo là mẫu sneaker phong cách terrace cổ điển của Puma. Sản phẩm thuộc danh mục giày thời trang, phù hợp tham khảo cho phong cách thường ngày; hãy chọn size, màu sắc và kiểm tra tồn kho.',2590000,NULL,0,1),
(1,4,'New Balance FuelCell Rebel v4','new-balance-fuelcell-rebel-v4','New Balance FuelCell Rebel v4 thuộc dòng giày chạy bộ Rebel. Mẫu giày dành cho người tìm lựa chọn cho các buổi chạy và luyện tập; chọn size, màu sắc phù hợp và kiểm tra hàng còn trước khi đặt mua.',3690000,3390000,0,1),
(1,4,'New Balance Fresh Foam X More v4','new-balance-fresh-foam-x-more-v4','New Balance Fresh Foam X More v4 thuộc dòng giày chạy bộ Fresh Foam X More. Sản phẩm dành cho người đang tìm một mẫu giày phục vụ chạy bộ và luyện tập; hãy chọn size, màu sắc và xem số lượng còn hàng.',4290000,3990000,0,1),
(2,4,'New Balance Hesi Low v2','new-balance-hesi-low-v2','New Balance Hesi Low v2 thuộc danh mục giày bóng rổ và có thiết kế cổ thấp theo tên dòng sản phẩm. Mẫu giày dành cho người chơi bóng rổ; hãy xem size, màu sắc và hàng còn trước khi đặt mua.',3290000,2990000,0,1),
(3,4,'New Balance 327','new-balance-327','New Balance 327 là mẫu sneaker mang phong cách retro của New Balance. Sản phẩm thuộc danh mục giày thời trang, phù hợp để tham khảo cho nhu cầu phối đồ thường ngày; chọn size, màu sắc và kiểm tra tồn kho.',2990000,NULL,1,1),
(3,5,'Converse Chuck Taylor All Star Low Top','converse-chuck-taylor-all-star-low-top','Converse Chuck Taylor All Star Low Top là mẫu sneaker cổ thấp thuộc dòng Chuck Taylor All Star. Sản phẩm thuộc danh mục thời trang và phù hợp tham khảo cho phong cách thường ngày; hãy chọn size, màu sắc và kiểm tra tình trạng còn hàng.',1590000,1390000,0,1),
(3,5,'Converse Chuck Taylor All Star High Top','converse-chuck-taylor-all-star-high-top','Converse Chuck Taylor All Star High Top là phiên bản cổ cao thuộc dòng Chuck Taylor All Star. Mẫu giày thuộc danh mục thời trang; hãy chọn size, màu sắc đang có và kiểm tra tồn kho trước khi đặt mua.',1690000,NULL,0,1),
(3,5,'Converse One Star Pro','converse-one-star-pro','Converse One Star Pro là mẫu sneaker thuộc dòng One Star Pro của Converse. Sản phẩm được xếp danh mục thời trang, phù hợp để tham khảo cho phong cách thường ngày; vui lòng xem size, màu sắc và tồn kho trước khi mua.',1890000,1690000,0,1),
(2,5,'Converse Weapon CX','converse-weapon-cx','Converse Weapon CX thuộc danh mục giày bóng rổ và gợi nhắc dòng Weapon gắn với lịch sử bóng rổ của Converse. Đây là lựa chọn để tham khảo cho người yêu thích phong cách bóng rổ; hãy xem size, màu sắc và tồn kho trước khi mua.',2890000,NULL,0,1),
(3,5,'Converse Chuck Taylor All Star Move','converse-chuck-taylor-all-star-move','Converse Chuck Taylor All Star Move là mẫu thuộc dòng Chuck Taylor All Star với thiết kế đế platform theo tên phiên bản Move. Sản phẩm thuộc danh mục thời trang; hãy kiểm tra size, màu sắc và tồn kho để chọn phiên bản phù hợp.',1890000,1690000,0,1);

INSERT INTO product_variants (product_id, size, color, stock)
SELECT p.id, sizes.size, colors.color, 8
FROM products p
CROSS JOIN (SELECT '39' AS size UNION ALL SELECT '40' UNION ALL SELECT '41' UNION ALL SELECT '42' UNION ALL SELECT '43') sizes
CROSS JOIN (SELECT 'Đen' AS color UNION ALL SELECT 'Trắng') colors;

INSERT INTO product_images (product_id, image_url, alt_text, sort_order)
SELECT p.id, CASE p.slug
  WHEN 'nike-air-zoom-pegasus-40' THEN 'https://www.nike.ae/dw/image/v2/BDVB_PRD/on/demandware.static/-/Sites-akeneo-master-catalog/default/dwa55169e2/nk/a2c/c/0/e/6/2/a2cc0e62_3045_4e97_8d7b_2cbe5ec9dcd9.jpg'
  WHEN 'adidas-ultraboost-light' THEN 'https://startfitness.co.uk/cdn/shop/products/adidas-Ultra-Boost-Light-GY9352-Inside.jpg?v=1703079049&width=1946'
  WHEN 'new-balance-fresh-foam-1080' THEN 'https://0990b9.a-cdn.akinoncloud.com/products/2024/02/07/2449344/dbeae4ed-86a9-4f9c-a641-9d4026dec668.jpg'
  WHEN 'nike-lebron-witness-8' THEN 'https://image.goat.com/attachments/product_template_additional_pictures/images/105/739/113/medium/1300746_01.jpg.jpeg'
  WHEN 'adidas-dame-certified-2' THEN 'https://2app.kicksonfire.com/kofapp/upload/events_images/ipad_adidas-dame-certified-2-footwear-white-blue-burst-3.png'
  WHEN 'adidas-samba-og' THEN 'https://assets.adidas.com/images/h_2000%2Cf_auto%2Cq_auto%2Cfl_lossy%2Cc_fill%2Cg_auto/3bbecbdf584e40398446a8bf0117cf62_9366/Tenis_Samba_OG_Branco_B75806_01_00_standard.jpg'
  WHEN 'puma-suede-classic-xxi' THEN 'https://images.puma.com/image/upload/f_auto%2Cq_auto%2Cb_rgb%3Afafafa%2Cw_2000%2Ch_2000/global/374915/01/sv01/fnd/THA/fmt/png/Suede-Classic-XXI-Trainers'
  WHEN 'converse-chuck-70-high' THEN 'https://converse.org.ua/image/cache/catalog/easyfoto/555/muzhskie-kedy-converse-all-star-chuck-70-hi-optical-white-162056c-1-1200x1200.jpg'
  WHEN 'new-balance-574-core' THEN 'https://stompingground.ca/cdn/shop/files/nb574.jpg?v=1752503611'
  WHEN 'nike-revolution-7' THEN 'https://0990b9.a-cdn.akinoncloud.com/products/2023/12/15/1887234/55ed574b-1c3f-4cf5-9d5d-84d337fcd795.jpg'
  WHEN 'adidas-runfalcon-3' THEN 'https://www.sportvision.ro/files/images/slike_proizvoda/media/HP7/HP7544/images/HP7544.jpg'
  WHEN 'puma-pwrframe-tr-3' THEN 'https://deportesmanzanedo.com/66447-large_default/zapatilla-puma-pwrframe-tr-3-37948203.jpg'
  WHEN 'nike-metcon-9' THEN 'https://cdn.snkrdunk.com/uploads/media/20241227094902-0.jpeg?size=l'
  WHEN 'puma-rs-x-efekt' THEN 'https://gomagcdn.ro/domains/sportselect.ro/files/product/original/rs-x-efekt-reflective-258210.jpg'
  WHEN 'new-balance-880v14' THEN 'https://runpacers.com/cdn/shop/files/Mens-New-Balance-Fresh-Foam-X-880v14.jpg?v=1705415887'
  WHEN 'converse-run-star-hike' THEN 'https://0990b9.a-cdn.akinoncloud.com/products/2023/01/05/425821/0811c0d1-35ae-4753-861c-59acbefb4817_size3840x3840_cropCenter.jpg'
  WHEN 'nike-structure-25' THEN 'https://intersport-de.imgdn.net/fsi/server?effects=Pad%28cc%2Cffffff%29%2CMatte%28FFFFFF%29&height=800&source=marktplatz%2Fproduktiv%2F156%2FDJ7883%2FDJ7883_002_BILD06_20251118.jpeg&type=image&width=800'
  WHEN 'nike-zoomx-invincible-run-3' THEN 'https://cdn.blazimg.com/1800/product/n/i/nike_dr2615-107_white-blue-void-blue-tint-sail_10.webp'
  WHEN 'nike-sabrina-1' THEN 'https://www.nike.com.kw/dw/image/v2/BDVB_PRD/on/demandware.static/-/Sites-akeneo-master-catalog/default/dw584b8afd/nk/fea/0/3/4/0/5/fea03405_ec8a_4bdc_9d40_efa97a85900c.jpg'
  WHEN 'nike-giannis-immortality-3' THEN 'https://sportie.com.tr/images/product/1654/62586.webp'
  WHEN 'nike-dunk-low-retro' THEN 'https://atmos.co.id/cdn/shop/products/DD1391-100-PHSRH000-2000_31234e93-08c1-4eee-a5f8-2acdaf8b99ea.png?v=1704449610'
  WHEN 'adidas-adizero-boston-12' THEN 'https://resize.sprintercdn.com/o/products/0376285/adidas-adizero-boston-12_0376285_00_4_1785372624.jpg'
  WHEN 'adidas-supernova-rise' THEN 'https://5thave-img-cdn.beyondstyle.us/pf/88803e3f-b730-3ffa-8d70-3e133934dc74.jpg?x-oss-process=style%2Fs1'
  WHEN 'adidas-adizero-adios-8' THEN 'https://www.klingenmaier.de/out/pictures/master/product/1/adidas_adizero_adios_8_hp9721_1209.png'
  WHEN 'adidas-harden-vol-8' THEN 'https://www.kicksmachine.com/cdn/shop/files/adidas-Harden-Vol-8-Royal-Blue-Cream-Product.webp?v=1752821132&width=1400'
  WHEN 'adidas-campus-00s' THEN 'https://cdn.media.amplience.net/i/scheelspoc/19574780768'
  WHEN 'adidas-rapidmove-adv' THEN 'https://assets.adidas.com/images/w_600%2Cf_auto%2Cq_auto/54b2ad6b499b4c59867a4643b5d1a38c_faec/Zapatillas_Rapidmove_ADV_Negro_HP3265_db01_standard.jpg'
  WHEN 'puma-velocity-nitro-3' THEN 'https://thumblr.uniid.it/product/337612/37aab536e99f.jpg?format=webp&q=75&width=3840'
  WHEN 'puma-deviate-nitro-2' THEN 'https://www.fit2run.com/cdn/shop/files/m376807_13_ultra_20blue-fire_20orchid_black_1.png?v=1720043503&width=1200'
  WHEN 'puma-foreverrun-nitro' THEN 'https://startfitness.co.uk/cdn/shop/files/Puma-ForeverRun-Nitro-377757-18.jpg?v=1753179008'
  WHEN 'puma-all-pro-nitro' THEN 'https://contents.mediadecathlon.com/m16448826/k%245eaaa9738fb59f08cc6018624761c491/picture.jpg'
  WHEN 'puma-mb-03' THEN 'https://www.shoebacca.com/cdn/shop/files/37891601_1l.jpg?v=1771801124'
  WHEN 'puma-palermo' THEN 'https://images.puma.com/image/upload/f_auto%2Cq_auto%2Cb_rgb%3Afafafa%2Cw_2000%2Ch_2000/global/383011/01/sv01/fnd/IND/fmt/png/Palermo-OG-Sneakers'
  WHEN 'new-balance-fuelcell-rebel-v4' THEN 'https://athleticannex.com/cdn/shop/files/new-balance-m-fuelcell-rebel-v4-hot-mango-mfcxco4-athletic-annex-2_1024x1024.jpg?v=1741556066'
  WHEN 'new-balance-fresh-foam-x-more-v4' THEN 'https://f.fcdn.app/imgs/fef9e5/www.newbalance.com.uy/nbaluy/7be4/original/catalogo/MMORCD4_406_1/1500-1500/championes-new-balance-de-hombre-more-v4-mmorcd4-black.jpg'
  WHEN 'new-balance-hesi-low-v2' THEN 'https://images.moresneakers.com/new-balance-hesi-low-v2-blue-oasis-bbhslgb2-17267702633221.jpeg'
  WHEN 'new-balance-327' THEN 'https://images.vegnonveg.com/resized/500X500/10812/327-rain-cloud-cream-65f041004a649.jpg?format=webp'
  WHEN 'converse-chuck-taylor-all-star-low-top' THEN 'https://sneakeroutlet.co.uk/cdn/shop/files/Converse-Chuck-Taylor-All-Star-Low-Black-2.jpg?v=1726176055&width=1445'
  WHEN 'converse-chuck-taylor-all-star-high-top' THEN 'https://i.ebayimg.com/images/g/AlEAAOSwIcJiBCHB/s-l1600.jpg'
  WHEN 'converse-one-star-pro' THEN 'https://skateparkoftampa.com/cdn/shop/files/Layer91_d031c5c9-a7df-479f-9889-17c2db331dbb_1024x1024.jpg?v=1750685846'
  WHEN 'converse-weapon-cx' THEN 'https://static.ftshp.digital/img/p/5/8/1/2/4/5/581245.jpg'
  WHEN 'converse-chuck-taylor-all-star-move' THEN 'https://www.converse.com/dw/image/v2/BJJF_PRD/on/demandware.static/-/Sites-cnv-master-catalog-we/default/dwea9a44ef/images/a_107/570257C_A_107X1.jpg?sw=2000'
END, p.name, 0 FROM products p
WHERE p.slug IN ('nike-air-zoom-pegasus-40', 'adidas-ultraboost-light', 'new-balance-fresh-foam-1080', 'nike-lebron-witness-8', 'adidas-dame-certified-2', 'adidas-samba-og', 'puma-suede-classic-xxi', 'converse-chuck-70-high', 'new-balance-574-core', 'nike-revolution-7', 'adidas-runfalcon-3', 'puma-pwrframe-tr-3', 'nike-metcon-9', 'puma-rs-x-efekt', 'new-balance-880v14', 'converse-run-star-hike', 'nike-structure-25', 'nike-zoomx-invincible-run-3', 'nike-sabrina-1', 'nike-giannis-immortality-3', 'nike-dunk-low-retro', 'adidas-adizero-boston-12', 'adidas-supernova-rise', 'adidas-adizero-adios-8', 'adidas-harden-vol-8', 'adidas-campus-00s', 'adidas-rapidmove-adv', 'puma-velocity-nitro-3', 'puma-deviate-nitro-2', 'puma-foreverrun-nitro', 'puma-all-pro-nitro', 'puma-mb-03', 'puma-palermo', 'new-balance-fuelcell-rebel-v4', 'new-balance-fresh-foam-x-more-v4', 'new-balance-hesi-low-v2', 'new-balance-327', 'converse-chuck-taylor-all-star-low-top', 'converse-chuck-taylor-all-star-high-top', 'converse-one-star-pro', 'converse-weapon-cx', 'converse-chuck-taylor-all-star-move');

INSERT INTO coupons (code, discount_type, discount_value, min_order, usage_limit, expires_at) VALUES
('WELCOME10','percent',10,500000,500,'2030-12-31 23:59:59'),
('GIAM50000','fixed',50000,1000000,500,'2030-12-31 23:59:59');

INSERT INTO banners (title, subtitle, image_url, link_url, is_active, sort_order) VALUES
('Bứt tốc cùng bước chạy của bạn','Bộ sưu tập sneaker mới - ưu đãi đến 20%','https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=1800&q=90','index.php?page=products',1,1);
