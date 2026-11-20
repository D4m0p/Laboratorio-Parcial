<?php
declare(strict_types=1);

namespace App;

/**
 * Clase con métodos ESTÁTICOS para sanitizar los datos de entrada.
 * Sanitizar = limpiar el dato; validar (que cumpla reglas) lo hace
 * FormularioRegistro.
 */
final class Sanitizador
{
    /** Texto general: quita espacios sobrantes, etiquetas HTML y caracteres de control. */
    public static function texto(?string $valor): string
    {
        $valor = strip_tags((string) $valor);
        $valor = preg_replace('/[\x00-\x1F\x7F]/u', '', $valor) ?? '';
        $valor = preg_replace('/\s+/u', ' ', $valor) ?? '';
        return trim($valor);
    }

    /** Nombre o apellido: solo letras (con tildes y ñ), espacios, apóstrofo y guion. */
    public static function nombre(?string $valor): string
    {
        $valor = self::texto($valor);
        $valor = preg_replace("/[^\p{L}\s'-]/u", '', $valor) ?? '';
        return mb_convert_case($valor, MB_CASE_TITLE, 'UTF-8');
    }

    /** Usuario: minúsculas, solo letras, números, punto y guion bajo. */
    public static function usuario(?string $valor): string
    {
        $valor = mb_strtolower(self::texto($valor), 'UTF-8');
        return preg_replace('/[^a-z0-9._]/', '', $valor) ?? '';
    }

    /** Correo: minúsculas y filtro de PHP que elimina caracteres no válidos. */
    public static function correo(?string $valor): string
    {
        $valor = mb_strtolower(trim((string) $valor), 'UTF-8');
        return (string) filter_var($valor, FILTER_SANITIZE_EMAIL);
    }

    /** Código 2FA: solo dígitos, máximo 6. */
    public static function codigo(?string $valor): string
    {
        return substr(preg_replace('/\D/', '', (string) $valor) ?? '', 0, 6);
    }

    /** Escapa un valor para imprimirlo en HTML de forma segura (evita XSS). */
    public static function html(?string $valor): string
    {
        return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
