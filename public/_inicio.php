<?php
declare(strict_types=1);

// Archivo común: se incluye al principio de cada página.
require __DIR__ . '/../vendor/autoload.php';

date_default_timezone_set('America/Panama');

// Cabeceras de seguridad
header('X-Frame-Options: DENY');                 // evita que la página se cargue en un iframe (clickjacking)
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; script-src 'self'; form-action 'self'; frame-ancestors 'none'");

App\Sesion::iniciar();

/** Imprime la cabecera HTML común. */
function cabecera(string $titulo, string $claseBody = ''): void
{
    $t = App\Sanitizador::html($titulo);
    echo <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{$t} · Parcial 2FA</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
  <link rel="stylesheet" href="assets/estilos.css">
</head>
<body class="{$claseBody}">
HTML;
}

function pie(array $scripts = []): void
{
    foreach ($scripts as $s) {
        echo '<script src="assets/' . App\Sanitizador::html($s) . '" defer></script>' . "\n";
    }
    echo "</body>\n</html>\n";
}

function redirigir(string $destino): never
{
    header('Location: ' . $destino);
    exit;
}

/** Panel lateral con la marca, reutilizado en login, registro y 2FA. */
function panelMarca(string $titulo, string $texto): void
{
    $titulo = App\Sanitizador::html($titulo);
    $texto  = App\Sanitizador::html($texto);
    echo <<<HTML
<aside class="marca">
  <div class="marca__logo" aria-hidden="true">
    <svg viewBox="0 0 48 48" width="44" height="44"><rect x="9" y="21" width="30" height="21" rx="5" fill="currentColor" opacity=".9"/><path d="M15 21v-6a9 9 0 0 1 18 0v6" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round"/><circle cx="24" cy="31" r="3.2" fill="#0b1324"/><rect x="22.6" y="32" width="2.8" height="5" rx="1.4" fill="#0b1324"/></svg>
  </div>
  <h1 class="marca__titulo">{$titulo}</h1>
  <p class="marca__texto">{$texto}</p>
  <ol class="pasos">
    <li><span>1</span> Usuario y contraseña</li>
    <li><span>2</span> Código de Google Authenticator</li>
    <li><span>3</span> Acceso al sistema</li>
  </ol>
  <p class="marca__pie">Universidad Tecnológica de Panamá · Desarrollo Web</p>
</aside>
HTML;
}
