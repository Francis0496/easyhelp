<?php
declare(strict_types=1);
namespace EasyHelp\Core;

final class Url
{
    public static function to(string $path = '/'): string
    {
        return rtrim((string) Config::get('app.base_path'), '/') . '/' . ltrim($path, '/');
    }
}

