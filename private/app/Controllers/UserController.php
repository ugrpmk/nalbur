<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Logger;

final class UserController extends Controller
{
    public function index(): void
    {
        $users = DB::all('SELECT * FROM users ORDER BY is_active DESC, role, name');
        $this->view('users/index', ['title' => 'Kullanıcılar', 'users' => $users]);
    }

    public function create(): void
    {
        $this->view('users/form', [
            'title' => 'Yeni Kullanıcı',
            'u' => ['id' => 0, 'name' => '', 'username' => '', 'email' => '', 'phone' => '', 'role' => 'staff', 'is_active' => 1],
            'perms' => Auth::defaultStaffPermissions(),
        ]);
    }

    public function edit(string $id): void
    {
        $u = DB::one('SELECT * FROM users WHERE id = ?', [(int) $id]) ?? abort(404, 'Kullanıcı bulunamadı');
        $this->view('users/form', [
            'title' => $u['name'],
            'u' => $u,
            'perms' => json_decode((string) $u['permissions'], true) ?: [],
        ]);
    }

    public function store(): void
    {
        $data = $this->validated(0);
        $id = DB::insert('users', $data);
        Logger::log('user.create', 'Kullanıcı eklendi: ' . $data['name'] . ' (' . $data['username'] . ')', 'user', $id);
        flash('success', 'Kullanıcı eklendi.');
        redirect('/kullanicilar');
    }

    public function update(string $id): void
    {
        $id = (int) $id;
        $old = DB::one('SELECT * FROM users WHERE id = ?', [$id]) ?? abort(404);
        $data = $this->validated($id);

        if ($id === Auth::id() && ($data['role'] !== 'admin' || !$data['is_active'])) {
            $this->failWith(['role' => 'Kendi yönetici yetkinizi kaldıramaz veya hesabınızı pasif yapamazsınız.']);
        }
        if ($old['role'] === 'admin' && $data['role'] !== 'admin') {
            $admins = (int) DB::value("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1 AND id <> ?", [$id]);
            if ($admins === 0) {
                $this->failWith(['role' => 'Sistemde en az bir aktif yönetici kalmalı.']);
            }
        }

        DB::update('users', $data, 'id = :id', ['id' => $id]);
        if (isset($data['password_hash']) || !$data['is_active']) {
            Auth::forgetAllDevices($id);
        }

        $changes = [];
        foreach (['name', 'username', 'role', 'is_active', 'permissions'] as $k) {
            if ((string) $old[$k] !== (string) $data[$k]) {
                $changes[$k] = ['önce' => $old[$k], 'sonra' => $data[$k]];
            }
        }
        if (isset($data['password_hash'])) {
            $changes['şifre'] = 'değiştirildi';
        }
        Logger::log('user.update', 'Kullanıcı güncellendi: ' . $data['name'], 'user', $id, $changes ?: null);
        flash('success', 'Kullanıcı güncellendi.');
        redirect('/kullanicilar');
    }

    private function validated(int $id): array
    {
        $name = (string) input('name', '');
        $username = mb_strtolower((string) input('username', ''));
        $email = (string) input('email', '');
        $role = input('role') === 'admin' ? 'admin' : 'staff';
        $password = (string) ($_POST['password'] ?? '');

        $errors = [];
        if ($name === '') {
            $errors['name'] = 'Ad soyad zorunlu.';
        }
        if (!preg_match('/^[a-z0-9._-]{3,60}$/', $username)) {
            $errors['username'] = 'Kullanıcı adı en az 3 karakter; harf, rakam, nokta ve tire kullanılabilir.';
        } elseif (DB::value('SELECT id FROM users WHERE username = ? AND id <> ?', [$username, $id])) {
            $errors['username'] = 'Bu kullanıcı adı kullanılıyor.';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'E-posta adresi geçersiz.';
        }
        if ($id === 0 && mb_strlen($password) < 8) {
            $errors['password'] = 'Şifre en az 8 karakter olmalı.';
        } elseif ($password !== '' && mb_strlen($password) < 8) {
            $errors['password'] = 'Şifre en az 8 karakter olmalı.';
        }
        if ($errors) {
            $this->failWith($errors);
        }

        $valid = [];
        foreach (Auth::allPermissions() as $group) {
            $valid = array_merge($valid, array_keys($group));
        }
        $perms = array_values(array_intersect((array) ($_POST['permissions'] ?? []), $valid));

        $data = [
            'name' => $name,
            'username' => $username,
            'email' => $email ?: null,
            'phone' => input('phone') ?: null,
            'role' => $role,
            'permissions' => json_encode($role === 'admin' ? [] : $perms),
            'is_active' => !empty($_POST['is_active']) ? 1 : 0,
        ];
        if ($password !== '') {
            $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }
        return $data;
    }
}
