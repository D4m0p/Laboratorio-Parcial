<?php
declare(strict_types=1);

namespace App;

/**
 * Protección anti-CSRF con token sincronizado:
 * 1. El servidor genera un token aleatorio y lo guarda en la sesión.
 * 2. El token viaja oculto en el formulario.
 * 3. Al recibir el formulario se comparan los dos tokens; si no coinciden,
 *    la petición se rechaza. Un sitio atacante no puede leer el token
 *    porque la política del mismo origen se lo impide.
 */
final class Csrf
{
    private const CLAVE = 'csrf_token';

    public static function token(): string
    {
        if (empty($_SESSION[self::CLAVE])) {
            $_SESSION[self::CLAVE] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::CLAVE];
    }

    /** Campo oculto listo para pegar dentro de un <form>. */
    public static function campo(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . self::token() . '">';
    }

    public static function esValido(?string $tokenRecibido): bool
    {
        $tokenSesion = $_SESSION[self::CLAVE] ?? '';
        return is_string($tokenRecibido)
            && $tokenSesion !== ''
            && hash_equals($tokenSesion, $tokenRecibido); // comparación en tiempo constante
    }

    /**
     * Detiene la petición si el token no es válido.
     * El caso más común es que la página estuvo abierta mucho tiempo y la
     * sesión expiró: se regresa al formulario con un aviso y un token nuevo.
     */
    public static function exigir(string $volverA = ''): void
    {
        if (self::esValido($_POST['csrf_token'] ?? null)) {
            return;
        }
        $destino = $volverA !== '' ? $volverA : basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
        Sesion::flash('aviso_error', 'La página estuvo abierta demasiado tiempo y su sesión expiró. Por seguridad, envíe el formulario de nuevo.');
        http_response_code(303);
        header('Location: ' . $destino);
        exit;
    }

    /** Cambia el token (después de iniciar sesión o de registrarse). */
    public static function renovar(): void
    {
        $_SESSION[self::CLAVE] = bin2hex(random_bytes(32));
    }
}
