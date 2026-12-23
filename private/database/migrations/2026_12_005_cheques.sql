-- Faz 4: alınan ve verilen çek / senetler

CREATE TABLE IF NOT EXISTS cheques (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    direction ENUM('received','issued') NOT NULL,
    kind ENUM('cheque','note') NOT NULL DEFAULT 'cheque',
    number VARCHAR(50) NULL,
    bank_name VARCHAR(100) NULL,
    branch VARCHAR(100) NULL,
    drawer VARCHAR(150) NULL,
    amount DECIMAL(15,2) NOT NULL,
    issue_date DATE NOT NULL,
    due_date DATE NOT NULL,
    status ENUM('portfolio','deposited','collected','endorsed','returned','bounced','pending','paid','cancelled') NOT NULL,
    status_date DATE NULL,
    customer_id INT UNSIGNED NULL,
    supplier_id INT UNSIGNED NULL,
    customer_transaction_id INT UNSIGNED NULL,
    supplier_transaction_id INT UNSIGNED NULL,
    endorsed_supplier_id INT UNSIGNED NULL,
    endorse_transaction_id INT UNSIGNED NULL,
    bank_account_id INT UNSIGNED NULL,
    photo VARCHAR(255) NULL,
    notes VARCHAR(500) NULL,
    created_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_due (due_date, status),
    KEY idx_status (direction, status),
    KEY idx_customer (customer_id),
    KEY idx_supplier (supplier_id),
    KEY idx_ctrans (customer_transaction_id),
    KEY idx_strans (supplier_transaction_id),
    CONSTRAINT fk_cheque_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
    CONSTRAINT fk_cheque_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL,
    CONSTRAINT fk_cheque_endorsed FOREIGN KEY (endorsed_supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cheque_events (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cheque_id INT UNSIGNED NOT NULL,
    status VARCHAR(20) NOT NULL,
    event_date DATE NOT NULL,
    note VARCHAR(500) NULL,
    user_id INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_cheque (cheque_id, id),
    CONSTRAINT fk_cevent_cheque FOREIGN KEY (cheque_id) REFERENCES cheques(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Faz 3'te toptancıya verilen çek/senetleri aktar
INSERT INTO cheques (direction, kind, number, bank_name, drawer, amount, issue_date, due_date, status, supplier_id, supplier_transaction_id, bank_account_id, created_by)
SELECT 'issued', t.payment_method, t.doc_number, t.doc_bank, NULL, t.credit, t.trans_date, t.doc_due_date, 'pending', t.supplier_id, t.id, t.bank_account_id, t.user_id
FROM supplier_transactions t
WHERE t.type = 'payment' AND t.payment_method IN ('cheque','note') AND t.doc_due_date IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM cheques c WHERE c.supplier_transaction_id = t.id);

UPDATE supplier_transactions t JOIN cheques c ON c.supplier_transaction_id = t.id
SET t.reference_type = 'cheque', t.reference_id = c.id
WHERE t.reference_id IS NULL;

INSERT INTO cheque_events (cheque_id, status, event_date, note, user_id)
SELECT c.id, 'pending', c.issue_date, 'Toptancıya verildi', c.created_by FROM cheques c
WHERE NOT EXISTS (SELECT 1 FROM cheque_events e WHERE e.cheque_id = c.id);
