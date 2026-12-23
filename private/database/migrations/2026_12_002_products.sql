-- Faz 1: ürünler, kategoriler, kurlar, fiyat geçmişi, stok altyapısı

CREATE TABLE IF NOT EXISTS exchange_rates (
    code VARCHAR(10) NOT NULL PRIMARY KEY,
    name VARCHAR(60) NOT NULL,
    type ENUM('currency','gold') NOT NULL DEFAULT 'currency',
    buy DECIMAL(15,4) NOT NULL DEFAULT 0,
    sell DECIMAL(15,4) NOT NULL DEFAULT 0,
    prev_sell DECIMAL(15,4) NULL,
    source_time DATETIME NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Günlük kapanış (gün içindeki son değer); grafik ve geçmiş için
CREATE TABLE IF NOT EXISTS exchange_rate_history (
    code VARCHAR(10) NOT NULL,
    day DATE NOT NULL,
    buy DECIMAL(15,4) NOT NULL,
    sell DECIMAL(15,4) NOT NULL,
    PRIMARY KEY (code, day)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    default_profit_rate DECIMAL(7,2) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    stock_code VARCHAR(30) NOT NULL,
    barcode VARCHAR(50) NULL,
    name VARCHAR(200) NOT NULL,
    brand VARCHAR(100) NULL,
    category_id INT UNSIGNED NULL,
    unit_id INT UNSIGNED NULL,
    vat_rate_id INT UNSIGNED NULL,
    vat_rate DECIMAL(5,2) NOT NULL DEFAULT 20.00,

    cost_price DECIMAL(15,4) NOT NULL DEFAULT 0,
    cost_currency CHAR(3) NOT NULL DEFAULT 'TRY',
    cost_includes_vat TINYINT(1) NOT NULL DEFAULT 0,
    profit_rate DECIMAL(7,2) NOT NULL DEFAULT 0,
    price_mode ENUM('auto','manual') NOT NULL DEFAULT 'auto',
    sale_price DECIMAL(15,2) NOT NULL DEFAULT 0,
    price_updated_at DATETIME NULL,

    photo VARCHAR(255) NULL,
    shelf VARCHAR(50) NULL,
    notes TEXT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    is_favorite TINYINT(1) NOT NULL DEFAULT 0,
    favorite_order INT NOT NULL DEFAULT 0,

    -- Stok altyapısı (ayarlardan açılana kadar kullanılmaz)
    track_stock TINYINT(1) NOT NULL DEFAULT 0,
    stock_qty DECIMAL(15,3) NOT NULL DEFAULT 0,
    min_stock DECIMAL(15,3) NULL,
    max_stock DECIMAL(15,3) NULL,

    created_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_stock_code (stock_code),
    UNIQUE KEY uq_barcode (barcode),
    KEY idx_name (name),
    KEY idx_category (category_id),
    KEY idx_currency (cost_currency, price_mode),
    CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES product_categories(id) ON DELETE SET NULL,
    CONSTRAINT fk_products_unit FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE RESTRICT,
    CONSTRAINT fk_products_vat FOREIGN KEY (vat_rate_id) REFERENCES vat_rates(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_price_history (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    cost_price DECIMAL(15,4) NOT NULL,
    cost_currency CHAR(3) NOT NULL,
    profit_rate DECIMAL(7,2) NOT NULL,
    sale_price DECIMAL(15,2) NOT NULL,
    rate_used DECIMAL(15,4) NULL,
    source VARCHAR(20) NOT NULL DEFAULT 'manual',
    user_id INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_product (product_id, created_at),
    CONSTRAINT fk_price_hist_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Stok hareketleri (altyapı; stok modülü açıldığında kullanılacak)
CREATE TABLE IF NOT EXISTS stock_movements (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    type ENUM('in','out','adjust') NOT NULL,
    quantity DECIMAL(15,3) NOT NULL,
    unit_cost DECIMAL(15,4) NULL,
    reference_type VARCHAR(30) NULL,
    reference_id INT UNSIGNED NULL,
    note VARCHAR(255) NULL,
    user_id INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_product (product_id, created_at),
    KEY idx_ref (reference_type, reference_id),
    CONSTRAINT fk_stock_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO product_categories (name, default_profit_rate, sort_order) VALUES
    ('Hırdavat', 35, 1),
    ('El Aletleri', 30, 2),
    ('Elektrikli Aletler', 25, 3),
    ('Bağlantı Elemanları', 40, 4),
    ('Tesisat', 30, 5),
    ('Elektrik', 30, 6),
    ('Boya ve Yapı Kimyasalları', 25, 7),
    ('Bahçe', 30, 8),
    ('İş Güvenliği', 35, 9);
