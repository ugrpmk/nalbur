-- Faz 2: müşteriler ve veresiye (cari hareketler)

CREATE TABLE IF NOT EXISTS customers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    phone VARCHAR(30) NULL,
    phone2 VARCHAR(30) NULL,
    email VARCHAR(150) NULL,
    address VARCHAR(500) NULL,
    tax_office VARCHAR(100) NULL,
    tax_number VARCHAR(20) NULL,
    credit_limit DECIMAL(15,2) NULL,
    payment_days INT UNSIGNED NULL,
    notes TEXT NULL,
    public_token CHAR(32) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    last_reminded_at DATETIME NULL,
    created_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_token (public_token),
    KEY idx_name (name),
    KEY idx_phone (phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cari hareketler: borç (veresiye, açılış) ve alacak (tahsilat)
CREATE TABLE IF NOT EXISTS customer_transactions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id INT UNSIGNED NOT NULL,
    type ENUM('sale','payment','opening','adjust_debit','adjust_credit') NOT NULL,
    doc_no VARCHAR(20) NOT NULL,
    trans_date DATE NOT NULL,
    due_date DATE NULL,
    description VARCHAR(500) NULL,
    entry_mode ENUM('items','amount') NOT NULL DEFAULT 'amount',
    prices_include_vat TINYINT(1) NOT NULL DEFAULT 1,
    subtotal DECIMAL(15,2) NOT NULL DEFAULT 0,
    discount_total DECIMAL(15,2) NOT NULL DEFAULT 0,
    vat_total DECIMAL(15,2) NOT NULL DEFAULT 0,
    debit DECIMAL(15,2) NOT NULL DEFAULT 0,
    credit DECIMAL(15,2) NOT NULL DEFAULT 0,
    payment_method ENUM('cash','card','transfer','cheque','note','other') NULL,
    reference_type VARCHAR(30) NULL,
    reference_id INT UNSIGNED NULL,
    user_id INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_doc (doc_no),
    KEY idx_customer (customer_id, trans_date, id),
    KEY idx_date (trans_date),
    KEY idx_due (due_date),
    CONSTRAINT fk_ctrans_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customer_transaction_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    transaction_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NULL,
    name VARCHAR(200) NOT NULL,
    quantity DECIMAL(15,3) NOT NULL DEFAULT 1,
    unit VARCHAR(10) NULL,
    unit_price DECIMAL(15,4) NOT NULL DEFAULT 0,
    vat_rate DECIMAL(5,2) NOT NULL DEFAULT 0,
    discount_rate DECIMAL(5,2) NOT NULL DEFAULT 0,
    line_net DECIMAL(15,2) NOT NULL DEFAULT 0,
    line_vat DECIMAL(15,2) NOT NULL DEFAULT 0,
    line_total DECIMAL(15,2) NOT NULL DEFAULT 0,
    sort_order INT NOT NULL DEFAULT 0,
    KEY idx_trans (transaction_id),
    KEY idx_product (product_id),
    CONSTRAINT fk_citems_trans FOREIGN KEY (transaction_id) REFERENCES customer_transactions(id) ON DELETE CASCADE,
    CONSTRAINT fk_citems_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
