<?php
declare(strict_types=1);
namespace App\Core;

final class View
{
    public static function render(string $template, array $data = [], ?string $layout = 'layouts/app'): string
    {
        $content = self::partial($template, $data);
        if ($layout === null) return $content;
        return self::partial($layout, [...$data, 'content' => $content]);
    }

    public static function partial(string $template, array $data = []): string
    {
        $file = BASE_PATH . '/views/' . $template . '.php';
        if (!is_file($file)) throw new \RuntimeException("Pogled ne obstaja: $template");
        extract($data, EXTR_SKIP);
        $level = ob_get_level();
        ob_start();
        try {
            require $file;
        } catch (\Throwable $e) {
            while (ob_get_level() > $level) ob_end_clean(); // ne izpiši napol izrisane strani
            throw $e;
        }
        return (string)ob_get_clean();
    }
}
