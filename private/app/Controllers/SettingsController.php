<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\Logger;
use App\Core\Mailer;
use App\Core\Settings;
use App\Core\Telegram;
use App\Core\Upload;

final class SettingsController extends Controller
{
    /** Basit liste ayarları (KDV, birim, banka) için alan tanımları */
    private const LISTS = [
        'kdv' => [
            'table' => 'vat_rates',
            'title' => 'KDV Oranları',
            'singular' => 'KDV oranı',
            'order' => 'sort_order, rate DESC',
            'fields' => [
                'name' => ['label' => 'Adı', 'type' => 'text', 'required' => true, 'placeholder' => 'KDV %20'],
                'rate' => ['label' => 'Oran (%)', 'type' => 'decimal', 'required' => true],
                'is_default' => ['label' => 'Varsayılan', 'type' => 'bool', 'unique_flag' => true],
                'is_active' => ['label' => 'Aktif', 'type' => 'bool', 'default' => 1],
                'sort_order' => ['label' => 'Sıra', 'type' => 'int'],
            ],
        ],
        'birimler' => [
            'table' => 'units',
            'title' => 'Birimler',
            'singular' => 'birim',
            'order' => 'sort_order, name',
            'fields' => [
                'name' => ['label' => 'Adı', 'type' => 'text', 'required' => true, 'placeholder' => 'Metre'],
                'short_name' => ['label' => 'Kısaltma', 'type' => 'text', 'required' => true, 'placeholder' => 'm'],
                'allow_decimal' => ['label' => 'Küsuratlı miktar', 'type' => 'bool', 'help' => '2,5 kg gibi'],
                'is_active' => ['label' => 'Aktif', 'type' => 'bool', 'default' => 1],
                'sort_order' => ['label' => 'Sıra', 'type' => 'int'],
            ],
        ],
        'kategoriler' => [
            'table' => 'product_categories',
            'title' => 'Ürün Kategorileri',
            'singular' => 'kategori',
            'order' => 'sort_order, name',
            'fields' => [
                'name' => ['label' => 'Adı', 'type' => 'text', 'required' => true],
                'default_profit_rate' => ['label' => 'Varsayılan kâr %', 'type' => 'decimal', 'nullable' => true, 'help' => 'Yeni üründe kategori seçilince kullanılır'],
                'is_active' => ['label' => 'Aktif', 'type' => 'bool', 'default' => 1],
                'sort_order' => ['label' => 'Sıra', 'type' => 'int'],
            ],
        ],
        'banka' => [
            'table' => 'bank_accounts',
            'title' => 'Banka Hesapları',
            'singular' => 'banka hesabı',
            'order' => 'sort_order, bank_name',
            'fields' => [
                'bank_name' => ['label' => 'Banka', 'type' => 'text', 'required' => true, 'placeholder' => 'Ziraat Bankası'],
                'account_holder' => ['label' => 'Hesap sahibi', 'type' => 'text', 'required' => true],
                'iban' => ['label' => 'IBAN', 'type' => 'iban', 'required' => true, 'placeholder' => 'TR00 0000 0000 0000 0000 0000 00'],
                'branch' => ['label' => 'Şube', 'type' => 'text'],
                'currency' => ['label' => 'Para birimi', 'type' => 'select', 'options' => ['TRY' => 'TL', 'USD' => 'USD', 'EUR' => 'EUR']],
                'show_on_documents' => ['label' => 'Belgelerde göster', 'type' => 'bool', 'default' => 1, 'help' => 'Teklif ve ekstrelerde seçilebilir'],
                'is_default' => ['label' => 'Varsayılan', 'type' => 'bool', 'unique_flag' => true],
                'is_active' => ['label' => 'Aktif', 'type' => 'bool', 'default' => 1],
                'sort_order' => ['label' => 'Sıra', 'type' => 'int'],
            ],
        ],
    ];

    public function index(): void
    {
        redirect('/ayarlar/firma');
    }

    // ---- Firma ----

    public function company(): void
    {
        $this->view('settings/company', ['title' => 'Firma Bilgileri', 'tab' => 'firma']);
    }

    public function saveCompany(): void
    {
        $fields = ['name', 'title', 'address', 'phone', 'email', 'tax_office', 'tax_number', 'footer_note'];
        $values = [];
        foreach ($fields as $f) {
            $values['company.' . $f] = (string) input($f, '');
        }
        if ($values['company.name'] === '') {
            $this->failWith(['name' => 'Firma adı boş olamaz.']);
        }
        if ($values['company.email'] !== '' && !filter_var($values['company.email'], FILTER_VALIDATE_EMAIL)) {
            $this->failWith(['email' => 'E-posta adresi geçersiz.']);
        }

        if (!empty($_FILES['logo']['name'])) {
            try {
                $path = Upload::image($_FILES['logo'], 'firma', 'logo', 800);
                $this->removeLogoFile();
                $values['company.logo'] = $path;
            } catch (\RuntimeException $e) {
                $this->failWith(['logo' => $e->getMessage()]);
            }
        }

        if (!empty($_FILES['icon']['name'])) {
            try {
                $info = @getimagesize((string) $_FILES['icon']['tmp_name']);
                if ($info && min($info[0], $info[1]) < 180) {
                    throw new \RuntimeException('İkon en az 180×180 piksel olmalı (512×512 önerilir).');
                }
                $path = Upload::image($_FILES['icon'], 'firma', 'ikon', 1024);
                $old = (string) Settings::get('company.icon');
                if ($old !== '') {
                    Upload::delete($old);
                }
                $values['company.icon'] = $path;
            } catch (\RuntimeException $e) {
                $this->failWith(['icon' => $e->getMessage()]);
            }
        }

        Settings::setMany($values);
        Logger::log('settings.company', 'Firma bilgileri güncellendi');
        flash('success', 'Firma bilgileri kaydedildi.');
        redirect('/ayarlar/firma');
    }

    public function deleteLogo(): void
    {
        $this->removeLogoFile();
        Settings::set('company.logo', '');
        Logger::log('settings.company', 'Firma logosu kaldırıldı');
        flash('success', 'Logo kaldırıldı.');
        redirect('/ayarlar/firma');
    }

    public function deleteIcon(): void
    {
        $old = (string) Settings::get('company.icon');
        if ($old !== '') {
            Upload::delete($old);
        }
        Settings::set('company.icon', '');
        Logger::log('settings.company', 'Uygulama ikonu kaldırıldı');
        flash('success', 'Uygulama ikonu kaldırıldı.');
        redirect('/ayarlar/firma');
    }

    private function removeLogoFile(): void
    {
        $old = (string) Settings::get('company.logo');
        if ($old !== '') {
            Upload::delete($old);
        }
    }

    // ---- Liste ayarları ----

    private function listDef(string $type): array
    {
        return self::LISTS[$type] ?? abort(404);
    }

    public function list(string $type): void
    {
        $def = $this->listDef($type);
        $rows = DB::all("SELECT * FROM `{$def['table']}` ORDER BY {$def['order']}");
        $editId = (int) input('duzenle', 0);
        $editing = $editId ? DB::one("SELECT * FROM `{$def['table']}` WHERE id = ?", [$editId]) : null;
        $this->view('settings/list', [
            'title' => $def['title'],
            'tab' => $type,
            'type' => $type,
            'def' => $def,
            'rows' => $rows,
            'editing' => $editing,
        ]);
    }

    public function saveListItem(string $type): void
    {
        $def = $this->listDef($type);
        $id = (int) input('id', 0);
        $data = [];
        $errors = [];

        foreach ($def['fields'] as $key => $f) {
            $raw = $_POST[$key] ?? null;
            switch ($f['type']) {
                case 'bool':
                    $data[$key] = !empty($raw) ? 1 : 0;
                    break;
                case 'int':
                    $data[$key] = (int) $raw;
                    break;
                case 'decimal':
                    $data[$key] = (!empty($f['nullable']) && trim((string) $raw) === '') ? null : parse_decimal($raw);
                    break;
                case 'iban':
                    $iban = normalize_iban((string) $raw);
                    if ($iban !== '' && !valid_iban($iban)) {
                        $errors[$key] = 'IBAN geçersiz. Lütfen kontrol edin.';
                    }
                    $data[$key] = $iban;
                    break;
                case 'select':
                    $data[$key] = array_key_exists((string) $raw, $f['options']) ? (string) $raw : array_key_first($f['options']);
                    break;
                default:
                    $data[$key] = trim((string) $raw);
            }
            if (!empty($f['required']) && ($data[$key] === '' || $data[$key] === null)) {
                $errors[$key] = $f['label'] . ' alanı zorunlu.';
            }
        }
        if ($errors) {
            $this->failWith($errors);
        }

        DB::transaction(function () use ($def, $data, $id) {
            foreach ($def['fields'] as $key => $f) {
                if (!empty($f['unique_flag']) && $data[$key] === 1) {
                    DB::query("UPDATE `{$def['table']}` SET `$key` = 0");
                }
            }
            if ($id) {
                DB::update($def['table'], $data, 'id = :id', ['id' => $id]);
            } else {
                DB::insert($def['table'], $data);
            }
        });

        $label = (string) reset($data);
        Logger::log('settings.' . $type, ($id ? 'Güncellendi: ' : 'Eklendi: ') . $def['singular'] . ' "' . $label . '"');
        flash('success', ucfirst($def['singular']) . ' kaydedildi.');
        redirect('/ayarlar/liste/' . $type);
    }

    public function deleteListItem(string $type, string $id): void
    {
        $def = $this->listDef($type);
        $row = DB::one("SELECT * FROM `{$def['table']}` WHERE id = ?", [(int) $id]) ?? abort(404);
        try {
            DB::query("DELETE FROM `{$def['table']}` WHERE id = ?", [(int) $id]);
            Logger::log('settings.' . $type, 'Silindi: ' . $def['singular'] . ' "' . reset($row) . '"', null, null, $row);
            flash('success', ucfirst($def['singular']) . ' silindi.');
        } catch (\PDOException) {
            flash('warning', 'Bu kayıt kullanımda olduğu için silinemedi. Bunun yerine pasif yapabilirsiniz.');
        }
        redirect('/ayarlar/liste/' . $type);
    }

    // ---- E-posta ----

    public function mail(): void
    {
        $this->view('settings/mail', ['title' => 'E-posta (SMTP)', 'tab' => 'eposta']);
    }

    public function saveMail(): void
    {
        $values = [
            'mail.enabled' => $this->checkbox('enabled'),
            'mail.host' => (string) input('host', ''),
            'mail.port' => (string) (int) input('port', 587),
            'mail.encryption' => in_array(input('encryption'), ['tls', 'ssl', 'none'], true) ? input('encryption') : 'tls',
            'mail.username' => (string) input('username', ''),
            'mail.from_address' => (string) input('from_address', ''),
            'mail.from_name' => (string) input('from_name', ''),
            'mail.notify_to' => (string) input('notify_to', ''),
        ];
        $password = (string) ($_POST['password'] ?? '');
        if ($password !== '') {
            $values['mail.password'] = $password;
        }
        if ($values['mail.from_address'] !== '' && !filter_var($values['mail.from_address'], FILTER_VALIDATE_EMAIL)) {
            $this->failWith(['from_address' => 'Gönderen e-posta adresi geçersiz.']);
        }
        Settings::setMany($values);
        Logger::log('settings.mail', 'E-posta ayarları güncellendi');
        flash('success', 'E-posta ayarları kaydedildi.');
        redirect('/ayarlar/eposta');
    }

    public function testMail(): void
    {
        try {
            Mailer::notify('Deneme e-postası', '<p>SMTP ayarlarınız doğru çalışıyor.</p><p>' . date('d.m.Y H:i') . '</p>');
            flash('success', 'Deneme e-postası gönderildi. Gelen kutunuzu kontrol edin.');
        } catch (\Throwable $e) {
            flash('danger', 'Gönderilemedi: ' . $e->getMessage());
        }
        redirect('/ayarlar/eposta');
    }

    // ---- Telegram ----

    public function telegram(): void
    {
        $this->view('settings/telegram', ['title' => 'Telegram', 'tab' => 'telegram']);
    }

    public function saveTelegram(): void
    {
        $values = [
            'telegram.enabled' => $this->checkbox('enabled'),
            'telegram.chat_id' => (string) input('chat_id', ''),
        ];
        $token = (string) input('bot_token', '');
        if ($token !== '') {
            if (!preg_match('/^\d+:[A-Za-z0-9_-]{30,}$/', $token)) {
                $this->failWith(['bot_token' => 'Bot anahtarı biçimi hatalı. BotFather\'ın verdiği anahtarı aynen yapıştırın.']);
            }
            $values['telegram.bot_token'] = $token;
        }
        Settings::setMany($values);
        Logger::log('settings.telegram', 'Telegram ayarları güncellendi');
        flash('success', 'Telegram ayarları kaydedildi.');
        redirect('/ayarlar/telegram');
    }

    public function testTelegram(): void
    {
        try {
            if (input('action') === 'find_chat') {
                $chats = Telegram::findChats();
                if (!$chats) {
                    flash('warning', 'Sohbet bulunamadı. Telegram\'da botunuza bir mesaj (ör. "merhaba") yazıp tekrar deneyin.');
                } else {
                    $first = array_key_first($chats);
                    Settings::set('telegram.chat_id', (string) $first);
                    flash('success', 'Sohbet bulundu ve kaydedildi: ' . $chats[$first] . ' (' . $first . ')');
                }
            } else {
                Telegram::send('✅ <b>' . e(Settings::get('company.name')) . '</b> bildirim testi başarılı.');
                flash('success', 'Deneme mesajı gönderildi.');
            }
        } catch (\Throwable $e) {
            flash('danger', $e->getMessage());
        }
        redirect('/ayarlar/telegram');
    }

    // ---- Bildirimler ----

    public function notifications(): void
    {
        $this->view('settings/notifications', ['title' => 'Bildirim Ayarları', 'tab' => 'bildirimler']);
    }

    public function saveNotifications(): void
    {
        $time = (string) input('daily_time', '09:00');
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) {
            $this->failWith(['daily_time' => 'Saat SS:DD biçiminde olmalı (ör. 09:00).']);
        }
        $days = array_filter(array_map('intval', preg_split('/[,;\s]+/', (string) input('cheque_days', ''))), fn ($d) => $d >= 0 && $d <= 60);
        $days = array_values(array_unique($days));
        rsort($days);
        $channels = array_intersect((array) ($_POST['channels'] ?? []), ['mail', 'telegram', 'push']);

        Settings::setMany([
            'notify.daily_time' => $time,
            'notify.cheque_days' => implode(',', $days ?: [7, 3, 1]),
            'notify.credit_overdue_days' => (string) max(1, (int) input('credit_overdue_days', 30)),
            'notify.credit_reminder_repeat_days' => (string) max(1, (int) input('credit_reminder_repeat_days', 7)),
            'notify.channels' => implode(',', $channels),
        ]);
        Logger::log('settings.notify', 'Bildirim ayarları güncellendi');
        flash('success', 'Bildirim ayarları kaydedildi.');
        redirect('/ayarlar/bildirimler');
    }

    public function testNotification(): void
    {
        $results = [];
        $push = \App\Services\Notifier::pushToUsers(\App\Services\Notifier::userIdsWith('settings.manage'), [
            'title' => 'Deneme bildirimi', 'body' => 'Bildirim ayarları çalışıyor.', 'url' => '/ayarlar/bildirimler', 'tag' => 'test',
        ]);
        if (\App\Services\Notifier::enabled('push')) {
            $results['tarayıcı'] = $push['sent'] . ' cihaz' . ($push['errors'] ? ' (' . implode(', ', array_unique($push['errors'])) . ')' : '');
        }
        foreach (\App\Services\Notifier::external('Deneme bildirimi', [['Bildirim ayarları', ['Bu bir deneme mesajıdır.', 'Gönderim: ' . date('d.m.Y H:i')]]], '/ayarlar/bildirimler') as $k => $v) {
            $results[$k === 'mail' ? 'e-posta' : $k] = $v;
        }
        if (!$results) {
            flash('warning', 'Açık bir kanal yok. E-posta / Telegram ayarlarını yapın veya Bildirimler sayfasından bu cihazda bildirimi açın.');
        } else {
            $ok = !array_filter($results, fn ($v) => str_starts_with($v, 'hata') || str_starts_with($v, '0 cihaz'));
            flash($ok ? 'success' : 'warning', 'Deneme: ' . implode(' · ', array_map(fn ($k, $v) => "$k: $v", array_keys($results), $results)));
        }
        redirect('/ayarlar/bildirimler');
    }

    public function sendDigest(): void
    {
        try {
            $r = \App\Services\Notifier::daily(true);
            flash('success', 'Günlük özet: ' . $r);
        } catch (\Throwable $e) {
            flash('danger', 'Özet gönderilemedi: ' . $e->getMessage());
        }
        redirect('/ayarlar/bildirimler');
    }

    // ---- Fiyat ve ürün ----

    public function pricing(): void
    {
        $this->view('settings/pricing', ['title' => 'Fiyat ve Ürün Ayarları', 'tab' => 'fiyat']);
    }

    public function savePricing(): void
    {
        $rounding = (string) input('rounding', '0.50');
        if (!array_key_exists($rounding, \App\Services\Pricing::ROUNDING_OPTIONS)) {
            $rounding = '0.50';
        }
        $prefix = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) input('code_prefix', 'TI')));
        $barcodePrefix = preg_replace('/\D/', '', (string) input('barcode_prefix', '29'));
        if ($prefix === '' || strlen($prefix) > 6) {
            $this->failWith(['code_prefix' => 'Stok kodu ön eki 1-6 harf/rakam olmalı.']);
        }
        if (!preg_match('/^2\d{1,2}$/', $barcodePrefix)) {
            $this->failWith(['barcode_prefix' => 'Mağaza içi barkod ön eki 2 ile başlamalı (20-29 arası önerilir).']);
        }
        $oldRounding = (string) Settings::get('price.rounding');
        Settings::setMany([
            'price.rounding' => $rounding,
            'price.default_profit' => (string) max(0, parse_decimal(input('default_profit', '30'))),
            'product.code_prefix' => $prefix,
            'product.barcode_prefix' => $barcodePrefix,
            'rates.interval_minutes' => (string) max(15, min(1440, (int) input('rates_interval', 60))),
            'stock.enabled' => $this->checkbox('stock_enabled'),
            'quote.valid_days' => (string) max(0, min(365, (int) input('quote_valid_days', 15))),
            'quote.show_banks' => $this->checkbox('quote_show_banks'),
            'quote.terms' => mb_substr(trim(str_replace("\r\n", "\n", (string) input('quote_terms', ''))), 0, 2000),
            'receipt.width' => input('receipt_width') === '58' ? '58' : '80',
            'receipt.auto_print' => $this->checkbox('receipt_auto_print'),
            'receipt.show_vat' => $this->checkbox('receipt_show_vat'),
            'receipt.header' => mb_substr(trim(str_replace("\r\n", "\n", (string) input('receipt_header', ''))), 0, 300),
            'receipt.footer' => mb_substr(trim(str_replace("\r\n", "\n", (string) input('receipt_footer', ''))), 0, 300),
            'price_watch.enabled' => $this->checkbox('pw_enabled'),
            'price_watch.interval_hours' => (string) max(6, min(168, (int) input('pw_interval', 24))),
            'price_watch.alert_percent' => (string) max(0, min(90, parse_decimal(input('pw_alert', '5')))),
            'price_watch.search_sites' => mb_substr(trim(str_replace("\r\n", "\n", (string) input('pw_sites', ''))), 0, 3000),
        ]);
        // Görsel arama anahtarı: boş bırakılırsa kayıtlı olan korunur
        $braveKey = preg_replace('/\s+/', '', (string) input('brave_key', ''));
        if (!empty($_POST['brave_key_remove'])) {
            Settings::set('images.brave_key', '');
        } elseif ($braveKey !== '') {
            Settings::set('images.brave_key', mb_substr($braveKey, 0, 200));
        }
        $msg = 'Ayarlar kaydedildi.';
        if ($oldRounding !== $rounding) {
            $n = \App\Services\Pricing::recalculateAll();
            $msg .= " Yeni yuvarlamaya göre $n ürünün fiyatı güncellendi.";
        }
        Logger::log('settings.pricing', 'Fiyat ve ürün ayarları güncellendi');
        flash('success', $msg);
        redirect('/ayarlar/fiyat');
    }

    // ---- Sistem (kayıt ve yedek) ----

    public function system(): void
    {
        $this->view('settings/system', ['title' => 'Kayıt ve Yedek Ayarları', 'tab' => 'sistem']);
    }

    public function saveSystem(): void
    {
        $time = (string) input('backup_time', '03:00');
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) {
            $this->failWith(['backup_time' => 'Saat SS:DD biçiminde olmalı.']);
        }
        Settings::setMany([
            'log.retention_days' => (string) max(7, min(3650, (int) input('log_retention_days', 180))),
            'backup.enabled' => $this->checkbox('backup_enabled'),
            'backup.time' => $time,
            'backup.retention_days' => (string) max(1, min(365, (int) input('backup_retention_days', 30))),
            'backup.send_telegram' => $this->checkbox('backup_send_telegram'),
            'backup.send_mail' => $this->checkbox('backup_send_mail'),
        ]);
        Logger::log('settings.system', 'Kayıt ve yedek ayarları güncellendi');
        flash('success', 'Ayarlar kaydedildi.');
        redirect('/ayarlar/sistem');
    }
}
