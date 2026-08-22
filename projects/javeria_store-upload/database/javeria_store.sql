-- ============================================================
-- Javeria Store — Complete Database Schema & Seed Data
-- ============================================================
--
-- XAMPP (local):
--   1. phpMyAdmin → Import tab → choose this file → Go
--
-- InfinityFree / cPanel hosting:
--   1. phpMyAdmin → LEFT sidebar mein apna database SELECT karo
--      (e.g. if0_42568992_javeria_store)
--   2. Import tab → choose this file → Go
--   ⚠️ pehle database select karna zaroori hai!
--
-- CLI:
--   mysql -u root -p javeria_store < database/javeria_store.sql
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";

-- -----------------------------------------------------------
-- 1. products
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `products` (
  `product_id`          INT(11)       NOT NULL AUTO_INCREMENT,
  `product_name`        VARCHAR(255)  NOT NULL,
  `product_description` TEXT          DEFAULT NULL,
  `product_price`       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `stock_quantity`      INT(11)       DEFAULT NULL,
  `sale_price`          DECIMAL(10,2) DEFAULT NULL,
  `brand`               VARCHAR(80)   DEFAULT NULL,
  `color`               VARCHAR(40)   DEFAULT NULL,
  `size`                VARCHAR(40)   DEFAULT NULL,
  `product_image`       VARCHAR(255)  NOT NULL DEFAULT '',
  `product_image_data`  LONGBLOB      DEFAULT NULL,
  `product_image_mime`  VARCHAR(50)   DEFAULT NULL,
  `product_cat`         VARCHAR(255)  NOT NULL DEFAULT '',
  `featured_products`   TINYINT(1)    NOT NULL DEFAULT 0,
  `created_at`          DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`product_id`),
  KEY `idx_product_cat` (`product_cat`),
  KEY `idx_featured` (`featured_products`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------------
-- 2. product_images  (gallery images per product)
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `product_images` (
  `id`         INT(11)      NOT NULL AUTO_INCREMENT,
  `product_id` INT(11)      NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `product_images_ibfk_1` FOREIGN KEY (`product_id`)
    REFERENCES `products` (`product_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------------
-- 3. orders
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `orders` (
  `order_id`        INT(11)       NOT NULL AUTO_INCREMENT,
  `user_name`       VARCHAR(255)  NOT NULL DEFAULT '',
  `user_email`      VARCHAR(255)  NOT NULL DEFAULT '',
  `user_phone`      VARCHAR(25)   DEFAULT NULL,
  `user_address`    VARCHAR(255)  DEFAULT NULL,
  `city`            VARCHAR(80)   DEFAULT NULL,
  `state`           VARCHAR(80)   DEFAULT NULL,
  `zip_code`        VARCHAR(20)   DEFAULT NULL,
  `select_country`  VARCHAR(80)   DEFAULT NULL,
  `total_amount`    DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `payment_method`  VARCHAR(50)   DEFAULT NULL,
  `payment_status`  VARCHAR(50)   NOT NULL DEFAULT 'pending',
  `status`          VARCHAR(50)   NOT NULL DEFAULT 'pending',
  `status_history`  TEXT          DEFAULT NULL,
  `created_at`      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `order_date`      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`order_id`),
  KEY `idx_orders_status` (`status`),
  KEY `idx_orders_email` (`user_email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------------
-- 4. order_items
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `order_items` (
  `item_id`           INT(11)       NOT NULL AUTO_INCREMENT,
  `order_id`          INT(11)       NOT NULL,
  `product_id`        INT(11)       DEFAULT NULL,
  `product_name`      VARCHAR(255)  NOT NULL DEFAULT '',
  `product_image`     VARCHAR(255)  DEFAULT NULL,
  `product_price`     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `product_quantity`  INT(11)       NOT NULL DEFAULT 1,
  PRIMARY KEY (`item_id`),
  KEY `order_id` (`order_id`),
  CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`)
    REFERENCES `orders` (`order_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------------
-- 5. user_data
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `user_data` (
  `user_id`              INT(11)      NOT NULL AUTO_INCREMENT,
  `user_firstname`       VARCHAR(50)  NOT NULL DEFAULT '',
  `user_lastname`        VARCHAR(50)  NOT NULL DEFAULT '',
  `user_email`           VARCHAR(255) NOT NULL,
  `user_phone`           VARCHAR(25)  DEFAULT NULL,
  `user_pass`            VARCHAR(255) NOT NULL,
  `reset_token_hash`     VARCHAR(64)  DEFAULT NULL,
  `reset_token_expires`  DATETIME     DEFAULT NULL,
  `user_address`         VARCHAR(120) DEFAULT NULL,
  `user_city`            VARCHAR(80)  DEFAULT NULL,
  `user_state`           VARCHAR(80)  DEFAULT NULL,
  `user_zip`             VARCHAR(20)  DEFAULT NULL,
  `user_country`         VARCHAR(80)  DEFAULT NULL,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `user_email` (`user_email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------------
-- 6. admins
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admins` (
  `admin_id`       INT(11)      NOT NULL AUTO_INCREMENT,
  `admin_name`     VARCHAR(100) NOT NULL,
  `admin_password` VARCHAR(255) NOT NULL,
  `admin_email`    VARCHAR(255) NOT NULL DEFAULT '',
  `role`           VARCHAR(50)  NOT NULL DEFAULT 'admin',
  `status`         VARCHAR(20)  NOT NULL DEFAULT 'pending',
  `created_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`admin_id`),
  UNIQUE KEY `admin_name` (`admin_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------------
-- 7. categories
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categories` (
  `category_id`   INT(11)      NOT NULL AUTO_INCREMENT,
  `category_name` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------------
-- 8. coupons
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `coupons` (
  `id`              INT(11)       NOT NULL AUTO_INCREMENT,
  `code`            VARCHAR(30)   NOT NULL,
  `discount_type`   ENUM('percentage','fixed') NOT NULL DEFAULT 'percentage',
  `discount_value`  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `min_order`       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `max_uses`        INT(11)       NOT NULL DEFAULT 0,
  `used_count`      INT(11)       NOT NULL DEFAULT 0,
  `expires_at`      DATETIME      DEFAULT NULL,
  `is_active`       TINYINT(1)    NOT NULL DEFAULT 1,
  `created_at`      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------------
-- 9. reviews
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reviews` (
  `review_id`       INT(11)      NOT NULL AUTO_INCREMENT,
  `product_id`      INT(11)      NOT NULL,
  `reviewer_name`   VARCHAR(255) NOT NULL DEFAULT '',
  `reviewer_email`  VARCHAR(255) DEFAULT NULL,
  `rating`          INT(1)       NOT NULL DEFAULT 5,
  `review_text`     TEXT         DEFAULT NULL,
  `review_date`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`review_id`),
  KEY `product_id` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------------
-- 10. testimonials
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `testimonials` (
  `id`          INT(11)      NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(255) NOT NULL DEFAULT '',
  `review_text` TEXT         DEFAULT NULL,
  `rating`      INT(1)       NOT NULL DEFAULT 5,
  `image`       VARCHAR(255) DEFAULT NULL,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------------
-- 11. newsletter_subscribers
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `newsletter_subscribers` (
  `id`             INT(11)      NOT NULL AUTO_INCREMENT,
  `email`          VARCHAR(190) NOT NULL,
  `subscribed_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------------
-- 12. contact_messages
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id`         INT(11)      NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(255) NOT NULL DEFAULT '',
  `email`      VARCHAR(255) NOT NULL DEFAULT '',
  `phone`      VARCHAR(25)  DEFAULT NULL,
  `subject`    VARCHAR(100) DEFAULT NULL,
  `message`    TEXT         DEFAULT NULL,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------------
-- 13. contact_info
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `contact_info` (
  `id`          INT(11)      NOT NULL AUTO_INCREMENT,
  `field_key`   VARCHAR(100) NOT NULL,
  `field_value` TEXT         DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `field_key` (`field_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------------
-- 14. about_content
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `about_content` (
  `id`          INT(11)      NOT NULL AUTO_INCREMENT,
  `section`     VARCHAR(50)  NOT NULL DEFAULT '',
  `field_key`   VARCHAR(100) NOT NULL,
  `field_value` TEXT         DEFAULT NULL,
  `sort_order`  INT(11)      NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_about_section` (`section`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------------
-- 15. add_to_cart
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `add_to_cart` (
  `id`               INT(11)       NOT NULL AUTO_INCREMENT,
  `ip_address`       VARCHAR(100)  NOT NULL DEFAULT '',
  `product_id`       INT(11)       NOT NULL,
  `product_name`     VARCHAR(255)  NOT NULL DEFAULT '',
  `product_image`    VARCHAR(255)  DEFAULT NULL,
  `product_quantity`  INT(11)      NOT NULL DEFAULT 1,
  `product_price`    DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `idx_cart_ip` (`ip_address`),
  KEY `idx_cart_product` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------------
-- 16. wishlist
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `wishlist` (
  `id`          INT(11)      NOT NULL AUTO_INCREMENT,
  `ip_address`  VARCHAR(100) NOT NULL DEFAULT '',
  `product_id`  INT(11)      NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_wishlist_ip` (`ip_address`),
  KEY `idx_wishlist_product` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- ============================================================
-- SEED DATA  (safe to re-import — INSERT IGNORE avoids dupes)
-- ============================================================

-- -----------------------------------------------------------
-- Default super-admin account
-- Password: admin123  (change after first login!)
-- -----------------------------------------------------------
INSERT IGNORE INTO `admins` (`admin_name`, `admin_password`, `admin_email`, `role`, `status`)
VALUES (
  'admin',
  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
  'admin@javeriastore.com',
  'super_admin',
  'active'
);

-- -----------------------------------------------------------
-- Default product categories
-- -----------------------------------------------------------
INSERT IGNORE INTO `categories` (`category_name`) VALUES
  ('Jewellery'),
  ('Cosmetics'),
  ('Skincare'),
  ('Haircare'),
  ('Fragrances'),
  ('Accessories');

-- -----------------------------------------------------------
-- Default contact page content
-- -----------------------------------------------------------
INSERT IGNORE INTO `contact_info` (`field_key`, `field_value`) VALUES
  ('phone1',             '+92 300 1234567'),
  ('phone2',             '+92 321 7654321'),
  ('phone_hours',        'Mon - Sat: 10:00 AM - 7:00 PM'),
  ('email1',             'info@javeriastore.com'),
  ('email2',             'support@javeriastore.com'),
  ('email_note',        'We reply within 24 hours'),
  ('address_line1',      '123 Fashion Avenue'),
  ('address_line2',      'Gulberg III, Lahore'),
  ('address_line3',      'Pakistan'),
  ('address_note',       'Visit our showroom for a personal shopping experience'),
  ('banner_title',       'Get In Touch'),
  ('banner_subtitle',    'We would love to hear from you'),
  ('newsletter_title',   'Stay Updated'),
  ('newsletter_subtitle','Subscribe for the latest trends and exclusive offers');

-- -----------------------------------------------------------
-- Default about page content
-- -----------------------------------------------------------
INSERT IGNORE INTO `about_content` (`section`, `field_key`, `field_value`, `sort_order`) VALUES
  ('hero',  'hero_title',    'About Javeria Store', 1),
  ('hero',  'hero_subtitle', 'Redefining beauty and elegance since 2020', 2),
  ('story', 'story_para1',   'Javeria Store was born from a passion for beauty and a commitment to quality. We curate the finest cosmetics and jewellery to help you express your unique style.', 1),
  ('story', 'story_para2',   'Every product in our collection is handpicked to ensure it meets our high standards of quality and authenticity.', 2),
  ('story', 'story_para3',   '', 3),
  ('story', 'story_para4',   '', 4);

-- -----------------------------------------------------------
-- Default about FAQ content
-- -----------------------------------------------------------
INSERT IGNORE INTO `about_content` (`section`, `field_key`, `field_value`, `sort_order`) VALUES
  ('faq', 'faq1_q', 'Do you offer international shipping?',          1),
  ('faq', 'faq1_a', 'Yes, we ship worldwide. Shipping rates vary by location.', 2),
  ('faq', 'faq2_q', 'What is your return policy?',                   3),
  ('faq', 'faq2_a', 'We offer a 14-day return policy for unused items in original packaging.', 4),
  ('faq', 'faq3_q', 'Are your products authentic?',                  5),
  ('faq', 'faq3_a', 'Absolutely. We source directly from authorized distributors.', 6);

-- -----------------------------------------------------------
-- Sample coupons
-- -----------------------------------------------------------
INSERT IGNORE INTO `coupons` (`code`, `discount_type`, `discount_value`, `min_order`, `max_uses`, `expires_at`, `is_active`) VALUES
  ('WELCOME10', 'percentage', 10.00, 0.00, 0, NULL, 1),
  ('FLAT500',   'fixed',      500.00, 2000.00, 50, '2027-12-31 23:59:59', 1);

-- -----------------------------------------------------------
-- Sample testimonials
-- -----------------------------------------------------------
INSERT IGNORE INTO `testimonials` (`id`, `name`, `review_text`, `rating`, `image`, `created_at`) VALUES
  (1, 'Ayesha Khan',     'Absolutely love the quality! The jewellery is stunning and arrived beautifully packaged.', 5, '', '2025-01-15 10:30:00'),
  (2, 'Fatima Malik',    'Great customer service and fast delivery. Will definitely order again!', 5, '', '2025-02-20 14:15:00'),
  (3, 'Sana Ahmed',      'The cosmetics are top-notch. My skin has never looked better!', 4, '', '2025-03-10 09:45:00');

COMMIT;
