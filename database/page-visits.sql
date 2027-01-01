-- Run in the sophiaarthouse database. Safe to run more than once.
CREATE TABLE IF NOT EXISTS page_visits (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  country_code CHAR(2) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  page_path VARCHAR(512) NOT NULL,
  visited_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_page_visits_recent (visited_at,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
