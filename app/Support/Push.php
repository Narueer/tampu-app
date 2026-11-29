<?php

namespace App\Support;

use App\Models\Usuario;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Notificaciones en el celular aunque TAMPU esté cerrado (Web Push).
 * Se manda un "toque" sin contenido; el service worker (sw.js) pregunta a /avisos/ultimo qué decir.
 * Así no hace falta cifrar el mensaje y solo se necesita la firma VAPID (claves en VAPID_PUBLICA y VAPID_PRIVADA).
 */
class Push
{
    public static function activo(): bool
    {
        return config('tampu.vapid_publica') && config('tampu.vapid_privada');
    }

    public static function enviar(Usuario $usuario): int
    {
        if (! self::activo()) {
            return 0;
        }
        $enviados = 0;
        foreach ($usuario->suscripcionesPush as $s) {
            try {
                $r = Http::timeout(5)->withHeaders([
                    'Authorization' => 'vapid t=' . self::jwt($s->endpoint) . ', k=' . config('tampu.vapid_publica'),
                    'TTL' => '86400',
                    'Urgency' => 'normal',
                ])->withBody('', 'application/octet-stream')->post($s->endpoint);
                if (in_array($r->status(), [404, 410])) {
                    $s->delete();   // la persona desinstaló o quitó el permiso
                } elseif ($r->successful()) {
                    $enviados++;
                } else {
                    Log::info('Push rechazado (' . $r->status() . '): ' . $r->body());
                }
            } catch (\Throwable $e) {
                Log::info('Push no enviado: ' . $e->getMessage());
            }
        }

        return $enviados;
    }

    // token firmado con la clave privada (ES256), como pide el estándar VAPID
    public static function jwt(string $endpoint): string
    {
        $partes = parse_url($endpoint);
        $cabecera = self::b64(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
        $datos = self::b64(json_encode([
            'aud' => $partes['scheme'] . '://' . $partes['host'],
            'exp' => time() + 12 * 3600,
            'sub' => 'mailto:' . config('tampu.correo'),
        ]));
        $pem = base64_decode((string) config('tampu.vapid_privada'));
        openssl_sign($cabecera . '.' . $datos, $firmaDer, $pem, OPENSSL_ALGO_SHA256);

        return $cabecera . '.' . $datos . '.' . self::b64(self::derARaw($firmaDer));
    }

    // openssl da la firma en formato DER; VAPID la quiere como r||s (64 bytes)
    private static function derARaw(string $der): string
    {
        $pos = 2;
        $leer = function () use ($der, &$pos) {
            $largo = ord($der[$pos + 1]);
            $valor = substr($der, $pos + 2, $largo);
            $pos += 2 + $largo;

            return str_pad(ltrim($valor, "\x00"), 32, "\x00", STR_PAD_LEFT);
        };

        return $leer() . $leer();
    }

    public static function b64(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    // genera un par de claves nuevo (php artisan tampu:vapid)
    public static function generarClaves(): array
    {
        $clave = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        openssl_pkey_export($clave, $pem);
        $d = openssl_pkey_get_details($clave)['ec'];
        $publica = "\x04" . str_pad($d['x'], 32, "\x00", STR_PAD_LEFT) . str_pad($d['y'], 32, "\x00", STR_PAD_LEFT);

        return ['publica' => self::b64($publica), 'privada' => base64_encode($pem)];
    }
}
