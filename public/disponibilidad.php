<?php
declare(strict_types=1);

// Punto de consulta (AJAX) para validar en el frontend que el usuario y el
// correo no estén duplicados mientras la persona escribe.
require __DIR__ . '/_inicio.php';

use App\{FormularioRegistro, Sanitizador};

header('Content-Type: application/json; charset=utf-8');

$campo = $_GET['campo'] ?? '';
$valor = $_GET['valor'] ?? '';

$respuesta = match ($campo) {
    'usuario' => (function () use ($valor) {
        $u = Sanitizador::usuario($valor);
        if (!preg_match('/^[a-z0-9._]{4,30}$/', $u)) {
            return ['valido' => false, 'mensaje' => 'De 4 a 30 caracteres: letras, números, punto o guion bajo.'];
        }
        return FormularioRegistro::existeUsuario($u)
            ? ['valido' => false, 'mensaje' => 'Ese usuario ya está en uso.']
            : ['valido' => true,  'mensaje' => 'Usuario disponible.'];
    })(),
    'correo' => (function () use ($valor) {
        $c = Sanitizador::correo($valor);
        if (!filter_var($c, FILTER_VALIDATE_EMAIL)) {
            return ['valido' => false, 'mensaje' => 'Escriba un correo válido.'];
        }
        return FormularioRegistro::existeCorreo($c)
            ? ['valido' => false, 'mensaje' => 'Ese correo ya está registrado.']
            : ['valido' => true,  'mensaje' => 'Correo disponible.'];
    })(),
    default => null,
};

if ($respuesta === null) {
    http_response_code(400);
    $respuesta = ['valido' => false, 'mensaje' => 'Campo no permitido.'];
}

echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);
