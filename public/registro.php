<?php
declare(strict_types=1);

require __DIR__ . '/_inicio.php';

use App\{Autenticador2FA, Csrf, FormularioRegistro, HashClave, Sanitizador, Sesion};

if (Sesion::autenticado()) {
    redirigir('panel.php');
}

$formulario = new FormularioRegistro(new HashClave(), new Autenticador2FA());
$errores = [];
$previo  = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::exigir();
    $formulario->cargar($_POST);

    if ($formulario->validar() && ($resultado = $formulario->registrar())) {
        // Datos para mostrar el QR UNA sola vez, en la página siguiente.
        $_SESSION['qr_pendiente'] = [
            'id'      => $resultado['id'],
            'usuario' => $formulario->dato('usuario'),
            'correo'  => $formulario->dato('correo'),
            'secreto' => $resultado['secreto'],
        ];
        Csrf::renovar();
        redirigir('qr.php');
    }
    $errores = $formulario->errores();
    $previo  = $formulario->valoresPrevios();
}

/** Ayudantes de la vista */
$v   = fn(string $c): string => Sanitizador::html($previo[$c] ?? '');
$err = fn(string $c): string => isset($errores[$c])
    ? '<small class="error" data-servidor>' . Sanitizador::html($errores[$c]) . '</small>'
    : '<small class="error"></small>';
$cls = fn(string $c): string => isset($errores[$c]) ? ' campo--invalido' : '';

cabecera('Registro', 'pantalla-dividida');
panelMarca('Cree su cuenta', 'Al terminar el registro le mostraremos un código QR para vincular su cuenta con Google Authenticator.');
?>
<main class="contenido">
  <form class="tarjeta tarjeta--ancha" id="form-registro" method="post" action="registro.php" novalidate>
    <h2>Registro de datos</h2>
    <p class="sub">Todos los campos son obligatorios.</p>

    <?php if ($expirada = Sesion::flash('aviso_error')): ?>
      <div class="alerta alerta--error" role="alert"><?= Sanitizador::html($expirada) ?></div>
    <?php endif; ?>
    <?php if ($errores): ?>
      <div class="alerta alerta--error" role="alert">Revise los campos marcados en rojo.</div>
    <?php endif; ?>

    <?= Csrf::campo() ?>

    <div class="rejilla">
      <label class="campo<?= $cls('nombre') ?>">
        <span>Nombre</span>
        <input type="text" name="nombre" required minlength="2" maxlength="80" autocomplete="given-name" value="<?= $v('nombre') ?>">
        <?= $err('nombre') ?>
      </label>

      <label class="campo<?= $cls('apellido') ?>">
        <span>Apellido</span>
        <input type="text" name="apellido" required minlength="2" maxlength="80" autocomplete="family-name" value="<?= $v('apellido') ?>">
        <?= $err('apellido') ?>
      </label>
    </div>

    <label class="campo<?= $cls('usuario') ?>">
      <span>Usuario</span>
      <input type="text" name="usuario" required minlength="4" maxlength="30" pattern="[a-z0-9._]{4,30}"
             autocomplete="username" data-disponibilidad="usuario" value="<?= $v('usuario') ?>">
      <?= $err('usuario') ?>
    </label>

    <label class="campo<?= $cls('correo') ?>">
      <span>Correo electrónico</span>
      <input type="email" name="correo" required maxlength="120" autocomplete="email"
             data-disponibilidad="correo" value="<?= $v('correo') ?>">
      <?= $err('correo') ?>
    </label>

    <label class="campo<?= $cls('clave') ?>">
      <span>Contraseña</span>
      <div class="clave">
        <input type="password" name="clave" required minlength="8" autocomplete="new-password">
        <button type="button" class="ver-clave" aria-label="Mostrar contraseña">Ver</button>
      </div>
      <div class="fuerza" aria-hidden="true"><i></i></div>
      <ul class="requisitos">
        <li data-regla="largo">Mínimo 8 caracteres</li>
        <li data-regla="mayus">Una mayúscula</li>
        <li data-regla="minus">Una minúscula</li>
        <li data-regla="numero">Un número</li>
        <li data-regla="simbolo">Un símbolo</li>
      </ul>
      <?= $err('clave') ?>
    </label>

    <label class="campo<?= $cls('confirmar') ?>">
      <span>Confirmar contraseña</span>
      <input type="password" name="confirmar" required autocomplete="new-password">
      <?= $err('confirmar') ?>
    </label>

    <button class="boton" type="submit">Crear cuenta</button>
    <p class="alterno">¿Ya tiene cuenta? <a href="index.php">Inicie sesión</a></p>
  </form>
</main>
<?php pie(['comun.js', 'registro.js']);
