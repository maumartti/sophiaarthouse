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
