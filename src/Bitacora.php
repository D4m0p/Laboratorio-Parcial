<?php
declare(strict_types=1);

namespace App;

/** Registra en la tabla `accesos` cada evento importante de un usuario. */
final class Bitacora
{
    public static function registrar(int $usuarioId, string $evento): void
    {
        $st = Conexion::obtener()->prepare(
            'INSERT INTO accesos (usuario_id, evento, ip) VALUES (?, ?, ?)'
        );
        $st->execute([$usuarioId, $evento, $_SERVER['REMOTE_ADDR'] ?? 'cli']);
    }

    /** Últimos eventos de un usuario (para mostrarlos en el panel). */
    public static function ultimos(int $usuarioId, int $limite = 10): array
    {
        $st = Conexion::obtener()->prepare(
            'SELECT evento, ip, fecha FROM accesos WHERE usuario_id = ? ORDER BY id DESC LIMIT ' . max(1, $limite)
        );
        $st->execute([$usuarioId]);
        return $st->fetchAll();
    }
}
