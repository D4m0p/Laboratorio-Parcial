<?php
declare(strict_types=1);

namespace App;

/**
 * Manejo de sesión en DOS FASES:
 *
 *  Fase 1 ($_SESSION['fase_clave']): usuario y contraseña correctos.
 *          Todavía NO puede entrar; solo puede ver la pantalla del código 2FA.
 *
 *  Fase 2 ($_SESSION['sesion_2fa']): sesión NUEVA (nuevo ID) que se crea solo
 *          cuando el código de Google Authenticator fue correcto. Es la que
 *          confirma que la solicitud del código fue exitosa y la única que
 *          da acceso al sistema.
 */
final class Sesion
{
    private const VIGENCIA_FASE1 = 300; // 5 minutos para escribir el código
    private const MAX_INTENTOS   = 5;

    public static function iniciar(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('PARCIAL2FA');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => !empty($_SERVER['HTTPS']),
            'httponly' => true,      // JavaScript no puede leer la cookie
            'samesite' => 'Strict',  // capa extra contra CSRF
        ]);
        session_start();
    }

    // ---------- Fase 1 ----------
    public static function iniciarFase1(array $usuario): void
    {
        session_regenerate_id(true);
        unset($_SESSION['sesion_2fa']);
        $_SESSION['fase_clave'] = [
            'id'       => (int) $usuario['id'],
            'usuario'  => $usuario['usuario'],
            'inicio'   => time(),
            'intentos' => 0,
        ];
        Csrf::renovar();
    }

    /** Devuelve los datos de la fase 1 si siguen vigentes. */
    public static function fase1(): ?array
    {
        $f = $_SESSION['fase_clave'] ?? null;
        if (!$f) {
            return null;
        }
        if (time() - $f['inicio'] > self::VIGENCIA_FASE1 || $f['intentos'] >= self::MAX_INTENTOS) {
            unset($_SESSION['fase_clave']);
            return null;
        }
        return $f;
    }

    public static function sumarIntentoFallido(): int
    {
        $_SESSION['fase_clave']['intentos']++;
        return self::MAX_INTENTOS - $_SESSION['fase_clave']['intentos'];
    }

    // ---------- Fase 2 ----------
    public static function confirmarFase2(): void
    {
        $f = $_SESSION['fase_clave'];
        session_regenerate_id(true); // se crea OTRA sesión (nuevo identificador)
        unset($_SESSION['fase_clave']);
        $_SESSION['sesion_2fa'] = [
            'id'          => $f['id'],
            'usuario'     => $f['usuario'],
            'verificado'  => true,
            'verificado_en' => date('Y-m-d H:i:s'),
            'session_id'  => session_id(),
        ];
        Csrf::renovar();
    }

    public static function autenticado(): ?array
    {
        $s = $_SESSION['sesion_2fa'] ?? null;
        return ($s && $s['verificado'] === true) ? $s : null;
    }

    /** Protege una página: sin las dos fases completas, regresa al login. */
    public static function exigirAutenticado(): array
    {
        $s = self::autenticado();
        if (!$s) {
            header('Location: index.php');
            exit;
        }
        return $s;
    }

    public static function cerrar(): void
    {
        $_SESSION = [];
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        session_destroy();
    }

    // ---------- Mensajes de una sola lectura ----------
    public static function flash(string $clave, ?string $mensaje = null): ?string
    {
        if ($mensaje !== null) {
            $_SESSION['flash'][$clave] = $mensaje;
            return null;
        }
        $m = $_SESSION['flash'][$clave] ?? null;
        unset($_SESSION['flash'][$clave]);
        return $m;
    }
}
