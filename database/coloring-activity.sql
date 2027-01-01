-- Run in the sophiaarthouse database. Safe to run once or multiple times.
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
