<?php
declare(strict_types=1);

require __DIR__ . '/_inicio.php';

use App\{Bitacora, Csrf, HashClave, Sanitizador, Sesion, Usuarios};

if (Sesion::autenticado()) {
    redirigir('panel.php');
}

$error = null;
$identificador = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::exigir();

    $identificador = str_contains((string) ($_POST['identificador'] ?? ''), '@')
        ? Sanitizador::correo($_POST['identificador'])
        : Sanitizador::usuario($_POST['identificador'] ?? '');
    $clave = (string) ($_POST['clave'] ?? '');

    if ($identificador === '' || $clave === '') {
        $error = 'Escriba su usuario (o correo) y su contraseña.';
    } else {
        $hash    = new HashClave();
        $usuario = Usuarios::buscarPorIdentificador($identificador);

        // Si el usuario no existe, se valida contra un hash falso para que el
        // tiempo de respuesta sea parecido y no revele qué cuentas existen.
        $hashGuardado = $usuario['password_hash'] ?? '$argon2id$v=19$m=65536,t=4,p=1$Sk0uQk5JdHlTSUhYNXJ1VA$bfXYgLdwwshUUFIfDKtwB06VRmTeKVBMdsFgXRTrE7E';
        $claveOk      = $hash->validar($clave, $hashGuardado);

        if ($usuario && $claveOk) {
            Bitacora::registrar((int) $usuario['id'], 'LOGIN_OK');
            Sesion::iniciarFase1($usuario);
            redirigir('verificar.php'); // todavía falta el código 2FA
        }

        if ($usuario) {
            Bitacora::registrar((int) $usuario['id'], 'LOGIN_FALLIDO');
        }
        $error = 'Usuario o contraseña incorrectos.';
    }
}

$aviso = Sesion::flash('aviso');
$error ??= Sesion::flash('aviso_error');

cabecera('Iniciar sesión', 'pantalla-dividida');
panelMarca('Acceso seguro con doble factor', 'Su contraseña sola no basta: después le pediremos el código de 6 dígitos de Google Authenticator.');
?>
<main class="contenido">
  <form class="tarjeta" method="post" action="index.php" novalidate>
    <h2>Iniciar sesión</h2>
    <p class="sub">Paso 1 de 2 · Usuario y contraseña</p>

    <?php if ($aviso): ?><div class="alerta alerta--ok"><?= Sanitizador::html($aviso) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alerta alerta--error" role="alert"><?= Sanitizador::html($error) ?></div><?php endif; ?>

    <?= Csrf::campo() ?>

    <label class="campo">
      <span>Usuario o correo</span>
      <input type="text" name="identificador" required autocomplete="username" autofocus
             value="<?= Sanitizador::html($identificador) ?>">
    </label>

    <label class="campo">
      <span>Contraseña</span>
      <div class="clave">
        <input type="password" name="clave" required autocomplete="current-password">
        <button type="button" class="ver-clave" aria-label="Mostrar contraseña">Ver</button>
      </div>
    </label>

    <button class="boton" type="submit">Continuar</button>
    <p class="alterno">¿No tiene cuenta? <a href="registro.php">Regístrese aquí</a></p>
  </form>
</main>
<?php pie(['comun.js']);
