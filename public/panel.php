<?php
declare(strict_types=1);

require __DIR__ . '/_inicio.php';

use App\{Bitacora, Csrf, Sanitizador, Sesion, Usuarios};

$sesion  = Sesion::exigirAutenticado();   // exige las DOS fases
$usuario = Usuarios::buscarPorId($sesion['id']);
if (!$usuario) {
    Sesion::cerrar();
    redirigir('index.php');
}

$privilegios = Usuarios::privilegiosConexion();
$usuarioBd   = Usuarios::usuarioConexion();
$registrados = Usuarios::listarRegistrados();
$eventos     = Bitacora::ultimos($sesion['id'], 8);
$h = fn($x) => Sanitizador::html((string) $x);

cabecera('Panel', 'pantalla-panel');
?>
<header class="barra">
  <span class="barra__marca">Parcial 2FA</span>
  <form method="post" action="salir.php">
    <?= Csrf::campo() ?>
    <button class="boton boton--secundario" type="submit">Cerrar sesión</button>
  </form>
</header>

<main class="panel">
  <section class="bienvenida">
    <p class="etiqueta etiqueta--ok">Verificación en dos pasos completada</p>
    <h1>Bienvenido, <?= $h($usuario['nombre'] . ' ' . $usuario['apellido']) ?></h1>
    <p>Entró con su contraseña y con el código de Google Authenticator.</p>
  </section>

  <div class="tarjetas">
    <section class="tarjeta">
      <h2>Sesión 2FA confirmada</h2>
      <p class="sub">Esta sesión se creó solo después de validar el código.</p>
      <dl class="datos">
        <dt>Usuario</dt><dd><?= $h($sesion['usuario']) ?></dd>
        <dt>Estado 2FA</dt><dd><span class="pastilla pastilla--ok">Verificado</span></dd>
        <dt>Verificado el</dt><dd><?= $h($sesion['verificado_en']) ?></dd>
        <dt>ID de sesión</dt><dd><code><?= $h(substr($sesion['session_id'], 0, 10)) ?>…</code></dd>
      </dl>
    </section>

    <section class="tarjeta">
      <h2>Datos de la cuenta</h2>
      <dl class="datos">
        <dt>Correo</dt><dd><?= $h($usuario['correo']) ?></dd>
        <dt>Registrado</dt><dd><?= $h($usuario['creado_en']) ?></dd>
        <dt>Contraseña</dt><dd><code><?= $h(substr($usuario['password_hash'], 0, 22)) ?>…</code></dd>
      </dl>
      <p class="nota">La contraseña se guarda solo como hash Argon2id; nunca en texto plano.</p>
    </section>
  </div>

  <section class="tarjeta">
    <h2>Usuarios creados</h2>
    <p class="sub">Usuario de MySQL que usa la aplicación (<code>SELECT CURRENT_USER();</code>) y el comando con que se creó.</p>
    <pre class="consola"><?= $h($usuarioBd) ?>

CREATE USER 'app_2fa'@'localhost' IDENTIFIED BY '********';
GRANT SELECT, INSERT ON parcial_2fa.usuarios TO 'app_2fa'@'localhost';
GRANT SELECT, INSERT ON parcial_2fa.accesos  TO 'app_2fa'@'localhost';</pre>

    <h3>Usuarios registrados en la aplicación (<?= count($registrados) ?>)</h3>
    <div class="tabla-envoltura">
      <table class="tabla">
        <thead><tr><th>Usuario</th><th>Correo</th><th>Registrado</th></tr></thead>
        <tbody>
        <?php foreach ($registrados as $r): ?>
          <tr>
            <td><?= $h($r['usuario']) ?></td>
            <td><?= $h($r['correo']) ?></td>
            <td><?= $h($r['creado_en']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section class="tarjeta">
    <h2>Privilegios del usuario de la base de datos</h2>
    <p class="sub">Resultado de <code>SHOW GRANTS FOR CURRENT_USER();</code>. La aplicación no usa el superusuario.</p>
    <pre class="consola"><?php foreach ($privilegios as $p) { echo $h($p) . ";\n"; } ?></pre>
  </section>

  <section class="tarjeta">
    <h2>Últimos accesos</h2>
    <div class="tabla-envoltura">
      <table class="tabla">
        <thead><tr><th>Evento</th><th>IP</th><th>Fecha</th></tr></thead>
        <tbody>
        <?php foreach ($eventos as $e): ?>
          <tr>
            <td><span class="pastilla pastilla--<?= str_contains($e['evento'], 'FALLIDO') ? 'error' : 'ok' ?>"><?= $h($e['evento']) ?></span></td>
            <td><?= $h($e['ip']) ?></td>
            <td><?= $h($e['fecha']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
</main>
<?php pie();
