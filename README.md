# Parcial Práctico 2FA

Sistema de registro e inicio de sesión con **doble factor de autenticación (2FA)**
usando **Google Authenticator**.

Materia: Desarrollo Web · Universidad Tecnológica de Panamá · II Semestre 2026

## Flujo

```
Registro ──► Se genera el QR ──► Se escanea con Google Authenticator ──► Se confirma con un código
                                                                                │
Login (usuario/correo + contraseña) ──► Fase 1 ──► Pide código 2FA ──► Fase 2 (sesión nueva) ──► Panel
```

## Tecnologías

- **PHP 8.1+** con Programación Orientada a Objetos y PDO (sentencias preparadas)
- **MySQL 8**
- **phpgangsta/googleauthenticator**: códigos TOTP compatibles con Google Authenticator
- **chillerlan/php-qrcode**: genera el QR en el propio servidor (el secreto no se envía a terceros)
- **HTML5, CSS3 y JavaScript** (validaciones en el frontend, sin frameworks)

## Instalación

1. Instalar las dependencias (si no está la carpeta `vendor/`):
   ```bash
   composer install
   ```
2. Crear la base de datos y el usuario con privilegios mínimos (como administrador):
   ```bash
   sudo mysql < sql/01_esquema.sql
   sudo mysql < sql/02_usuario_privilegios_minimos.sql
   ```
   En XAMPP: abrir phpMyAdmin → SQL, y pegar el contenido de los dos archivos.
3. Levantar el servidor:
   ```bash
   php -S localhost:8000 -t public
   ```
4. Abrir <http://localhost:8000> y registrarse. Tenga a mano el teléfono con Google Authenticator.

## Estructura

```
parcial-2fa/
├── config.php                 Conexión (usuario app_2fa, no root)
├── sql/
│   ├── 01_esquema.sql         Base de datos y tablas
│   └── 02_usuario_privilegios_minimos.sql   CREATE USER, GRANT y SHOW GRANTS
├── src/                       Clases (espacio de nombres App\)
│   ├── Conexion.php           Singleton PDO
│   ├── Sanitizador.php        Métodos estáticos de saneamiento
│   ├── InterfazHash.php       Interfaz para generar y validar el hash
│   ├── HashClave.php          Implementación con Argon2id
│   ├── FormularioRegistro.php Clase del formulario de registro
│   ├── Autenticador2FA.php    Secreto, QR y verificación del código
│   ├── Csrf.php               Tokens anti-CSRF
│   ├── Sesion.php             Sesión en dos fases
│   ├── Usuarios.php           Consultas de usuarios y privilegios
│   └── Bitacora.php           Registro de accesos
└── public/                    Raíz web
    ├── index.php              Login (fase 1)
    ├── registro.php           Formulario de registro
    ├── qr.php                 Muestra el QR al crear la cuenta
    ├── verificar.php          Pide el código 2FA (fase 2)
    ├── panel.php              Página protegida
    ├── disponibilidad.php     Consulta AJAX de usuario/correo duplicado
    ├── salir.php              Cierre de sesión
    └── assets/                estilos.css, comun.js, registro.js
```

## Cómo se cumple cada criterio

| Criterio | Pts | Dónde |
|---|---|---|
| Usuario con privilegios mínimos, sin superusuario, mostrar privilegios y comando | 15 | `sql/02_usuario_privilegios_minimos.sql` (`GRANT SELECT, INSERT` solo en las 2 tablas; `SHOW GRANTS FOR 'app_2fa'@'localhost'`). En pantalla: `panel.php` muestra los usuarios creados (`SELECT CURRENT_USER()`, el `CREATE USER` y la lista de usuarios registrados) y ejecuta `SHOW GRANTS FOR CURRENT_USER()` |
| Formulario de registro con validaciones básicas | 5 | `registro.php` + `assets/registro.js` (requeridos, correo válido, contraseñas que coinciden, fuerza de la contraseña) |
| Validar correo y usuario no duplicados (frontend) | 5 | `assets/registro.js` consulta `disponibilidad.php` mientras se escribe; el servidor lo vuelve a validar |
| Clase para el formulario de registro | 10 | `src/FormularioRegistro.php` (`cargar`, `validar`, `existeUsuario`, `existeCorreo`, `registrar`) |
| Clase con métodos estáticos para sanitizar (mín. 3) | 10 | `src/Sanitizador.php`: `texto`, `nombre`, `usuario`, `correo`, `codigo`, `html` |
| Genera el código QR | 5 | `src/Autenticador2FA.php::generarQr()` → `qr.php` |
| Login que pide el código antes de entrar; QR al crear el registro | 5 | `index.php` → `verificar.php`; el QR se muestra en `qr.php` justo después del registro |
| Otra sesión que confirma que el 2FA fue exitoso | 5 | `src/Sesion.php::confirmarFase2()`: regenera el ID y crea `$_SESSION['sesion_2fa']`. `panel.php` solo abre con esa sesión |
| Interfaz para generar y validar el hash (POO) | 5 | `src/InterfazHash.php` implementada por `src/HashClave.php` |
| Tokens anti-CSRF | 10 | `src/Csrf.php`: token aleatorio en la sesión y oculto en cada formulario, comparado con `hash_equals`. Cookie `SameSite=Strict` |
| Las tablas registran los datos, base limpia y consistente | 10 | Tablas `usuarios` (con `UNIQUE` en usuario y correo) y `accesos` (con llave foránea), InnoDB y utf8mb4 |
| Calidad del CSS y valor agregado | 10 | `assets/estilos.css`: diseño adaptable, indicador de fuerza, barra de 30 s del código, envío automático al completar 6 dígitos |

## Seguridad adicional

- Contraseñas en hash **Argon2id** (nunca en texto plano).
- Sentencias preparadas en todas las consultas (evita inyección SQL).
- Salida escapada con `htmlspecialchars` (evita XSS) y cabecera `Content-Security-Policy`.
- Cookie de sesión `HttpOnly` y `SameSite=Strict`; el ID de sesión se regenera en cada fase.
- Máximo 5 intentos y 5 minutos para escribir el código 2FA.
- Mismo mensaje de error si falla el usuario o la contraseña (no revela qué cuentas existen).
- Cierre de sesión solo por POST con token CSRF.
- Bitácora de eventos en la tabla `accesos`.

## Prueba del usuario con privilegios mínimos

```sql
-- Conectado como app_2fa:
DELETE FROM usuarios;
-- ERROR 1142 (42000): DELETE command denied to user 'app_2fa'@'localhost' for table 'usuarios'
```
