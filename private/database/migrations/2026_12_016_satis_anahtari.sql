-- Bağlantı kopunca yeniden gönderilen sepet ikinci kez satış olarak kaydedilmesin

ALTER TABLE sales ADD COLUMN client_key VARCHAR(40) NULL, ADD UNIQUE KEY uq_sales_client_key (client_key);
