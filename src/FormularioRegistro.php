<?php
declare(strict_types=1);

namespace App;

use PDO;
use PDOException;

/**
 * Clase del Formulario de Registro de Datos.
 * Responsabilidades (una por método):
 *  - cargar()        recibe y sanitiza los datos del formulario
 *  - validar()       aplica las reglas de negocio y devuelve los errores
 *  - existeUsuario() / existeCorreo()  revisan duplicados en la base de datos
 *  - registrar()     guarda el usuario con su contraseña en hash y su secreto 2FA
 */
final class FormularioRegistro
{
    private array $datos = [];
    private array $errores = [];

    public function __construct(
        private InterfazHash $hash,
        private Autenticador2FA $autenticador
    ) {
    }

    public function cargar(array $entrada): self
    {
        $this->datos = [
            'nombre'     => Sanitizador::nombre($entrada['nombre'] ?? ''),
            'apellido'   => Sanitizador::nombre($entrada['apellido'] ?? ''),
            'usuario'    => Sanitizador::usuario($entrada['usuario'] ?? ''),
            'correo'     => Sanitizador::correo($entrada['correo'] ?? ''),
            // La contraseña NO se sanitiza: se respeta tal cual y se guarda en hash.
            'clave'      => (string) ($entrada['clave'] ?? ''),
            'confirmar'  => (string) ($entrada['confirmar'] ?? ''),
        ];
        return $this;
    }

    public function validar(): bool
    {
        $d = $this->datos;
        $e = [];

        foreach (['nombre', 'apellido', 'usuario', 'correo', 'clave', 'confirmar'] as $campo) {
            if ($d[$campo] === '') {
                $e[$campo] = 'Este campo es obligatorio.';
            }
        }

        if (!isset($e['nombre']) && mb_strlen($d['nombre']) < 2) {
            $e['nombre'] = 'El nombre debe tener al menos 2 letras.';
        }
        if (!isset($e['apellido']) && mb_strlen($d['apellido']) < 2) {
            $e['apellido'] = 'El apellido debe tener al menos 2 letras.';
        }
        if (!isset($e['usuario']) && !preg_match('/^[a-z0-9._]{4,30}$/', $d['usuario'])) {
            $e['usuario'] = 'El usuario debe tener de 4 a 30 caracteres (letras, números, punto o guion bajo).';
        }
        if (!isset($e['correo']) && !filter_var($d['correo'], FILTER_VALIDATE_EMAIL)) {
            $e['correo'] = 'El correo no tiene un formato válido.';
        }
        if (!isset($e['clave'])) {
            $c = $d['clave'];
            if (strlen($c) < 8 || !preg_match('/[A-Z]/', $c) || !preg_match('/[a-z]/', $c)
                || !preg_match('/\d/', $c) || !preg_match('/[^A-Za-z0-9]/', $c)) {
                $e['clave'] = 'La contraseña debe tener mínimo 8 caracteres, con mayúscula, minúscula, número y símbolo.';
            }
        }
        if (!isset($e['confirmar']) && !hash_equals($d['clave'], $d['confirmar'])) {
            $e['confirmar'] = 'Las contraseñas no coinciden.';
        }

        // Duplicados (también se revisan en el frontend, pero el servidor manda)
        if (!isset($e['usuario']) && self::existeUsuario($d['usuario'])) {
            $e['usuario'] = 'Ese nombre de usuario ya está registrado.';
        }
        if (!isset($e['correo']) && self::existeCorreo($d['correo'])) {
            $e['correo'] = 'Ese correo ya está registrado.';
        }

        $this->errores = $e;
        return $e === [];
    }

    public static function existeUsuario(string $usuario): bool
    {
        $st = Conexion::obtener()->prepare('SELECT 1 FROM usuarios WHERE usuario = ? LIMIT 1');
        $st->execute([$usuario]);
        return (bool) $st->fetchColumn();
    }

    public static function existeCorreo(string $correo): bool
    {
        $st = Conexion::obtener()->prepare('SELECT 1 FROM usuarios WHERE correo = ? LIMIT 1');
        $st->execute([$correo]);
        return (bool) $st->fetchColumn();
    }

    /**
     * Inserta el usuario y devuelve [id, secreto2FA].
     * Devuelve null si otro registro ganó la carrera por el mismo usuario/correo.
     */
    public function registrar(): ?array
    {
        $pdo = Conexion::obtener();
        $secreto = $this->autenticador->crearSecreto();

        try {
            $pdo->beginTransaction();
            $st = $pdo->prepare(
                'INSERT INTO usuarios (nombre, apellido, usuario, correo, password_hash, secreto_2fa)
                 VALUES (:nombre, :apellido, :usuario, :correo, :hash, :secreto)'
            );
            $st->execute([
                ':nombre'   => $this->datos['nombre'],
                ':apellido' => $this->datos['apellido'],
                ':usuario'  => $this->datos['usuario'],
                ':correo'   => $this->datos['correo'],
                ':hash'     => $this->hash->generar($this->datos['clave']),
                ':secreto'  => $secreto,
            ]);
            $id = (int) $pdo->lastInsertId();
            Bitacora::registrar($id, 'REGISTRO');
            $pdo->commit();
        } catch (PDOException $ex) {
            $pdo->rollBack();
            if ((int) ($ex->errorInfo[1] ?? 0) === 1062) { // entrada duplicada
                $this->errores['usuario'] = 'El usuario o el correo ya fue registrado.';
                return null;
            }
            throw $ex;
        }

        return ['id' => $id, 'secreto' => $secreto];
    }

    public function errores(): array
    {
        return $this->errores;
    }

    /** Datos para volver a llenar el formulario (sin contraseñas). */
    public function valoresPrevios(): array
    {
        $d = $this->datos;
        unset($d['clave'], $d['confirmar']);
        return $d;
    }

    public function dato(string $campo): string
    {
        return $this->datos[$campo] ?? '';
    }
}
