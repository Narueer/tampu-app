<?php

namespace App\Support;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * "¿Todo funciona?": revisa la base de datos, el correo, los archivos, las tareas automáticas,
 * las copias de seguridad, la configuración y que las páginas principales abran.
 * Lo usan la página Admin → Salud y el comando `php artisan tampu:revisar`.
 */
class Salud
{
    const PAGINAS = ['/' => 'Inicio', '/habitaciones' => 'Habitaciones', '/trabajos' => 'Trabajos', '/llegue-a-cusco' => 'Llegué a Cusco',
        '/bolsa' => 'Bolsa', '/me-alcanza' => '¿Me alcanza?', '/login' => 'Iniciar sesión', '/registro' => 'Registro', '/contacto' => 'Contacto'];

    /** @return array<int, array{grupo:string, nombre:string, estado:string, detalle:string}> estado: ok | aviso | falla */
    public static function revisar(bool $conPaginas = true): array
    {
        $r = [];
        $poner = function (string $grupo, string $nombre, callable $prueba) use (&$r) {
            $inicio = microtime(true);
            try {
                [$estado, $detalle] = $prueba();
            } catch (\Throwable $e) {
                [$estado, $detalle] = ['falla', Str::limit($e->getMessage(), 160)];
            }
            $r[] = compact('grupo', 'nombre', 'estado', 'detalle') + ['ms' => (int) round((microtime(true) - $inicio) * 1000)];
        };
        $produccion = app()->environment('production');

        // ---- base de datos
        $poner('Base de datos', 'Conexión', function () {
            DB::select('select 1');

            return ['ok', DB::connection()->getDriverName() . ' · ' . \App\Models\Usuario::count() . ' usuarios, ' . \App\Models\Habitacion::count() . ' cuartos'];
        });
        $poner('Base de datos', 'Migraciones al día', function () {
            Artisan::call('migrate:status', ['--pending' => true]);
            $salida = Artisan::output();
            $pend = stripos($salida, 'No pending') !== false ? 0 : preg_match_all('/\bPending\b/', $salida);

            return $pend ? ['falla', "$pend migraciones sin correr (se corren solas al reiniciar el servidor)"] : ['ok', 'Todas las tablas están creadas'];
        });

        // ---- correo
        $poner('Correo', 'Servicio de envío', function () {
            $m = config('mail.default');
            if (in_array($m, ['log', 'array'], true)) {
                return ['falla', "MAIL_MAILER=$m: los correos no salen, solo se guardan en el registro"];
            }
            if ($m === 'brevo' && ! config('mail.mailers.brevo.key')) {
                return ['falla', 'Falta BREVO_API_KEY'];
            }

            return ['ok', $m === 'brevo' ? 'Brevo (clave puesta)' : $m];
        });
        $poner('Correo', 'Remitente', fn () => filter_var(config('mail.from.address'), FILTER_VALIDATE_EMAIL)
            ? ['ok', config('mail.from.address')]
            : ['falla', 'MAIL_FROM_ADDRESS no es un correo válido']);
        $poner('Correo', 'Correo del equipo (reportes)', fn () => filter_var(config('tampu.correo'), FILTER_VALIDATE_EMAIL)
            ? ['ok', config('tampu.correo')]
            : ['aviso', 'CONTACTO_CORREO vacío: los reportes no llegan a tu correo']);

        // ---- archivos
        foreach (['fotos' => 'Fotos', 'documentos' => 'Documentos y respaldos'] as $disco => $nombre) {
            $poner('Archivos', $nombre, function () use ($disco, $produccion) {
                $ruta = 'salud/prueba-' . Str::random(6) . '.txt';
                Storage::disk($disco)->put($ruta, 'ok');
                $leido = Storage::disk($disco)->get($ruta);
                Storage::disk($disco)->delete($ruta);
                $driver = config("filesystems.disks.$disco.driver");
                if ($leido !== 'ok') {
                    return ['falla', 'Se guardó pero no se pudo leer'];
                }
                if ($produccion && $driver === 'local') {
                    return ['aviso', 'Se guardan en el servidor (Render los borra al reiniciar). Pon ARCHIVOS=supabase'];
                }

                return ['ok', ($driver === 'local' ? 'En el servidor' : 'En Supabase') . ': guardar, leer y borrar funcionan'];
            });
        }

        // ---- tareas automáticas y respaldos
        $poner('Automático', 'Tareas cada hora (cron-job.org)', function () {
            if (! config('tampu.tareas_clave')) {
                return ['falla', 'Falta TAREAS_CLAVE: no hay recordatorios, alertas ni copias automáticas'];
            }
            $ultima = Cache::get('tareas:ultima');
            if (! $ultima) {
                return ['aviso', 'Todavía no se ejecutaron desde que arrancó el servidor'];
            }
            $hace = \Illuminate\Support\Carbon::parse($ultima);

            return $hace->lt(now()->subHours(3))
                ? ['falla', 'La última vez fue ' . $hace->locale('es')->diffForHumans() . '. Revisa cron-job.org']
                : ['ok', 'Última vez ' . $hace->locale('es')->diffForHumans()];
        });
        $poner('Automático', 'Copia de seguridad', function () {
            $lista = Respaldo::lista();
            if (! $lista) {
                return ['aviso', 'Aún no hay ninguna. Crea una en Admin → Seguridad'];
            }
            preg_match('/(\d{4}-\d{2}-\d{2})[_-](\d{2})-?(\d{2})/', $lista[0]['nombre'], $m);
            $fecha = $m ? \Illuminate\Support\Carbon::parse("$m[1] $m[2]:$m[3]", 'America/Lima') : null;
            $texto = count($lista) . ' guardadas · la última ' . ($fecha ? ($fecha->isFuture() ? 'hoy' : $fecha->locale('es')->diffForHumans()) : $lista[0]['nombre']);

            return $fecha && $fecha->lt(now()->subDays(2)) ? ['aviso', $texto] : ['ok', $texto];
        });

        // ---- configuración
        $poner('Configuración', 'Modo depuración apagado', fn () => config('app.debug') && $produccion
            ? ['falla', 'APP_DEBUG=true en producción muestra errores internos a cualquiera']
            : ['ok', config('app.debug') ? 'Encendido (normal en tu computadora)' : 'Apagado']);
        $poner('Configuración', 'Dirección segura (https)', fn () => str_starts_with(config('app.url'), 'https://') || ! $produccion
            ? ['ok', config('app.url')]
            : ['aviso', 'APP_URL no empieza con https://: los enlaces de los correos podrían fallar']);
        $poner('Configuración', 'Avisos en el celular', fn () => Push::activo()
            ? ['ok', \App\Models\SuscripcionPush::count() . ' celulares suscritos']
            : ['aviso', 'Faltan VAPID_PUBLICA y VAPID_PRIVADA (genera con php artisan tampu:vapid)']);
        $poner('Configuración', 'Google (entrar con Google)', fn () => config('tampu.oauth.google.id')
            ? ['ok', 'Configurado'] : ['aviso', 'Sin GOOGLE_CLIENT_ID: el botón de Google no aparece']);

        // ---- páginas
        if ($conPaginas) {
            foreach (self::PAGINAS as $ruta => $nombre) {
                $poner('Páginas', $nombre, function () use ($ruta) {
                    $resp = Http::timeout(15)->withoutRedirecting()->withHeaders(['User-Agent' => 'TAMPU-salud'])->get(url($ruta));

                    return $resp->successful() ? ['ok', 'Abre bien (' . $resp->status() . ')'] : ['falla', 'Responde ' . $resp->status()];
                });
            }
        }

        return $r;
    }

    public static function resumen(array $r): array
    {
        $c = collect($r)->countBy('estado');

        return ['ok' => $c['ok'] ?? 0, 'aviso' => $c['aviso'] ?? 0, 'falla' => $c['falla'] ?? 0];
    }
}
