<?php

declare(strict_types=1);

namespace EasyHelp\Core;

use RuntimeException;

final class View
{
    /**
     * @param array<string, mixed> $data
     */
    public static function render(string $view, array $data = [], ?string $layout = null): string
    {
        $viewsPath = rtrim((string) Config::get('paths.views'), '/\\');
        $viewFile = $viewsPath . '/' . $view . '.php';

        if (!is_file($viewFile)) {
            throw new RuntimeException(sprintf('View "%s" was not found.', $view));
        }

        $content = self::capture($viewFile, $data);

        if ($layout === null) {
            return $content;
        }

        $layoutFile = $viewsPath . '/' . $layout . '.php';

        if (!is_file($layoutFile)) {
            throw new RuntimeException(sprintf('Layout "%s" was not found.', $layout));
        }

        return self::capture($layoutFile, [...$data, 'content' => $content]);
    }

    public static function escape(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function capture(string $file, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();

        try {
            require $file;
            return (string) ob_get_clean();
        } catch (\Throwable $exception) {
            ob_end_clean();
            throw $exception;
        }
    }
}

