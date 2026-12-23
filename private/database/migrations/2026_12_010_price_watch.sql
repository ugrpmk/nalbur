-- İnternet fiyat takibi

CREATE TABLE IF NOT EXISTS price_watch_links (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    url VARCHAR(1000) NOT NULL,
    site VARCHAR(100) NOT NULL,
    last_price DECIMAL(15,2) NULL,
    price_source ENUM('auto','manual') NULL,
    last_checked_at DATETIME NULL,
    last_ok_at DATETIME NULL,
    last_error VARCHAR(300) NULL,
    fail_count INT UNSIGNED NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_pwl_product (product_id),
    KEY idx_pwl_due (is_active, last_checked_at),
    CONSTRAINT fk_pwl_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS price_watch_history (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    link_id INT UNSIGNED NOT NULL,
    price DECIMAL(15,2) NOT NULL,
    our_price DECIMAL(15,2) NULL,
    checked_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_pwh_link (link_id, checked_at),
    CONSTRAINT fk_pwh_link FOREIGN KEY (link_id) REFERENCES price_watch_links (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
