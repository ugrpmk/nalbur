-- Eski yüklenen düşük çözünürlüklü logo sıfırlanır (logo yoksa firma adı yazılır)
UPDATE settings SET value = '' WHERE `key` = 'company.logo';
