-- Teklif çıktısında KDV ayrıca gösterilsin mi (varsayılan: hayır, fiyatlar KDV dahil)
ALTER TABLE quotes ADD COLUMN IF NOT EXISTS show_vat TINYINT(1) NOT NULL DEFAULT 0 AFTER display_vat;
UPDATE quotes SET display_vat = 'incl' WHERE show_vat = 0;

-- Banka hesapları belgelerde varsayılan olarak gösterilmez
UPDATE settings SET value = '0' WHERE `key` = 'quote.show_banks';
