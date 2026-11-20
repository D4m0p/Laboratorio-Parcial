<?php
declare(strict_types=1);

namespace App;

/**
 * Implementación de InterfazHash con password_hash() de PHP.
 * Usa Argon2id si el servidor lo soporta; si no, bcrypt (coste 12).
 * Ambos generan una sal aleatoria por cada contraseña.
 */
final class HashClave implements InterfazHash
{
    private string|int $algoritmo;
    private array $opciones;

    public function __construct()
    {
        if (defined('PASSWORD_ARGON2ID')) {
            $this->algoritmo = PASSWORD_ARGON2ID;
            $this->opciones  = [];
        } else {
            $this->algoritmo = PASSWORD_BCRYPT;
            $this->opciones  = ['cost' => 12];
        }
    }

    public function generar(string $clave): string
    {
        return password_hash($clave, $this->algoritmo, $this->opciones);
    }

    public function validar(string $clave, string $hash): bool
    {
        return password_verify($clave, $hash);
    }

    public function necesitaActualizarse(string $hash): bool
    {
        return password_needs_rehash($hash, $this->algoritmo, $this->opciones);
    }
}
