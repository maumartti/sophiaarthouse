-- Sophia Art House | MySQL 8 / MariaDB 10.4+
-- Import into the already-created sophiaarthouse database (phpMyAdmin or mysql).
-- Non-destructive installation: no DROP, no default password, no demo orders.
-- If required, a privileged DBA can first run:
-- CREATE DATABASE IF NOT EXISTS sophiaarthouse CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `sophiaarthouse`;
SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 email VARCHAR(254) NOT NULL UNIQUE,
 name VARCHAR(150) NOT NULL,
 password_hash VARCHAR(255) NULL,
 role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
 status ENUM('active','disabled') NOT NULL DEFAULT 'active',
 session_version INT UNSIGNED NOT NULL DEFAULT 1,
 locale CHAR(2) NOT NULL DEFAULT 'en',
 email_verified_at DATETIME NULL,
 last_login_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS oauth_identities (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 provider VARCHAR(32) NOT NULL,
 provider_subject VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 provider_email VARCHAR(254) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_oauth_subject(provider, provider_subject),
 UNIQUE KEY uq_oauth_user(user_id, provider),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS auth_tokens (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 purpose ENUM('verify_email','reset_password') NOT NULL,
 token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
 expires_at DATETIME NOT NULL,
 consumed_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY ix_auth_tokens_user(user_id,purpose),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rate_limits (
 bucket CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 hits INT UNSIGNED NOT NULL DEFAULT 0,
 expires_at DATETIME NOT NULL,
 KEY ix_rate_expiry(expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS newsletter_subscribers (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NULL,
 email VARCHAR(254) NOT NULL UNIQUE,
 locale CHAR(2) NOT NULL DEFAULT 'en',
 status ENUM('pending','subscribed','unsubscribed') NOT NULL DEFAULT 'pending',
 consent_source VARCHAR(80) NOT NULL DEFAULT 'website',
 consent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 confirmed_at DATETIME NULL,
 unsubscribed_at DATETIME NULL,
 confirm_token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL UNIQUE,
 confirm_expires_at DATETIME NULL,
 unsubscribe_token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL UNIQUE,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 KEY ix_news_status(status, created_at),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS blog_categories (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 slug VARCHAR(120) NOT NULL UNIQUE,
 name VARCHAR(150) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS blog_posts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 author_id BIGINT UNSIGNED NOT NULL,
 category_id BIGINT UNSIGNED NULL,
 locale CHAR(2) NOT NULL DEFAULT 'en',
 translation_key CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
 slug VARCHAR(180) NOT NULL,
 title VARCHAR(240) NOT NULL,
 excerpt VARCHAR(500) NOT NULL DEFAULT '',
 content MEDIUMTEXT NOT NULL,
 cover_image VARCHAR(255) NULL,
 cover_alt VARCHAR(250) NOT NULL DEFAULT '',
 seo_title VARCHAR(240) NULL,
 seo_description VARCHAR(320) NULL,
 status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
 published_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_blog_slug(locale,slug),
 UNIQUE KEY uq_blog_translation(translation_key,locale),
 KEY ix_blog_public(locale,status,published_at),
 FOREIGN KEY(author_id) REFERENCES users(id) ON DELETE RESTRICT,
 FOREIGN KEY(category_id) REFERENCES blog_categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS drawing_library (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  path VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
  title VARCHAR(240) NOT NULL,
  alt VARCHAR(250) NOT NULL,
  category VARCHAR(100) NOT NULL,
  subcategory VARCHAR(100) NOT NULL,
  style VARCHAR(120) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY ix_drawing_subject(category,subcategory),
  KEY ix_drawing_style(style)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS blog_pinterest_cover_usage (
  post_id BIGINT UNSIGNED NOT NULL,
  cover_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  used_at DATETIME NULL,
  PRIMARY KEY(post_id,cover_key),
  KEY ix_cover_used_at(used_at),
  FOREIGN KEY(post_id) REFERENCES blog_posts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_categories (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 slug VARCHAR(160) NOT NULL UNIQUE,
 name VARCHAR(200) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 slug VARCHAR(180) NOT NULL UNIQUE,
 title VARCHAR(240) NOT NULL,
 description TEXT NULL,
 kind ENUM('digital_print','bundle','freebie') NOT NULL DEFAULT 'digital_print',
 status ENUM('draft','active','archived') NOT NULL DEFAULT 'draft',
 price_cents INT UNSIGNED NOT NULL DEFAULT 699,
 currency CHAR(3) NOT NULL DEFAULT 'USD',
 preview_image VARCHAR(255) NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_category (
 product_id BIGINT UNSIGNED NOT NULL,
 category_id BIGINT UNSIGNED NOT NULL,
 PRIMARY KEY(product_id,category_id),
 FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE,
 FOREIGN KEY(category_id) REFERENCES product_categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_translations (
 product_id BIGINT UNSIGNED NOT NULL,
 locale CHAR(2) NOT NULL,
 title VARCHAR(240) NOT NULL,
 description TEXT NULL,
 seo_title VARCHAR(240) NULL,
 seo_description VARCHAR(320) NULL,
 PRIMARY KEY(product_id,locale),
 FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_bundle_items (
 bundle_id BIGINT UNSIGNED NOT NULL,
 product_id BIGINT UNSIGNED NOT NULL,
 PRIMARY KEY(bundle_id,product_id),
 FOREIGN KEY(bundle_id) REFERENCES products(id) ON DELETE CASCADE,
 FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS digital_assets (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 product_id BIGINT UNSIGNED NOT NULL,
 private_path VARCHAR(500) NOT NULL,
 file_name VARCHAR(255) NOT NULL,
 mime_type VARCHAR(120) NULL,
 byte_size BIGINT UNSIGNED NULL,
 sha256 CHAR(64) NULL,
 active TINYINT(1) NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS favorites (
 user_id BIGINT UNSIGNED NOT NULL,
 product_id BIGINT UNSIGNED NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(user_id,product_id),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS carts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NULL,
 session_key CHAR(64) NULL UNIQUE,
 status ENUM('open','ordered','abandoned') NOT NULL DEFAULT 'open',
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY ix_cart_user(user_id,status),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cart_items (
 cart_id BIGINT UNSIGNED NOT NULL,
 product_id BIGINT UNSIGNED NOT NULL,
 quantity SMALLINT UNSIGNED NOT NULL DEFAULT 1,
 PRIMARY KEY(cart_id,product_id),
 FOREIGN KEY(cart_id) REFERENCES carts(id) ON DELETE CASCADE,
 FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS coupons (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 code VARCHAR(80) NOT NULL UNIQUE,
 discount_type ENUM('fixed','percent') NOT NULL,
 amount INT UNSIGNED NOT NULL COMMENT 'Fixed cents or percent (0-100)',
 currency CHAR(3) NOT NULL DEFAULT 'USD',
 starts_at DATETIME NULL, expires_at DATETIME NULL,
 max_uses INT UNSIGNED NULL, active TINYINT(1) NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orders (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 order_number VARCHAR(40) NOT NULL UNIQUE,
 user_id BIGINT UNSIGNED NULL,
 customer_email VARCHAR(254) NOT NULL,
 currency CHAR(3) NOT NULL DEFAULT 'USD',
 subtotal_cents INT UNSIGNED NOT NULL DEFAULT 0,
 discount_cents INT UNSIGNED NOT NULL DEFAULT 0,
 tax_cents INT UNSIGNED NOT NULL DEFAULT 0,
 total_cents INT UNSIGNED NOT NULL DEFAULT 0,
 status ENUM('pending','paid','failed','cancelled','refunded') NOT NULL DEFAULT 'pending',
 coupon_id BIGINT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 paid_at DATETIME NULL,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 KEY ix_orders_user(user_id,created_at),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL,
 FOREIGN KEY(coupon_id) REFERENCES coupons(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_items (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 order_id BIGINT UNSIGNED NOT NULL,
 product_id BIGINT UNSIGNED NOT NULL,
 title_snapshot VARCHAR(240) NOT NULL,
 unit_price_cents INT UNSIGNED NOT NULL,
 quantity SMALLINT UNSIGNED NOT NULL DEFAULT 1,
 line_total_cents INT UNSIGNED NOT NULL,
 FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE RESTRICT,
 FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 order_id BIGINT UNSIGNED NOT NULL,
 provider VARCHAR(40) NOT NULL,
 provider_payment_id VARCHAR(190) NOT NULL,
 status ENUM('pending','succeeded','failed','refunded') NOT NULL DEFAULT 'pending',
 amount_cents INT UNSIGNED NOT NULL,
 currency CHAR(3) NOT NULL DEFAULT 'USD',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_payment(provider,provider_payment_id),
 FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS webhook_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 provider VARCHAR(40) NOT NULL,
 event_id VARCHAR(190) NOT NULL,
 event_type VARCHAR(100) NOT NULL,
 status ENUM('received','processed','failed') NOT NULL DEFAULT 'received',
 received_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 processed_at DATETIME NULL,
 UNIQUE KEY uq_event(provider,event_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS download_grants (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NULL,
 order_item_id BIGINT UNSIGNED NULL,
 asset_id BIGINT UNSIGNED NOT NULL,
 token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL UNIQUE,
 expires_at DATETIME NULL,
 max_downloads INT UNSIGNED NULL,
 download_count INT UNSIGNED NOT NULL DEFAULT 0,
 revoked_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL,
 FOREIGN KEY(order_item_id) REFERENCES order_items(id) ON DELETE RESTRICT,
 FOREIGN KEY(asset_id) REFERENCES digital_assets(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS download_logs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 grant_id BIGINT UNSIGNED NOT NULL,
 downloaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(grant_id) REFERENCES download_grants(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS membership_plans (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 slug VARCHAR(120) NOT NULL UNIQUE,
 name VARCHAR(150) NOT NULL,
 amount_cents INT UNSIGNED NOT NULL,
 currency CHAR(3) NOT NULL DEFAULT 'USD',
 billing_interval ENUM('month','year') NOT NULL DEFAULT 'month',
 active TINYINT(1) NOT NULL DEFAULT 0,
 provider_price_id VARCHAR(190) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS subscriptions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 plan_id BIGINT UNSIGNED NOT NULL,
 provider VARCHAR(40) NOT NULL,
 provider_subscription_id VARCHAR(190) NOT NULL,
 status ENUM('incomplete','trialing','active','past_due','cancelled','expired') NOT NULL DEFAULT 'incomplete',
 current_period_start DATETIME NULL,
 current_period_end DATETIME NULL,
 cancel_at_period_end TINYINT(1) NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_subscription(provider,provider_subscription_id),
 KEY ix_subscription_user(user_id,status),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE RESTRICT,
 FOREIGN KEY(plan_id) REFERENCES membership_plans(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_log (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 actor_id BIGINT UNSIGNED NULL,
 action VARCHAR(100) NOT NULL,
 resource_type VARCHAR(60) NOT NULL,
 resource_id BIGINT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO blog_categories(slug,name) VALUES
 ('art-interiors','Art & interiors'),('botanical-art','Botanical art'),
 ('wall-art-guides','Wall art guides'),('decor-inspiration','Decor inspiration'),
 ('printing-guides','Printing guides');

-- Current digital preview catalogue: seeded as drafts, not available for payment.
INSERT IGNORE INTO product_categories(slug,name) VALUES
 ('vintage-botanical-prints','Vintage Botanical Prints'),
 ('abstract-art-prints','Abstract Art Prints'),
 ('botanical-art-prints','Botanical Art Prints'),
 ('vintage-travel-posters','Vintage Travel Posters'),
 ('minimalist-art-prints','Minimalist Art Prints'),
 ('landscape-art-prints','Landscape Art Prints'),
 ('art-deco-prints','Art Deco Prints'),
 ('japanese-art-prints','Japanese-Inspired Art Prints'),
 ('black-and-white-art-prints','Black and White Art Prints'),
 ('vintage-art-prints','Vintage-Inspired Art Prints');
INSERT IGNORE INTO products(slug,title,description,kind,status,price_cents,currency,preview_image) VALUES
 ('rosa-gallica-study','Apothecary’s Rose – Vintage Botanical Print','A richly colored vintage-inspired study of the apothecary’s rose (Rosa gallica). Deep crimson petals, a flowering stem, leafy detail and rosehip studies appear on aged ivory paper.','digital_print','draft',699,'USD','/assets/prints/rosa-gallica-study.webp'),
 ('himalayan-blue-poppy','Himalayan Blue Poppy – Vintage Botanical Print','An antique-inspired illustration of the Himalayan blue poppy (Meconopsis), pairing luminous blue petals with soft green foliage and delicate botanical details on warm parchment.','digital_print','draft',699,'USD','/assets/prints/himalayan-blue-poppy.webp'),
 ('vintage-monkey-orchid-botanical-print','Monkey Orchid – Vintage Botanical Print','An unusual orchid (Dracula simia) with burgundy sepals, a monkey-like flower center, long leaves and fine roots. Cursive annotations and detail panels evoke an antique botanical notebook.','digital_print','draft',699,'USD','/assets/prints/vintage-monkey-orchid-botanical-print.webp'),
 ('vintage-maidenhair-fern-botanical-print','Maidenhair Fern – Vintage Botanical Print','A vintage-inspired maidenhair fern (Adiantum pedatum) study in olive green, with fan-shaped leaflets, slender stems, rhizome and curled new growth. Handwritten-style notes give it a natural-history aesthetic.','digital_print','draft',699,'USD','/assets/prints/vintage-maidenhair-fern-botanical-print.webp'),
 ('vintage-artichoke-botanical-print','Artichoke – Vintage Botanical Print','A vintage-inspired globe artichoke (Cynara scolymus) with sculptural green and purple bracts, silvery leaves and illustrated section studies. Fine ink textures and flowing cursive bring the charm of an antique kitchen herbarium.','digital_print','draft',699,'USD','/assets/prints/vintage-artichoke-botanical-print.webp'),
 ('vintage-sunflower-botanical-print','Sunflower – Vintage Botanical Print','A golden sunflower (Helianthus annuus) with richly detailed petals, olive-green leaves, a visiting bee and studies of florets, seeds and the flower head. Flowing handwritten-style annotations and ivory paper evoke an antique natural history notebook.','digital_print','draft',699,'USD','/assets/prints/vintage-sunflower-botanical-print.webp');
INSERT IGNORE INTO product_category(product_id,category_id) SELECT p.id,c.id FROM products p JOIN product_categories c ON c.slug='vintage-botanical-prints' WHERE p.slug='rosa-gallica-study';
INSERT IGNORE INTO product_category(product_id,category_id) SELECT p.id,c.id FROM products p JOIN product_categories c ON c.slug='botanical-art-prints' WHERE p.slug='rosa-gallica-study';
INSERT IGNORE INTO product_category(product_id,category_id) SELECT p.id,c.id FROM products p JOIN product_categories c ON c.slug='vintage-art-prints' WHERE p.slug='rosa-gallica-study';
INSERT IGNORE INTO product_category(product_id,category_id) SELECT p.id,c.id FROM products p JOIN product_categories c ON c.slug='vintage-botanical-prints' WHERE p.slug='himalayan-blue-poppy';
INSERT IGNORE INTO product_category(product_id,category_id) SELECT p.id,c.id FROM products p JOIN product_categories c ON c.slug='botanical-art-prints' WHERE p.slug='himalayan-blue-poppy';
INSERT IGNORE INTO product_category(product_id,category_id) SELECT p.id,c.id FROM products p JOIN product_categories c ON c.slug='vintage-art-prints' WHERE p.slug='himalayan-blue-poppy';
INSERT IGNORE INTO product_category(product_id,category_id) SELECT p.id,c.id FROM products p JOIN product_categories c ON c.slug='vintage-botanical-prints' WHERE p.slug='vintage-monkey-orchid-botanical-print';
INSERT IGNORE INTO product_category(product_id,category_id) SELECT p.id,c.id FROM products p JOIN product_categories c ON c.slug='botanical-art-prints' WHERE p.slug='vintage-monkey-orchid-botanical-print';
INSERT IGNORE INTO product_category(product_id,category_id) SELECT p.id,c.id FROM products p JOIN product_categories c ON c.slug='vintage-art-prints' WHERE p.slug='vintage-monkey-orchid-botanical-print';
INSERT IGNORE INTO product_category(product_id,category_id) SELECT p.id,c.id FROM products p JOIN product_categories c ON c.slug='vintage-botanical-prints' WHERE p.slug='vintage-maidenhair-fern-botanical-print';
INSERT IGNORE INTO product_category(product_id,category_id) SELECT p.id,c.id FROM products p JOIN product_categories c ON c.slug='botanical-art-prints' WHERE p.slug='vintage-maidenhair-fern-botanical-print';
INSERT IGNORE INTO product_category(product_id,category_id) SELECT p.id,c.id FROM products p JOIN product_categories c ON c.slug='vintage-art-prints' WHERE p.slug='vintage-maidenhair-fern-botanical-print';
INSERT IGNORE INTO product_category(product_id,category_id) SELECT p.id,c.id FROM products p JOIN product_categories c ON c.slug='vintage-botanical-prints' WHERE p.slug='vintage-artichoke-botanical-print';
INSERT IGNORE INTO product_category(product_id,category_id) SELECT p.id,c.id FROM products p JOIN product_categories c ON c.slug='botanical-art-prints' WHERE p.slug='vintage-artichoke-botanical-print';
INSERT IGNORE INTO product_category(product_id,category_id) SELECT p.id,c.id FROM products p JOIN product_categories c ON c.slug='vintage-art-prints' WHERE p.slug='vintage-artichoke-botanical-print';
INSERT IGNORE INTO product_category(product_id,category_id) SELECT p.id,c.id FROM products p JOIN product_categories c ON c.slug='vintage-botanical-prints' WHERE p.slug='vintage-sunflower-botanical-print';
INSERT IGNORE INTO product_category(product_id,category_id) SELECT p.id,c.id FROM products p JOIN product_categories c ON c.slug='botanical-art-prints' WHERE p.slug='vintage-sunflower-botanical-print';
INSERT IGNORE INTO product_category(product_id,category_id) SELECT p.id,c.id FROM products p JOIN product_categories c ON c.slug='vintage-art-prints' WHERE p.slug='vintage-sunflower-botanical-print';

-- Public catalog previews of selected generated artwork. The actual product
-- remains in draft status until a downloadable file and checkout are ready.
CREATE TABLE IF NOT EXISTS pinterest_product_previews (
    product_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    source_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    published_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    visible TINYINT(1) NOT NULL DEFAULT 1,
    KEY ix_pinterest_preview_visible (visible, published_at),
    CONSTRAINT fk_pinterest_preview_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



CREATE TABLE IF NOT EXISTS pinterest_collections (
 id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 owner_id BIGINT UNSIGNED NOT NULL,
 post_id BIGINT UNSIGNED NULL UNIQUE,
 settings_json MEDIUMTEXT NOT NULL,
 plan_json MEDIUMTEXT NULL,
 drawings_json MEDIUMTEXT NOT NULL,
 manifest_json MEDIUMTEXT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 KEY ix_collection_owner(owner_id,updated_at),
 FOREIGN KEY(owner_id) REFERENCES users(id) ON DELETE RESTRICT,
 FOREIGN KEY(post_id) REFERENCES blog_posts(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Coloring button analytics (post_id 0 identifies the public Cozy gallery).
CREATE TABLE IF NOT EXISTS coloring_activity (
  post_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
  image_path VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  image_title VARCHAR(250) NOT NULL,
  download_clicks BIGINT UNSIGNED NOT NULL DEFAULT 0,
  color_clicks BIGINT UNSIGNED NOT NULL DEFAULT 0,
  last_clicked_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (post_id, image_path),
  KEY ix_coloring_activity_last_click (last_clicked_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Public page-view log (no raw IP addresses or query strings).
CREATE TABLE IF NOT EXISTS page_visits (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  country_code CHAR(2) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  page_path VARCHAR(512) NOT NULL,
  visited_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_page_visits_recent (visited_at,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
