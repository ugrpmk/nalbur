<?php

declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function render(string $view, array $data = [], ?string $layout = 'app'): void
    {
        $content = self::partial($view, $data);
        if ($layout === null) {
            echo $content;
        } else {
            echo self::partial('layout/' . $layout, array_merge($data, ['content' => $content]));
        }
        unset($_SESSION['_old'], $_SESSION['_errors']);
    }

    public static function partial(string $view, array $data = []): string
    {
        $file = APP_PATH . '/views/' . $view . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("Görünüm bulunamadı: $view");
        }
        extract($data, EXTR_SKIP);
        ob_start();
        include $file;
        return (string) ob_get_clean();
    }
}
