<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Logger;
use App\Core\Migrator;
use App\Core\Settings;

final class InstallController extends Controller
{
    private function guard(): void
    {
        if (DB::tableExists('users') && (int) DB::value('SELECT COUNT(*) FROM users') > 0) {
            redirect('/');
        }
    }

    public function form(): void
    {
        $this->guard();
        $this->view('install/index', ['title' => 'Kurulum'], 'auth');
    }

    public function install(): void
    {
        $this->guard();

        $company = input('company_name', '');
        $name = input('name', '');
        $username = mb_strtolower((string) input('username', ''));
        $email = input('email', '');
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirm'] ?? '');

        $errors = [];
        if ($company === '') {
            $errors['company_name'] = 'Firma adını yazın.';
        }
        if ($name === '') {
            $errors['name'] = 'Adınızı yazın.';
        }
        if (!preg_match('/^[a-z0-9._-]{3,60}$/', $username)) {
            $errors['username'] = 'Kullanıcı adı en az 3 karakter olmalı; harf, rakam, nokta, tire kullanılabilir.';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'E-posta adresi geçersiz.';
        }
        if (mb_strlen($password) < 8) {
            $errors['password'] = 'Şifre en az 8 karakter olmalı.';
        } elseif ($password !== $confirm) {
            $errors['password_confirm'] = 'Şifreler eşleşmiyor.';
        }
        if ($errors) {
            $this->failWith($errors);
        }

        Migrator::run();

        $id = DB::insert('users', [
            'name' => $name,
            'username' => $username,
            'email' => $email ?: null,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => 'admin',
            'permissions' => json_encode([]),
        ]);
        Settings::setMany([
            'company.name' => $company,
            'cron.key' => random_token(24),
        ]);
        Auth::loginUser($id);
        Logger::log('system.install', 'Kurulum tamamlandı');
        flash('success', 'Kurulum tamamlandı. Önce Ayarlar bölümünden firma bilgilerinizi girin.');
        redirect('/');
    }
}
