-- Panelden GitHub güncellemesi kaldırıldı: ayarları (varsa kayıtlı erişim anahtarı dahil) ve görev kaydı silinir
DELETE FROM settings WHERE `key` LIKE 'update.%';
DELETE FROM cron_runs WHERE task = 'update_check';
