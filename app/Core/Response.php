<?php
declare(strict_types=1);
namespace EasyHelp\Core;
final class Response
{
    public static function html(string $content, int $status = 200): void
    {
        http_response_code($status);
        if (!headers_sent()) header('Content-Type: text/html; charset=UTF-8');
        echo $content;
    }
    public static function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        if (!headers_sent()) { header('Content-Type: application/json; charset=UTF-8'); header('Cache-Control: no-store'); }
        echo json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    }
    public static function redirect(string $location, int $status = 302): void
    {
        http_response_code($status);
        if (!headers_sent()) header('Location: ' . $location);
    }
}