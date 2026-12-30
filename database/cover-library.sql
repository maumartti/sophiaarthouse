CREATE TABLE IF NOT EXISTS blog_pinterest_cover_usage (
  post_id BIGINT UNSIGNED NOT NULL,
  cover_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  used_at DATETIME NULL,
  PRIMARY KEY(post_id,cover_key),
  KEY ix_cover_used_at(used_at),
  FOREIGN KEY(post_id) REFERENCES blog_posts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
