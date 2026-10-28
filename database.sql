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
  role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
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
VALUES ('Quản trị viên', 'admin@shoeshop.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi', 'admin');
-- Tài khoản mẫu: admin@shoeshop.local / password (hãy đổi mật khẩu sau khi đăng nhập)

INSERT INTO categories (name, slug, description) VALUES
('Giày chạy bộ', 'giay-chay-bo', 'Giày nhẹ êm cho chạy bộ và luyện tập.'),
('Giày bóng rổ', 'giay-bong-ro', 'Giày hỗ trợ chuyển động trên sân.'),
('Giày thời trang', 'giay-thoi-trang', 'Sneaker phong cách sử dụng hằng ngày.'),
('Giày tập luyện', 'giay-tap-luyen', 'Giày đa năng cho phòng tập và vận động.');

INSERT INTO brands (name, slug) VALUES
('Nike', 'nike'), ('Adidas', 'adidas'), ('Puma', 'puma'), ('New Balance', 'new-balance'), ('Converse', 'converse');

INSERT INTO products (category_id, brand_id, name, slug, description, price, sale_price, is_featured, is_new) VALUES
(1,1,'Nike Air Zoom Pegasus 40','nike-air-zoom-pegasus-40','Đệm êm nhẹ, hỗ trợ mỗi bước chạy hằng ngày.',3290000,2890000,1,1),
(1,2,'Adidas Ultraboost Light','adidas-ultraboost-light','Đế Boost hoàn trả năng lượng và thân giày thoáng khí.',4200000,3890000,1,1),
(1,4,'New Balance Fresh Foam 1080','new-balance-fresh-foam-1080','Đệm Fresh Foam mềm mại cho những cung đường dài.',3750000,NULL,1,1),
(2,1,'Nike LeBron Witness 8','nike-lebron-witness-8','Độ bám sân tốt cùng cấu trúc ổn định.',2850000,2490000,1,0),
(2,2,'Adidas Dame Certified 2','adidas-dame-certified-2','Thiết kế linh hoạt dành cho các trận đấu tốc độ.',2450000,NULL,0,1),
(3,1,'Nike Air Force 1 07','nike-air-force-1-07','Biểu tượng sneaker với phong cách vượt thời gian.',2990000,2690000,1,0),
(3,2,'Adidas Samba OG','adidas-samba-og','Thiết kế cổ điển, dễ phối đồ mỗi ngày.',2800000,NULL,1,1),
(3,3,'Puma Suede Classic XXI','puma-suede-classic-xxi','Phom dáng kinh điển với chất liệu da lộn mềm.',2100000,1890000,0,0),
(3,5,'Converse Chuck 70 High','converse-chuck-70-high','Phiên bản Chuck 70 bền bỉ với đệm lót êm ái.',1950000,NULL,0,1),
(3,4,'New Balance 574 Core','new-balance-574-core','Đệm ENCAP êm ái, phong cách retro đặc trưng.',2650000,2390000,1,0),
(1,1,'Nike Revolution 7','nike-revolution-7','Lựa chọn nhẹ nhàng cho những buổi chạy đầu tiên.',1790000,1590000,0,1),
(1,2,'Adidas Runfalcon 3.0','adidas-runfalcon-3','Thoải mái và bền bỉ trong mọi hoạt động hàng ngày.',1650000,NULL,0,0),
(4,3,'Puma PWRFrame TR 3','puma-pwrframe-tr-3','Thiết kế ổn định cho các bài tập cường độ cao.',2650000,2290000,0,1),
(4,1,'Nike Metcon 9','nike-metcon-9','Đế vững chắc và thân giày bền bỉ khi tập luyện.',3850000,NULL,1,1),
(4,2,'Adidas Dropset 3','adidas-dropset-3','Hỗ trợ tập sức mạnh với đế ngoài bám chắc.',3200000,2950000,0,0),
(3,3,'Puma RS-X Efekt','puma-rs-x-efekt','Phong cách chunky nổi bật cùng đệm êm.',3100000,NULL,1,1),
(1,4,'New Balance 880v14','new-balance-880v14','Độ bền cao, cân bằng êm ái và ổn định.',3450000,3190000,0,1),
(3,5,'Converse Run Star Hike','converse-run-star-hike','Đế răng cưa cá tính trên phom Chuck Taylor.',2550000,NULL,0,0),
(2,1,'Nike Air Jordan 1 Low','nike-air-jordan-1-low','Di sản bóng rổ trong thiết kế cổ thấp linh hoạt.',3450000,3190000,1,1),
(3,2,'Adidas Gazelle Indoor','adidas-gazelle-indoor','Sắc màu cổ điển, đế gum đặc trưng.',2750000,NULL,0,1);

INSERT INTO product_variants (product_id, size, color, stock)
SELECT p.id, sizes.size, colors.color, 8
FROM products p
CROSS JOIN (SELECT '39' AS size UNION ALL SELECT '40' UNION ALL SELECT '41' UNION ALL SELECT '42' UNION ALL SELECT '43') sizes
CROSS JOIN (SELECT 'Đen' AS color UNION ALL SELECT 'Trắng') colors;

INSERT INTO product_images (product_id, image_url, alt_text, sort_order)
SELECT id, CONCAT('https://images.unsplash.com/photo-', CASE MOD(id,5)
  WHEN 0 THEN '1542291026-7eec264c27ff'
  WHEN 1 THEN '1542291026-7eec264c27ff'
  WHEN 2 THEN '1600185365483-26d7a4cc7519'
  WHEN 3 THEN '1552346154-21d32810aba3'
  ELSE '1495555961986-6d4c1ecb7be3' END, '?auto=format&fit=crop&w=900&q=85'),
  name, 0 FROM products;
INSERT INTO product_images (product_id, image_url, alt_text, sort_order)
SELECT id, 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=900&q=85', name, 1
FROM products;

INSERT INTO coupons (code, discount_type, discount_value, min_order, usage_limit, expires_at) VALUES
('WELCOME10','percent',10,500000,500,'2030-12-31 23:59:59'),
('GIAM50000','fixed',50000,1000000,500,'2030-12-31 23:59:59');

INSERT INTO banners (title, subtitle, image_url, link_url, is_active, sort_order) VALUES
('Bứt tốc cùng bước chạy của bạn','Bộ sưu tập sneaker mới - ưu đãi đến 20%','https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=1800&q=90','index.php?page=products',1,1);
