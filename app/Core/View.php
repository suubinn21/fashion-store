<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

class View
{
    public static function render(string $template, array $data = [], ?string $layout = 'layouts/customer'): string
    {
        $viewFile = __DIR__ . '/../Views/' . ltrim($template, '/') . '.php';
        if (!is_file($viewFile)) {
            throw new RuntimeException("View template not found: {$template}");
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $viewFile;
        $content = (string) ob_get_clean();

        if ($layout === null) {
            return $content;
        }

        $layoutFile = __DIR__ . '/../Views/' . ltrim($layout, '/') . '.php';
        if (!is_file($layoutFile)) {
            throw new RuntimeException("Layout template not found: {$layout}");
        }

        ob_start();
        require $layoutFile;
        return (string) ob_get_clean();
    }

    public static function partial(string $partial, array $data = []): string
    {
        return self::render($partial, $data, null);
    }
}
