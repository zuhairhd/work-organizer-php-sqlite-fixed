<?php
namespace App;
use PDO;

class DB {
    private static ?PDO $pdo = null;

    public static function conn(): PDO {
        if (self::$pdo === null) {
            $dbPath = self::env('DB_PATH', __DIR__ . '/../data/app.db');
            $dir = is_dir($dbPath) ? $dbPath : dirname($dbPath);
            if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
            self::$pdo = new PDO('sqlite:' . $dbPath, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            self::$pdo->exec('PRAGMA foreign_keys = ON;');
        }
        return self::$pdo;
    }

    public static function env(string $key, $default=null) {
        static $env=null;
        if ($env===null) {
            $env = [];
            $envFile = dirname(__DIR__) . '/.env';
            if (file_exists($envFile)) {
                foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                    $t = trim($line);
                    if ($t==='' || str_starts_with($t,'#')) continue;
                    [$k,$v] = array_pad(explode('=', $line, 2), 2, '');
                    $env[trim($k)] = trim($v);
                }
            }
        }
        return $env[$key] ?? $default;
    }
}
