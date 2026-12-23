<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Core\Mailer;
use App\Core\Settings;
use App\Core\Telegram;
use App\Core\WebPush;

/**
 * Bildirimler: uygulama içi bildirim merkezi, tarayıcı/telefon (Web Push), e-posta ve Telegram.
 */
final class Notifier
{
    public const TYPES = [
        'cheque' => ['Çek / senet', 'receipt'],
        'credit' => ['Veresiye', 'journal-text'],
        'supplier' => ['Toptancı', 'truck'],
        'order' => ['Eksik / sipariş', 'cart-x'],
        'price' => ['İnternet fiyatı', 'graph-down-arrow'],
        'system' => ['Sistem', 'exclamation-triangle'],
        'test' => ['Deneme', 'bell'],
    ];

    public static function enabled(string $channel): bool
    {
        return in_array($channel, explode(',', (string) Settings::get('notify.channels')), true);
    }

    /**
     * Bildirim merkezine yazar ve yetkili kullanıcıların cihazlarına push gönderir.
     * Aynı $refKey ile ikinci kez çağrılırsa bir şey yapmaz.
     * @return int|null bildirim id
     */
    public static function notify(string $type, string $title, string $body, ?string $url = null, ?string $perm = null, ?string $refKey = null): ?int
    {
        if ($refKey !== null && DB::value('SELECT 1 FROM notifications WHERE ref_key = ?', [$refKey])) {
            return null;
        }
        $id = DB::insert('notifications', [
            'type' => $type, 'title' => mb_substr($title, 0, 200), 'body' => $body, 'url' => $url, 'perm' => $perm, 'ref_key' => $refKey,
        ]);
        if (self::enabled('push')) {
            $r = self::pushToUsers(self::userIdsWith($perm), ['title' => $title, 'body' => $body, 'url' => $url ?: '/bildirimler', 'tag' => $type]);
            if ($r['sent'] > 0) {
                DB::update('notifications', ['channels' => 'push'], 'id = :id', ['id' => $id]);
            }
        }
        return $id;
    }

    /**
     * E-posta ve Telegram'a (ayarlarda açıksa) gönderir.
     * @param array<int, array{0: string, 1: string[]}> $sections [başlık, satırlar]
     * @return array<string, string> kanal => sonuç
     */
    public static function external(string $title, array $sections, ?string $url = null): array
    {
        $out = [];
        $link = $url ? rtrim((string) env('APP_URL', ''), '/') . $url : null;
        if (self::enabled('mail') && Mailer::isConfigured()) {
            $html = '';
            foreach ($sections as [$head, $lines]) {
                $html .= '<p style="margin:16px 0 6px"><strong>' . e($head) . '</strong></p><ul style="margin:0;padding-left:18px">';
                foreach ($lines as $l) {
                    $html .= '<li>' . e($l) . '</li>';
                }
                $html .= '</ul>';
            }
            if ($link) {
                $html .= '<p style="margin-top:18px"><a href="' . e($link) . '">Uygulamada aç</a></p>';
            }
            try {
                Mailer::notify($title, $html);
                $out['mail'] = 'gönderildi';
            } catch (\Throwable $e) {
                $out['mail'] = 'hata: ' . $e->getMessage();
            }
        }
        if (self::enabled('telegram') && Telegram::isConfigured()) {
            $h = fn (string $s) => htmlspecialchars($s, ENT_NOQUOTES, 'UTF-8');
            $text = '<b>' . $h($title) . '</b>';
            foreach ($sections as [$head, $lines]) {
                $text .= "\n\n<b>" . $h($head) . '</b>';
                foreach ($lines as $l) {
                    $text .= "\n• " . $h($l);
                }
            }
            if ($link) {
                $text .= "\n\n" . $h($link);
            }
            try {
                Telegram::send(mb_substr($text, 0, 4000));
                $out['telegram'] = 'gönderildi';
            } catch (\Throwable $e) {
                $out['telegram'] = 'hata: ' . $e->getMessage();
            }
        }
        return $out;
    }

    /** Yetkiye sahip etkin kullanıcılar (perm null ise hepsi) */
    public static function userIdsWith(?string $perm): array
    {
        $ids = [];
        foreach (DB::all('SELECT id, role, permissions FROM users WHERE is_active = 1') as $u) {
            $perms = json_decode((string) $u['permissions'], true) ?: [];
            if ($perm === null || $u['role'] === 'admin' || in_array($perm, $perms, true)) {
                $ids[] = (int) $u['id'];
            }
        }
        return $ids;
    }

    /** @return array{sent: int, failed: int, errors: string[]} */
    public static function pushToUsers(array $userIds, array $payload): array
    {
        $res = ['sent' => 0, 'failed' => 0, 'errors' => []];
        if (!$userIds || !WebPush::isSupported()) {
            return $res;
        }
        $in = implode(',', array_map('intval', $userIds));
        foreach (DB::all("SELECT * FROM push_subscriptions WHERE user_id IN ($in)") as $s) {
            try {
                $code = WebPush::send($s, $payload);
            } catch (\Throwable $e) {
                $code = 0;
                $res['errors'][] = $e->getMessage();
            }
            if ($code >= 200 && $code < 300) {
                $res['sent']++;
                DB::update('push_subscriptions', ['last_used_at' => date('Y-m-d H:i:s'), 'fail_count' => 0], 'id = :id', ['id' => $s['id']]);
            } elseif (in_array($code, [404, 410], true)) {
                // Tarayıcı aboneliği kaldırmış
                DB::query('DELETE FROM push_subscriptions WHERE id = ?', [$s['id']]);
                $res['failed']++;
            } else {
                $res['failed']++;
                if ($code) {
                    $res['errors'][] = 'HTTP ' . $code;
                }
                DB::query('UPDATE push_subscriptions SET fail_count = fail_count + 1 WHERE id = ?', [$s['id']]);
                DB::query('DELETE FROM push_subscriptions WHERE id = ? AND fail_count >= 10', [$s['id']]);
            }
        }
        return $res;
    }

    /** Kullanıcının göreceği bildirimler */
    public static function forUser(array $user, int $limit = 100): array
    {
        $rows = DB::all('SELECT * FROM notifications ORDER BY id DESC LIMIT ' . ($limit * 3));
        $out = [];
        foreach ($rows as $r) {
            if (self::visible($user, $r['perm'])) {
                $out[] = $r;
                if (count($out) >= $limit) {
                    break;
                }
            }
        }
        return $out;
    }

    public static function unreadCount(array $user): int
    {
        $seen = DB::value('SELECT notifications_seen_at FROM users WHERE id = ?', [$user['id']]);
        $rows = DB::all('SELECT perm FROM notifications WHERE created_at > ? ORDER BY id DESC LIMIT 100', [$seen ?: '2000-01-01']);
        return count(array_filter($rows, fn ($r) => self::visible($user, $r['perm'])));
    }

    private static function visible(array $user, ?string $perm): bool
    {
        return $perm === null || $user['role'] === 'admin' || in_array($perm, $user['permissions'], true);
    }

    // ---- Günlük özet ----

    /**
     * Zamanlanmış görev: vadesi yaklaşan çek/senetler, geciken veresiyeler, toptancı ödemeleri.
     * Her bölüm bildirim merkezine ve push'a ayrı gider; e-posta/Telegram'a tek özet.
     */
    public static function daily(bool $force = false): string
    {
        $today = date('Y-m-d');
        $todayTs = strtotime($today);
        $days = array_map('intval', array_filter(explode(',', (string) Settings::get('notify.cheque_days')), 'strlen'));
        $days[] = 0;
        $sections = [];
        $sent = [];

        // Çek / senet
        $cheques = DB::tableExists('cheques') ? Cheques::upcoming(max($days), null) : [];
        $lines = [];
        $lateIn = $lateOut = 0.0;
        foreach ($cheques as $c) {
            $d = (int) floor((strtotime($c['due_date']) - $todayTs) / 86400);
            $dir = $c['direction'] === 'received' ? 'Tahsil' : 'Ödeme';
            if ($d < 0) {
                if ($c['direction'] === 'received') {
                    $lateIn += (float) $c['amount'];
                } else {
                    $lateOut += (float) $c['amount'];
                }
                continue;
            }
            if (in_array($d, $days, true)) {
                $lines[] = sprintf('%s %s: %s — %s (%s)', $d === 0 ? 'BUGÜN' : $d . ' gün sonra', mb_strtolower($dir), Cheques::party($c), money($c['amount']), Cheques::label($c));
            }
        }
        if ($lateIn > 0) {
            $lines[] = 'Vadesi geçmiş, tahsil edilmemiş: ' . money($lateIn);
        }
        if ($lateOut > 0) {
            $lines[] = 'Vadesi geçmiş, ödenmemiş görünen verilen çek/senet: ' . money($lateOut);
        }
        if ($lines) {
            $sections[] = ['Çek ve senetler', $lines];
            $n = self::notify('cheque', 'Çek/senet vadeleri', implode("\n", $lines), '/cekler', 'cheques.view', 'daily:cheque:' . $today . ($force ? ':' . time() : ''));
            $sent[] = 'çek ' . ($n ? count($lines) : 'zaten bildirildi');
        }

        // Geciken veresiyeler: ilk gecikme gününde ve sonra her N günde bir
        $repeat = max(1, (int) Settings::get('notify.credit_reminder_repeat_days'));
        $lines = [];
        $totalLate = 0.0;
        $lateCount = 0;
        foreach (Ledger::agingAll() as $cid => $a) {
            if ($a['overdue'] <= 0.004) {
                continue;
            }
            $totalLate += $a['overdue'];
            $lateCount++;
            if ($force || ($a['oldest_days'] - 1) % $repeat === 0) {
                $lines[] = sprintf('%s — %s gecikmiş, %d gün (toplam borç %s)', $a['customer']['name'], money($a['overdue']), $a['oldest_days'], money($a['balance']));
            }
        }
        if ($lines) {
            array_unshift($lines, sprintf('Toplam vadesi geçen: %s · %d müşteri', money($totalLate), $lateCount));
            $sections[] = ['Geciken veresiyeler', $lines];
            $n = self::notify('credit', 'Geciken veresiyeler', implode("\n", $lines), '/raporlar/veresiye', 'credit.collect', 'daily:credit:' . $today . ($force ? ':' . time() : ''));
            $sent[] = 'veresiye ' . ($n ? $lateCount : 'zaten bildirildi');
        }

        // Toptancı alışlarının vadesi
        $lines = [];
        $late = 0.0;
        foreach (SupplierLedger::upcoming(max($days)) as $u) {
            if ($u['kind'] !== 'purchase') {
                continue;
            }
            if ($u['days'] < 0) {
                $late += $u['amount'];
            } elseif (in_array($u['days'], $days, true)) {
                $lines[] = sprintf('%s: %s — %s', $u['days'] === 0 ? 'BUGÜN' : $u['days'] . ' gün sonra', $u['supplier'], money($u['amount']));
            }
        }
        if ($late > 0) {
            $lines[] = 'Vadesi geçmiş toptancı borcu: ' . money($late);
        }
        if ($lines) {
            $sections[] = ['Toptancı ödemeleri', $lines];
            $n = self::notify('supplier', 'Toptancı ödemeleri', implode("\n", $lines), '/toptancilar', 'suppliers.view', 'daily:supplier:' . $today . ($force ? ':' . time() : ''));
            $sent[] = 'toptancı ' . ($n ? count($lines) : 'zaten bildirildi');
        }

        // Stok: biten ve en az seviyenin altına inen ürünler
        if (Stock::enabled()) {
            $rows = DB::all("SELECT p.name, p.stock_qty, p.min_stock, u.short_name FROM products p LEFT JOIN units u ON u.id = p.unit_id
                WHERE p.is_active = 1 AND p.track_stock = 1 AND (p.stock_qty <= 0 OR (p.min_stock IS NOT NULL AND p.stock_qty <= p.min_stock))
                ORDER BY p.stock_qty <= 0 DESC, p.name LIMIT 16");
            $lines = array_map(fn ($r) => sprintf('%s: %s %s%s', $r['name'], qty_format($r['stock_qty']), (string) $r['short_name'],
                (float) $r['stock_qty'] <= 0 ? ' (bitti)' : ' (en az ' . qty_format($r['min_stock']) . ')'), array_slice($rows, 0, 15));
            if (count($rows) > 15) {
                $lines[] = 've diğerleri…';
            }
            if ($lines) {
                $sections[] = ['Azalan stok', $lines];
                $n = self::notify('order', 'Azalan stok', implode("\n", $lines), '/stok?durum=azalan', 'stock.view', 'daily:stock:' . $today . ($force ? ':' . time() : ''));
                $sent[] = 'stok ' . ($n ? count($rows) : 'zaten bildirildi');
            }
        }

        if (!$sections) {
            return 'Bildirilecek bir şey yok';
        }
        $ext = [];
        if ($force || Settings::get('notify.daily_last') !== $today) {
            $ext = self::external('Günlük özet · ' . date_tr($today), $sections, '/');
            Settings::set('notify.daily_last', $today);
        }
        $extText = $ext ? ' · ' . implode(', ', array_map(fn ($k, $v) => "$k $v", array_keys($ext), $ext)) : '';
        return implode(', ', $sent) . $extText;
    }

    /** Zamanlanmış görev hatası: yöneticilere bildir (günde bir kez) */
    public static function cronFailed(string $task, string $label, string $message): void
    {
        try {
            $id = self::notify('system', 'Görev hatası: ' . $label, $message, '/sistem', 'settings.manage', 'cron:' . $task . ':' . date('Y-m-d'));
            if ($id) {
                self::external('Zamanlanmış görev hatası', [[$label, [$message]]], '/sistem');
            }
        } catch (\Throwable $e) {
            error_log('Bildirim gönderilemedi: ' . $e->getMessage());
        }
    }

    /** Eski bildirimleri siler (90 gün) */
    public static function cleanup(): int
    {
        return DB::query('DELETE FROM notifications WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY)')->rowCount();
    }
}
