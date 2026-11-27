<?php
declare(strict_types=1);

namespace App;

/** Consultas de usuarios para el inicio de sesión. */
final class Usuarios
{
    /** Busca por nombre de usuario o por correo. */
    public static function buscarPorIdentificador(string $identificador): ?array
    {
        $st = Conexion::obtener()->prepare(
            'SELECT id, nombre, apellido, usuario, correo, password_hash, secreto_2fa
             FROM usuarios WHERE usuario = ? OR correo = ? LIMIT 1'
        );
        $st->execute([$identificador, $identificador]);
        return $st->fetch() ?: null;
    }

    public static function buscarPorId(int $id): ?array
    {
        $st = Conexion::obtener()->prepare(
            'SELECT id, nombre, apellido, usuario, correo, password_hash, secreto_2fa, creado_en
             FROM usuarios WHERE id = ? LIMIT 1'
        );
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    /** Usuarios registrados en la aplicación (sin hash ni secreto 2FA). */
    public static function listarRegistrados(): array
    {
        return Conexion::obtener()->query(
            'SELECT usuario, correo, creado_en FROM usuarios ORDER BY creado_en DESC'
        )->fetchAll();
    }

    /** Usuario de MySQL con el que se conecta la aplicación, p. ej. app_2fa@localhost. */
    public static function usuarioConexion(): string
    {
        return (string) Conexion::obtener()->query('SELECT CURRENT_USER()')->fetchColumn();
    }

    /** Privilegios del usuario de MySQL con el que se conecta la aplicación. */
    public static function privilegiosConexion(): array
    {
        return Conexion::obtener()->query('SHOW GRANTS FOR CURRENT_USER()')->fetchAll(\PDO::FETCH_COLUMN);
    }
}
