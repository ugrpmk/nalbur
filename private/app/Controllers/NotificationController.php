<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Logger;
use App\Core\WebPush;
use App\Services\Notifier;

/**
 * Bildirim merkezi ve bu cihazda tarayıcı bildirimlerinin açılıp kapatılması.
 */
final class NotificationController extends Controller
{
    public function index(): void
    {
        $user = Auth::user();
        $seen = DB::value('SELECT notifications_seen_at FROM users WHERE id = ?', [$user['id']]);
        DB::update('users', ['notifications_seen_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => $user['id']]);
        $this->view('notifications/index', [
            'title' => 'Bildirimler',
            'items' => Notifier::forUser($user, 100),
            'seen' => $seen,
            'devices' => DB::all('SELECT id, device, created_at, last_used_at FROM push_subscriptions WHERE user_id = ? ORDER BY created_at DESC', [$user['id']]),
            'pushChannel' => Notifier::enabled('push'),
            'supported' => WebPush::isSupported(),
        ]);
    }

    /** Tarayıcının abone olması için VAPID açık anahtarı */
    public function key(): void
    {
        if (!WebPush::isSupported()) {
            json_response(['error' => 'Sunucu tarayıcı bildirimlerini desteklemiyor (OpenSSL).'], 500);
        }
        json_response(['key' => WebPush::publicKey()]);
    }

    public function subscribe(): void
    {
        $data = json_decode((string) file_get_contents('php://input'), true) ?: [];
        $endpoint = (string) ($data['endpoint'] ?? '');
        $p256 = (string) ($data['keys']['p256dh'] ?? '');
        $auth = (string) ($data['keys']['auth'] ?? '');
        if (!preg_match('#^https://#', $endpoint) || strlen($endpoint) > 1000 || $p256 === '' || $auth === ''
            || strlen(WebPush::b64uDecode($p256)) !== 65 || strlen(WebPush::b64uDecode($auth)) !== 16) {
            json_response(['error' => 'Geçersiz abonelik.'], 422);
        }
        $hash = hash('sha256', $endpoint);
        $device = mb_substr(device_name((string) ($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 100);
        DB::query(
            'INSERT INTO push_subscriptions (user_id, endpoint, endpoint_hash, p256dh, auth, device) VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE user_id = VALUES(user_id), p256dh = VALUES(p256dh), auth = VALUES(auth), device = VALUES(device), fail_count = 0',
            [Auth::id(), $endpoint, $hash, $p256, $auth, $device]
        );
        Logger::log('push.subscribe', 'Bildirimler açıldı: ' . $device);
        json_response(['ok' => true]);
    }

    public function unsubscribe(): void
    {
        $data = json_decode((string) file_get_contents('php://input'), true) ?: [];
        $endpoint = (string) ($data['endpoint'] ?? '');
        DB::query('DELETE FROM push_subscriptions WHERE endpoint_hash = ? AND user_id = ?', [hash('sha256', $endpoint), Auth::id()]);
        json_response(['ok' => true]);
    }

    public function removeDevice(string $id): void
    {
        DB::query('DELETE FROM push_subscriptions WHERE id = ? AND user_id = ?', [(int) $id, Auth::id()]);
        flash('success', 'Cihaz kaldırıldı.');
        redirect('/bildirimler');
    }

    /** Kullanıcının kendi cihazlarına deneme bildirimi */
    public function test(): void
    {
        $r = Notifier::pushToUsers([(int) Auth::id()], [
            'title' => 'Deneme bildirimi', 'body' => 'Bildirimler bu cihazda çalışıyor.', 'url' => '/bildirimler', 'tag' => 'test',
        ]);
        if (is_ajax()) {
            json_response($r);
        }
        if ($r['sent'] > 0) {
            flash('success', $r['sent'] . ' cihaza deneme bildirimi gönderildi.');
        } else {
            flash('danger', 'Gönderilemedi.' . ($r['errors'] ? ' ' . implode(', ', array_unique($r['errors'])) : ' Bu hesapta bildirimi açık cihaz yok.'));
        }
        redirect('/bildirimler');
    }
}
