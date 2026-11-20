<?php
declare(strict_types=1);

namespace App;

/**
 * Interfaz para generar y validar el hash de una contraseña.
 * Cualquier algoritmo nuevo debe implementar estos métodos.
 */
interface InterfazHash
{
    public function generar(string $clave): string;

    public function validar(string $clave, string $hash): bool;

    public function necesitaActualizarse(string $hash): bool;
}
