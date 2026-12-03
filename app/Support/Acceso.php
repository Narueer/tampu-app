<?php

namespace App\Support;

use App\Models\EventoSeguridad;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// ultimo paso del login, sea con contraseña, Google o Microsoft
class Acceso
{
    public static function completar(Request $request, Usuario $usuario, bool $recordar = false, ?string $via = null)
    {
        // si tiene dos pasos, todavia no se abre la sesion: primero el codigo del celular
        if ($usuario->dos_pasos_activo) {
            $request->session()->put('dos_pasos', [
                'id' => $usuario->id,
                'recordar' => $recordar,
                'via' => $via,
                'hasta' => now()->addMinutes(5)->timestamp,
            ]);

            return redirect()->route('dos-pasos');
        }

        return self::entrar($request, $usuario, $recordar, $via);
    }

    public static function entrar(Request $request, Usuario $usuario, bool $recordar = false, ?string $via = null)
    {
        Auth::login($usuario, $recordar);
        $request->session()->regenerate();
        EventoSeguridad::registrar('login', $via, $usuario);

        return redirect()->intended(route('panel'));
    }

    public static function esInstitucional(?string $email): bool
    {
        $dominio = strtolower((string) config('tampu.dominio_institucional'));
        $suyo = strtolower(\Illuminate\Support\Str::after((string) $email, '@'));

        return $email && str_contains($email, '@') && ($suyo === $dominio || str_ends_with($suyo, '.' . $dominio));
    }

    // texto para mostrar: "termina en .edu.pe" o "@unsaac.edu.pe"
    public static function textoDominio(): string
    {
        $d = config('tampu.dominio_institucional');

        return $d === 'edu.pe' ? 'de tu universidad (termina en .edu.pe)' : '@' . $d;
    }
}
