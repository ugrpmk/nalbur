-- Eksik listesi ve toptancı siparişleri

CREATE TABLE IF NOT EXISTS purchase_orders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_no VARCHAR(20) NOT NULL,
    supplier_id INT UNSIGNED NOT NULL,
    order_date DATE NOT NULL,
    expected_date DATE NULL,
    status ENUM('draft','sent','received','cancelled') NOT NULL DEFAULT 'draft',
    notes VARCHAR(1000) NULL,
    sent_at DATETIME NULL,
    received_at DATETIME NULL,
    transaction_id INT UNSIGNED NULL,
    user_id INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_po_no (order_no),
    KEY idx_po_status (status, order_date),
    KEY idx_po_supplier (supplier_id),
    CONSTRAINT fk_po_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shortages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NULL,
    name VARCHAR(200) NOT NULL,
    quantity DECIMAL(15,3) NULL,
    unit VARCHAR(10) NULL,
    note VARCHAR(300) NULL,
    supplier_id INT UNSIGNED NULL,
    is_urgent TINYINT(1) NOT NULL DEFAULT 0,
    source ENUM('manual','stock') NOT NULL DEFAULT 'manual',
    status ENUM('open','ordered','done') NOT NULL DEFAULT 'open',
    order_id INT UNSIGNED NULL,
    created_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    done_at DATETIME NULL,
    KEY idx_shortages_status (status),
    KEY idx_shortages_product (product_id),
    KEY idx_shortages_order (order_id),
    CONSTRAINT fk_shortages_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE SET NULL,
    CONSTRAINT fk_shortages_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers (id) ON DELETE SET NULL,
    CONSTRAINT fk_shortages_order FOREIGN KEY (order_id) REFERENCES purchase_orders (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS purchase_order_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NULL,
    name VARCHAR(200) NOT NULL,
    quantity DECIMAL(15,3) NOT NULL DEFAULT 1,
    unit VARCHAR(10) NULL,
    note VARCHAR(300) NULL,
    sort_order INT NOT NULL DEFAULT 0,
    KEY idx_poi_order (order_id),
    CONSTRAINT fk_poi_order FOREIGN KEY (order_id) REFERENCES purchase_orders (id) ON DELETE CASCADE,
    CONSTRAINT fk_poi_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
