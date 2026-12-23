<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;

abstract class Controller
{
    protected function view(string $view, array $data = [], string $layout = 'app'): void
    {
        View::render($view, $data, $layout);
    }

    /** Hata varsa eski girdileri saklayıp geri döner */
    protected function failWith(array $errors): never
    {
        if (is_ajax()) {
            json_response(['error' => reset($errors), 'errors' => $errors], 422);
        }
        $_SESSION['_errors'] = $errors;
        $_SESSION['_old'] = $_POST;
        unset($_SESSION['_old']['_token'], $_SESSION['_old']['password'], $_SESSION['_old']['password_confirm']);
        flash('danger', reset($errors));
        back();
    }

    protected function checkbox(string $key): string
    {
        return !empty($_POST[$key]) ? '1' : '0';
    }
}
