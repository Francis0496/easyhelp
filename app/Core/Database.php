<?php

declare(strict_types=1);

namespace EasyHelp\Core;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $driver = (string) Config::get('database.driver', 'mysql');

        if ($driver !== 'mysql') {
            throw new RuntimeException('Only the MySQL PDO driver is supported.');
        }

        $host = (string) Config::get('database.host');
        $port = (int) Config::get('database.port', 3306);
        $database = (string) Config::get('database.name');
        $charset = (string) Config::get('database.charset', 'utf8mb4');
        $username = (string) Config::get('database.username');
        $password = (string) Config::get('database.password');
        $timeout = (int) Config::get('database.connect_timeout', 3);

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $host,
            $port,
            $database,
            $charset
        );

        self::$connection = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
            PDO::ATTR_TIMEOUT => $timeout,
        ]);

        return self::$connection;
    }

    /**
     * @return array{connected: bool, message: string, server_version: ?string}
     */
    public static function health(): array
    {
        try {
            $connection = self::connection();
            $connection->query('SELECT 1');

            return [
                'connected' => true,
                'message' => 'Database connection is available.',
                'server_version' => (string) $connection->getAttribute(PDO::ATTR_SERVER_VERSION),
            ];
        } catch (PDOException $exception) {
            error_log('Database health check failed: ' . $exception->getMessage());

            return [
                'connected' => false,
                'message' => 'Database is not ready. Start MariaDB and install the Phase 2 schema.',
                'server_version' => null,
            ];
        }
    }
}

