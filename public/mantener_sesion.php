<?php
declare(strict_types=1);

// Mantiene viva la sesión mientras la página está abierta y devuelve el
// token CSRF vigente. Lo llama assets/comun.js cada pocos minutos y justo
// antes de enviar un formulario.
// Otro sitio no puede leer esta respuesta: la política del mismo origen
// lo impide (no se envían cabeceras CORS).
require __DIR__ . '/_inicio.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

echo json_encode(['token' => App\Csrf::token()]);
