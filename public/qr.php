<?php
declare(strict_types=1);

require __DIR__ . '/_inicio.php';

use App\{Autenticador2FA, Csrf, Sanitizador, Sesion};

// Solo se llega aquí justo después de registrarse.
$pendiente = $_SESSION['qr_pendiente'] ?? null;
if (!$pendiente) {
    redirigir('index.php');
}

$aut   = new Autenticador2FA();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::exigir();
    $codigo = Sanitizador::codigo($_POST['codigo'] ?? '');

    if ($aut->verificarCodigo($pendiente['secreto'], $codigo)) {
        unset($_SESSION['qr_pendiente']); // el secreto ya no se vuelve a mostrar
        Sesion::flash('aviso', 'Google Authenticator quedó vinculado. Ya puede iniciar sesión.');
        redirigir('index.php');
    }
    $error = 'El código no coincide. Revise que escaneó el QR de esta página y que la hora del teléfono es correcta.';
}

$error ??= Sesion::flash('aviso_error');
$qr      = $aut->generarQr($pendiente['correo'], $pendiente['secreto']);
$secreto = trim(chunk_split($pendiente['secreto'], 4, ' ')); // más fácil de copiar a mano

header('Cache-Control: no-store'); // que el navegador no guarde la página con el secreto

cabecera('Vincular Google Authenticator', 'pantalla-centrada');
?>
<main class="tarjeta tarjeta--qr">
  <p class="etiqueta">Cuenta creada · <?= Sanitizador::html($pendiente['usuario']) ?></p>
  <h2>Escanee este código QR</h2>
  <ol class="instrucciones">
    <li>Abra <strong>Google Authenticator</strong> en su teléfono.</li>
    <li>Toque <strong>+</strong> y elija <strong>Escanear un código QR</strong>.</li>
    <li>Escriba abajo el código de 6 dígitos que aparece en la app.</li>
  </ol>

  <figure class="qr">
    <img src="<?= $qr ?>" alt="Código QR para Google Authenticator" width="232" height="232">
  </figure>

  <details class="manual">
    <summary>¿No puede escanearlo? Ingrese la clave a mano</summary>
    <code><?= Sanitizador::html($secreto) ?></code>
  </details>

  <form method="post" action="qr.php" class="form-codigo" novalidate>
    <?= Csrf::campo() ?>
    <?php if ($error): ?><div class="alerta alerta--error" role="alert"><?= Sanitizador::html($error) ?></div><?php endif; ?>
    <label class="campo">
      <span>Código de verificación</span>
      <input class="codigo" type="text" name="codigo" inputmode="numeric" pattern="\d{6}" maxlength="6"
             autocomplete="one-time-code" required placeholder="000000" autofocus>
    </label>
    <button class="boton" type="submit">Confirmar y continuar</button>
  </form>
</main>
<?php pie(['comun.js']);
