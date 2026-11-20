<?php
declare(strict_types=1);

namespace App;

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use PHPGangsta_GoogleAuthenticator;

/**
 * Segundo factor con Google Authenticator (TOTP, RFC 6238).
 * - crearSecreto(): clave compartida en Base32 que se guarda con el usuario.
 * - generarQr(): imagen QR con la URI otpauth:// que lee la app.
 * - verificarCodigo(): comprueba el código de 6 dígitos de la app.
 *
 * El QR se genera en el propio servidor (chillerlan/php-qrcode) porque la
 * función getQRCodeGoogleUrl() de la librería usa un servicio de Google
 * que ya no existe, y además enviaría el secreto a un tercero.
 */
final class Autenticador2FA
{
    private PHPGangsta_GoogleAuthenticator $ga;

    public function __construct(private string $emisor = 'Parcial 2FA UTP')
    {
        $this->ga = new PHPGangsta_GoogleAuthenticator();
    }

    public function crearSecreto(): string
    {
        return $this->ga->createSecret(32); // 32 caracteres Base32 = 160 bits
    }

    public function uri(string $cuenta, string $secreto): string
    {
        return sprintf(
            'otpauth://totp/%s:%s?secret=%s&issuer=%s&algorithm=SHA1&digits=6&period=30',
            rawurlencode($this->emisor),
            rawurlencode($cuenta),
            $secreto,
            rawurlencode($this->emisor)
        );
    }

    /** Devuelve el QR como data URI (SVG) listo para un <img src="...">. */
    public function generarQr(string $cuenta, string $secreto): string
    {
        $opciones = new QROptions([
            'outputBase64' => true,
            'eccLevel'     => \chillerlan\QRCode\Common\EccLevel::M,
            'addQuietzone' => true,
        ]);
        return (new QRCode($opciones))->render($this->uri($cuenta, $secreto));
    }

    /** Tolerancia de 1 intervalo (±30 s) por desfases de reloj. */
    public function verificarCodigo(string $secreto, string $codigo): bool
    {
        if (!preg_match('/^\d{6}$/', $codigo)) {
            return false;
        }
        return $this->ga->verifyCode($secreto, $codigo, 1);
    }
}
