<?php

declare(strict_types=1);

namespace EasyHelp\Core;

final class Request
{
    public function __construct(
        private readonly string $method,
        private readonly string $path
    ) {
    }

    public static function capture(): self
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = rawurldecode((string) parse_url($uri, PHP_URL_PATH));
        $basePath = rtrim((string) Config::get('app.base_path', ''), '/');

        if ($basePath !== '' && ($path === $basePath || str_starts_with($path, $basePath . '/'))) {
            $path = substr($path, strlen($basePath));
        }

        if (str_starts_with($path, '/public/')) {
            $path = substr($path, 7);
        } elseif ($path === '/public') {
            $path = '/';
        }

        return new self($method, self::normalizePath($path));
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }

    public function ipAddress(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    }

    public function userAgent(): string
    {
        return substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown'), 0, 500);
    }
    public function header(string $name): string
    {
        $key = strtolower($name) === 'content-type' ? 'CONTENT_TYPE' : 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        if (strtolower($name) === 'authorization') return trim((string) ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? ''));
        return trim((string) ($_SERVER[$key] ?? ''));
    }

    public function rawBody(): string
    {
        return (string) file_get_contents('php://input');
    }

    public function json(): ?array
    {
        $body = $this->rawBody();
        if ($body === '') return [];
        try {
            $value = json_decode($body, true, 32, JSON_THROW_ON_ERROR);
            return is_array($value) ? $value : null;
        } catch (\JsonException) {
            return null;
        }
    }
    private static function normalizePath(string $path): string
    {
        $normalized = '/' . trim($path, '/');

        return $normalized === '/' ? '/' : rtrim($normalized, '/');
    }
}

