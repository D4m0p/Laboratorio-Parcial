<?php
declare(strict_types=1);

namespace App;

use PDO;

/**
 * Única responsabilidad: entregar una conexión PDO a MySQL (patrón Singleton).
 * Usa el usuario de privilegios mínimos definido en config.php.
 */
final class Conexion
{
    private static ?PDO $pdo = null;

    public static function obtener(): PDO
    {
        if (self::$pdo === null) {
            $c = require __DIR__ . '/../config.php';
            $dsn = "mysql:host={$c['db_host']};dbname={$c['db_nombre']};charset=utf8mb4";
            self::$pdo = new PDO($dsn, $c['db_usuario'], $c['db_clave'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false, // sentencias preparadas reales
            ]);
        }
        return self::$pdo;
    }

    private function __construct()
    {
    }
}
