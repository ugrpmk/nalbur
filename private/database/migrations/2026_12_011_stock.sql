-- Stok modülü: varsayılan açık yeni yetkiler mevcut personele de verilir

UPDATE users
SET permissions = JSON_ARRAY_APPEND(COALESCE(permissions, '[]'), '$', 'stock.view')
WHERE role <> 'admin' AND NOT JSON_CONTAINS(COALESCE(permissions, '[]'), '"stock.view"');

UPDATE users
SET permissions = JSON_ARRAY_APPEND(COALESCE(permissions, '[]'), '$', 'shortage.add')
WHERE role <> 'admin' AND NOT JSON_CONTAINS(COALESCE(permissions, '[]'), '"shortage.add"');

CREATE INDEX IF NOT EXISTS idx_stock_created ON stock_movements (created_at);
