-- Müşteri iadesi: satış fişinden kısmi iade ve veresiye hesabına iade

ALTER TABLE customer_transactions
    MODIFY type ENUM('sale','payment','opening','adjust_debit','adjust_credit','return') NOT NULL;

CREATE TABLE IF NOT EXISTS sale_returns (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    return_no VARCHAR(20) NOT NULL,
    sale_id INT UNSIGNED NOT NULL,
    customer_id INT UNSIGNED DEFAULT NULL,
    refund_method ENUM('cash','card','transfer','credit') NOT NULL,
    total DECIMAL(15,2) NOT NULL DEFAULT 0,
    vat_total DECIMAL(15,2) NOT NULL DEFAULT 0,
    cost_total DECIMAL(15,2) DEFAULT NULL,
    reason VARCHAR(300) DEFAULT NULL,
    transaction_id INT UNSIGNED DEFAULT NULL,
    user_id INT UNSIGNED DEFAULT NULL,
    returned_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_return_no (return_no),
    KEY idx_return_sale (sale_id),
    KEY idx_return_date (returned_at),
    CONSTRAINT fk_return_sale FOREIGN KEY (sale_id) REFERENCES sales (id) ON DELETE CASCADE,
    CONSTRAINT fk_return_customer FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sale_return_items (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    return_id INT UNSIGNED NOT NULL,
    sale_item_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED DEFAULT NULL,
    name VARCHAR(200) NOT NULL,
    quantity DECIMAL(15,3) NOT NULL,
    unit VARCHAR(10) DEFAULT NULL,
    unit_price DECIMAL(15,4) NOT NULL DEFAULT 0,
    vat_rate DECIMAL(5,2) NOT NULL DEFAULT 0,
    line_vat DECIMAL(15,2) NOT NULL DEFAULT 0,
    line_total DECIMAL(15,2) NOT NULL DEFAULT 0,
    unit_cost DECIMAL(15,4) DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_ritem_return (return_id),
    KEY idx_ritem_sale_item (sale_item_id),
    CONSTRAINT fk_ritem_return FOREIGN KEY (return_id) REFERENCES sale_returns (id) ON DELETE CASCADE,
    CONSTRAINT fk_ritem_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
