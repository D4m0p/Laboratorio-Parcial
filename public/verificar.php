<?php
declare(strict_types=1);

require __DIR__ . '/_inicio.php';

use App\{Autenticador2FA, Bitacora, Csrf, Sanitizador, Sesion, Usuarios};

if (Sesion::autenticado()) {
    redirigir('panel.php');
}

// Sin la fase 1 (usuario y contraseña) no se puede pedir el código.
$fase1 = Sesion::fase1();
if (!$fase1) {
    Sesion::flash('aviso', 'Su sesión expiró o superó los intentos permitidos. Inicie sesión de nuevo.');
    redirigir('index.php');
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::exigir();
    $codigo  = Sanitizador::codigo($_POST['codigo'] ?? '');
    $usuario = Usuarios::buscarPorId($fase1['id']);

    if ($usuario && (new Autenticador2FA())->verificarCodigo($usuario['secreto_2fa'], $codigo)) {
        Bitacora::registrar($fase1['id'], '2FA_OK');
        Sesion::confirmarFase2();   // se crea la sesión que confirma el 2FA
        redirigir('panel.php');
    }

    Bitacora::registrar($fase1['id'], '2FA_FALLIDO');
    $restantes = Sesion::sumarIntentoFallido();
    if ($restantes <= 0) {
        unset($_SESSION['fase_clave']);
        Sesion::flash('aviso', 'Superó los intentos permitidos. Inicie sesión de nuevo.');
        redirigir('index.php');
    }
    $error = "Código incorrecto. Le quedan {$restantes} intento(s).";
}

$error ??= Sesion::flash('aviso_error');
cabecera('Verificación en dos pasos', 'pantalla-dividida');
panelMarca('Verificación en dos pasos', 'Abra Google Authenticator y escriba el código que aparece para esta cuenta. Cambia cada 30 segundos.');
?>
<main class="contenido">
  <form class="tarjeta" method="post" action="verificar.php" novalidate>
    <h2>Código de seguridad</h2>
    <p class="sub">Paso 2 de 2 · Hola, <strong><?= Sanitizador::html($fase1['usuario']) ?></strong></p>

    <?php if ($error): ?><div class="alerta alerta--error" role="alert"><?= Sanitizador::html($error) ?></div><?php endif; ?>

    <?= Csrf::campo() ?>

    <label class="campo">
      <span>Código de 6 dígitos</span>
      <input class="codigo" type="text" name="codigo" inputmode="numeric" pattern="\d{6}" maxlength="6"
             autocomplete="one-time-code" required placeholder="000000" autofocus>
    </label>

    <div class="temporizador" aria-hidden="true"><i></i></div>

    <button class="boton" type="submit">Verificar y entrar</button>
    <p class="alterno"><a href="salir.php?cancelar=1">Cancelar e iniciar con otra cuenta</a></p>
  </form>
</main>
<?php pie(['comun.js']);
