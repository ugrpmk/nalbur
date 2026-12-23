-- Faz 3: toptancılar, alışlar ve ödemeler

CREATE TABLE IF NOT EXISTS suppliers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    contact_person VARCHAR(100) NULL,
    phone VARCHAR(30) NULL,
    phone2 VARCHAR(30) NULL,
    email VARCHAR(150) NULL,
    address VARCHAR(500) NULL,
    tax_office VARCHAR(100) NULL,
    tax_number VARCHAR(20) NULL,
    iban VARCHAR(34) NULL,
    iban_holder VARCHAR(150) NULL,
    payment_days INT UNSIGNED NULL,
    notes TEXT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- debit: bizim borcumuz artar (alış, açılış). credit: borç azalır (ödeme, iade).
CREATE TABLE IF NOT EXISTS supplier_transactions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    supplier_id INT UNSIGNED NOT NULL,
    type ENUM('purchase','payment','return','opening','adjust_debit','adjust_credit') NOT NULL,
    doc_no VARCHAR(20) NOT NULL,
    invoice_no VARCHAR(50) NULL,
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
    bank_account_id INT UNSIGNED NULL,
    card_name VARCHAR(100) NULL,
    doc_number VARCHAR(50) NULL,
    doc_bank VARCHAR(100) NULL,
    doc_due_date DATE NULL,
    reference_type VARCHAR(30) NULL,
    reference_id INT UNSIGNED NULL,
    user_id INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_doc (doc_no),
    KEY idx_supplier (supplier_id, trans_date, id),
    KEY idx_date (trans_date),
    KEY idx_due (due_date),
    KEY idx_doc_due (doc_due_date),
    CONSTRAINT fk_strans_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS supplier_transaction_items (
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
    CONSTRAINT fk_sitems_trans FOREIGN KEY (transaction_id) REFERENCES supplier_transactions(id) ON DELETE CASCADE,
    CONSTRAINT fk_sitems_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ürünün son alındığı toptancı (eksik listesi / sipariş için)
ALTER TABLE products ADD COLUMN IF NOT EXISTS last_supplier_id INT UNSIGNED NULL AFTER notes;
ALTER TABLE products ADD COLUMN IF NOT EXISTS last_purchase_at DATE NULL AFTER last_supplier_id;
