<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;

final class AuthController extends Controller
{
    public function loginForm(): void
    {
        if (Auth::check()) {
            redirect('/');
        }
        $this->view('auth/login', ['title' => 'Giriş'], 'auth');
    }

    public function login(): void
    {
        $username = mb_strtolower((string) input('username', ''));
        $password = (string) ($_POST['password'] ?? '');
        $result = Auth::attempt($username, $password, !empty($_POST['remember']));

        if ($result !== true) {
            $_SESSION['_old'] = ['username' => $username];
            flash('danger', $result);
            redirect('/giris');
        }

        $intended = $_SESSION['_intended'] ?? '/';
        unset($_SESSION['_intended']);
        // Yalnız site içi adrese dönülür (//alanadi ve /\alanadi gibi dış adresler engellenir)
        $safe = str_starts_with($intended, '/') && !preg_match('#^/[/\\\\]#', $intended) && !preg_match('/[\x00-\x1f]/', $intended);
        redirect($safe ? $intended : '/');
    }

    public function logout(): void
    {
        Auth::logout();
        redirect('/giris');
    }
}
