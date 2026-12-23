<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;

final class LogController extends Controller
{
    private const PER_PAGE = 50;

    public function index(): void
    {
        $where = ['1=1'];
        $params = [];

        $userId = (int) input('kullanici', 0);
        if ($userId) {
            $where[] = 'l.user_id = ?';
            $params[] = $userId;
        }
        $q = (string) input('q', '');
        if ($q !== '') {
            $where[] = '(l.description LIKE ? OR l.action LIKE ?)';
            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';
        }
        $from = (string) input('baslangic', '');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $where[] = 'l.created_at >= ?';
            $params[] = $from . ' 00:00:00';
        }
        $to = (string) input('bitis', '');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $where[] = 'l.created_at <= ?';
            $params[] = $to . ' 23:59:59';
        }

        $whereSql = implode(' AND ', $where);
        $total = (int) DB::value("SELECT COUNT(*) FROM activity_logs l WHERE $whereSql", $params);
        $page = max(1, (int) input('sayfa', 1));
        $offset = ($page - 1) * self::PER_PAGE;

        $logs = DB::all(
            "SELECT l.*, u.name AS user_name FROM activity_logs l
             LEFT JOIN users u ON u.id = l.user_id
             WHERE $whereSql ORDER BY l.id DESC LIMIT " . self::PER_PAGE . " OFFSET $offset",
            $params
        );

        $this->view('logs/index', [
            'title' => 'İşlem Kayıtları',
            'logs' => $logs,
            'users' => DB::all('SELECT id, name FROM users ORDER BY name'),
            'total' => $total,
            'page' => $page,
            'pages' => (int) ceil($total / self::PER_PAGE),
        ]);
    }
}
