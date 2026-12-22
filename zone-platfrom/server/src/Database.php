<?php

declare(strict_types=1);

namespace Zone;

use Illuminate\Database\Connection;
use Illuminate\Database\MySqlConnection;
use Illuminate\Database\SQLiteConnection;
use InvalidArgumentException;
use PDO;
use RuntimeException;

final class Database
{
    public static function driver(Connection $db): string
    {
        return $db->getPdo()->getAttribute(PDO::ATTR_DRIVER_NAME);
    }

    public static function open(bool $create, bool $demo): Connection
    {
        if ($demo || (getenv('ZONE_DB_CONNECTION') ?: 'mysql') === 'sqlite') {
            return self::sqlite($create, $demo);
        }
        return self::mysql($create);
    }

    public static function initialized(Connection $db, bool $demo): bool
    {
        if (self::driver($db) === 'sqlite') {
            $path = dirname(__DIR__) . '/storage/' . ($demo ? 'demo.sqlite' : 'zone.sqlite');
            return is_file($path);
        }
        return $db->getSchemaBuilder()->hasTable('office_users');
    }

    private static function sqlite(bool $create, bool $demo): SQLiteConnection
    {
        $dir = dirname(__DIR__) . '/storage';
        $path = $dir . ($demo ? '/demo.sqlite' : '/zone.sqlite');
        if (!$create && !is_file($path)) {
            throw new RuntimeException('Zone database has not been initialized.');
        }
        if (!is_dir($dir) && !mkdir($dir, 0700, true)) {
            throw new RuntimeException('Cannot create Zone storage.');
        }
        return new SQLiteConnection(new PDO('sqlite:' . $path));
    }

    private static function mysql(bool $create): MySqlConnection
    {
        $host = getenv('ZONE_DB_HOST') ?: '127.0.0.1';
        $port = getenv('ZONE_DB_PORT') ?: '3306';
        $name = getenv('ZONE_DB_DATABASE') ?: 'zone_office';
        $user = getenv('ZONE_DB_USERNAME') ?: 'root';
        $password = getenv('ZONE_DB_PASSWORD');
        $password = $password === false ? '' : $password;
        if (!preg_match('/^[A-Za-z0-9_]+$/', $name) || !ctype_digit($port)) {
            throw new InvalidArgumentException('ZONE_DB_DATABASE or ZONE_DB_PORT is invalid.');
        }
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
            PDO::ATTR_STRINGIFY_FETCHES => false,
            PDO::MYSQL_ATTR_MULTI_STATEMENTS => true,
        ];
        if ($create) {
            $server = new PDO("mysql:host=$host;port=$port;charset=utf8mb4", $user, $password, $options);
            $server->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        }
        try {
            $pdo = new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4", $user, $password, $options);
        } catch (\PDOException $error) {
            throw new RuntimeException('Zone MySQL database is unavailable. Check ZONE_DB_* and run php zone.php init.');
        }
        $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
        return new MySqlConnection($pdo, $name, '', [
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
        ]);
    }
}
