<?php
declare(strict_types=1);

require __DIR__ . '/_inicio.php';

use App\{Bitacora, Csrf, Sesion};

// Cancelar en la pantalla del código: solo descarta la fase 1.
if (isset($_GET['cancelar'])) {
    unset($_SESSION['fase_clave']);
    redirigir('index.php');
}

// Cerrar sesión: solo por POST y con token CSRF.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('panel.php');
}
Csrf::exigir();

if ($s = Sesion::autenticado()) {
    Bitacora::registrar($s['id'], 'SALIDA');
}
Sesion::cerrar();
Sesion::iniciar();
Sesion::flash('aviso', 'Cerró sesión correctamente.');
redirigir('index.php');
