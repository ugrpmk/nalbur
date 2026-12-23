<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Logger;

final class ProfileController extends Controller
{
    public function edit(): void
    {
        $devices = DB::all(
            'SELECT user_agent, created_at, expires_at FROM user_tokens WHERE user_id = ? AND expires_at > NOW() ORDER BY created_at DESC',
            [Auth::id()]
        );
        $this->view('profile/edit', ['title' => 'Profilim', 'devices' => $devices]);
    }

    public function update(): void
    {
        $id = (int) Auth::id();
        $row = DB::one('SELECT * FROM users WHERE id = ?', [$id]);
        $name = input('name', '');
        $email = input('email', '');
        $phone = input('phone', '');
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirm'] ?? '');

        $errors = [];
        if ($name === '') {
            $errors['name'] = 'Adınızı yazın.';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'E-posta adresi geçersiz.';
        }
        $data = ['name' => $name, 'email' => $email ?: null, 'phone' => $phone ?: null];

        if ($new !== '') {
            if (!password_verify($current, $row['password_hash'])) {
                $errors['current_password'] = 'Mevcut şifre hatalı.';
            } elseif (mb_strlen($new) < 8) {
                $errors['password'] = 'Yeni şifre en az 8 karakter olmalı.';
            } elseif ($new !== $confirm) {
                $errors['password_confirm'] = 'Şifreler eşleşmiyor.';
            } else {
                $data['password_hash'] = password_hash($new, PASSWORD_DEFAULT);
            }
        }
        if ($errors) {
            $this->failWith($errors);
        }

        DB::update('users', $data, 'id = :id', ['id' => $id]);
        if (isset($data['password_hash'])) {
            Auth::forgetAllDevices($id);
            Logger::log('user.password', 'Şifre değiştirildi', 'user', $id);
        }
        Logger::log('user.profile', 'Profil bilgileri güncellendi', 'user', $id);
        flash('success', 'Profiliniz güncellendi.');
        redirect('/profil');
    }

    public function logoutDevices(): void
    {
        Auth::forgetAllDevices((int) Auth::id());
        Logger::log('user.devices', 'Tüm cihazlardaki "beni hatırla" oturumları kapatıldı', 'user', Auth::id());
        flash('success', 'Diğer cihazlardaki kalıcı oturumlar kapatıldı.');
        redirect('/profil');
    }
}
