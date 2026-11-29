<?php

namespace App\Http\Controllers;

use App\Models\Actividad;
use App\Models\EventoSeguridad;
use App\Models\Usuario;
use App\Notifications\Aviso;
use App\Support\Respaldo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Tareas automáticas. Render gratis no tiene "cron", así que cron-job.org visita
 * /tareas/CLAVE cada hora (la clave está en la variable TAREAS_CLAVE de Render).
 * Cada tarea revisa si ya se hizo, así que no importa si se llama muchas veces.
 */
class TareasController extends Controller
{
    public function ejecutar(string $clave)
    {
        $correcta = (string) config('tampu.tareas_clave');
        abort_unless($correcta !== '' && hash_equals($correcta, $clave), 404);

        $ahora = now('America/Lima');
        $hecho = [];
        Cache::put('tareas:ultima', $ahora->toIso8601String(), now()->addDays(30));   // la página de salud lo revisa
        foreach (['alertasCuartos', 'recordatorios', 'cobros', 'resumenSemanal', 'respaldo'] as $tarea) {
            try {
                $hecho[$tarea] = $this->$tarea($ahora);
            } catch (\Throwable $e) {
                Log::error("Tarea $tarea falló: " . $e->getMessage());
                $hecho[$tarea] = 'error';
            }
        }

        return response()->json(['ok' => true, 'hora' => $ahora->format('Y-m-d H:i'), 'tareas' => $hecho]);
    }

    // cuartos nuevos que coinciden con las alertas guardadas (cada vez que se llama, entre 7 am y 10 pm)
    private function alertasCuartos(Carbon $ahora): string
    {
        if ($ahora->hour < 7 || $ahora->hour >= 22) {
            return 'de noche no se avisa';
        }
        $ultimo = (int) \App\Models\Habitacion::max('id');
        $enviados = 0;
        foreach (\App\Models\AlertaCuarto::with('usuario')->where('ultimo_id', '<', $ultimo)->get() as $alerta) {
            $u = $alerta->usuario;
            $nuevos = $alerta->aplicar(\App\Models\Habitacion::publicadas()->where('id', '>', $alerta->ultimo_id))->orderBy('precio')->take(6)->get();
            $alerta->update(['ultimo_id' => $ultimo]);
            if ($nuevos->isEmpty() || ! $u || $u->suspendido) {
                continue;
            }
            $lineas = $nuevos->map(fn ($h) => $h->titulo . ' — S/ ' . number_format((float) $h->precio, 0) . ' en ' . $h->distrito)->all();
            $lineas[] = 'Recuerda: no pagues ningún adelanto antes de visitar el cuarto.';
            Aviso::enviar($u,
                ($nuevos->count() === 1 ? 'Nuevo cuarto: ' . $nuevos->first()->titulo : $nuevos->count() . ' cuartos nuevos') . ' (' . $alerta->descripcion() . ')',
                $nuevos->count() === 1 ? route('habitaciones.show', $nuevos->first()) : $alerta->url(), 'bell-fill',
                ($nuevos->count() === 1 ? 'Publicaron un cuarto' : 'Publicaron ' . $nuevos->count() . ' cuartos') . ' como buscas',
                $lineas, 'Ver los cuartos');
            $alerta->update(['ultimo_aviso_at' => now(), 'avisos' => $alerta->avisos + 1]);
            $enviados++;
        }

        return "$enviados alertas";
    }

    // recordatorio del pago del cuarto: al inquilino un día antes y el mismo día; al arrendador si a los 3 días no hay recibo
    private function cobros(Carbon $ahora): string
    {
        if ($ahora->hour < 8) {
            return 'espera a las 8 am';
        }
        $enviados = 0;
        $mes = $ahora->format('Y-m');
        $solicitudes = \App\Models\Solicitud::with(['estudiante', 'habitacion.arrendador'])
            ->where('estado', 'aceptada')->whereNotNull('dia_pago')->get();
        foreach ($solicitudes as $s) {
            $u = $s->estudiante;
            $a = $s->habitacion?->arrendador;
            if (! $u || ! $a || $u->suspendido || $s->pagoDelMes()) {
                continue;
            }
            $vence = $ahora->copy()->startOfMonth()->addDays(min(28, $s->dia_pago) - 1)->startOfDay();
            $dias = (int) $ahora->copy()->startOfDay()->diffInDays($vence, false);   // 1 = mañana, 0 = hoy, -3 = hace 3 días
            $monto = $s->renta ? 'S/ ' . number_format((float) $s->renta, 0) : 'la renta';
            $nombre = explode(' ', $u->nombre)[0];

            if (in_array($dias, [0, 1], true) && Cache::add("cobro:$s->id:$mes:$dias", 1, now()->addDays(40))) {
                Aviso::enviar($u,
                    ($dias === 1 ? 'Mañana' : 'Hoy') . ' toca pagar ' . $monto . ' de «' . $s->habitacion->titulo . '». Pídele tu recibo a ' . explode(' ', $a->nombre)[0] . '.',
                    route('estudiante.panel'), 'cash-coin',
                    ($dias === 1 ? 'Mañana' : 'Hoy') . ' vence tu pago del cuarto',
                    ['Cuarto: ' . $s->habitacion->titulo, 'Monto: ' . $monto . ' (día ' . $s->dia_pago . ' de cada mes)', 'Cuando pagues, pide tu recibo: queda guardado en TAMPU con código QR.'],
                    'Ver mi panel');
                $enviados++;
            }
            if ($dias === -3 && Cache::add("cobro:$s->id:$mes:arr", 1, now()->addDays(40))) {
                Aviso::enviar($a,
                    'Aún no hay recibo de ' . $ahora->translatedFormat('F') . ' para ' . $nombre . ' (vencía el ' . $s->dia_pago . '). Si ya te pagó, regístralo.',
                    route('arrendador.recibos'), 'receipt',
                    'Pago pendiente de ' . $nombre,
                    ['Cuarto: ' . $s->habitacion->titulo, 'Monto: ' . $monto, 'Si ya te pagó, registra el recibo para que quede constancia. Si no, conversa con ' . $nombre . ' por el chat.'],
                    'Ir a mis recibos');
                $enviados++;
            }
        }

        return "$enviados avisos de pago";
    }

    // desde las 7 am: aviso de lo de hoy y mañana (exámenes, entregas y pagos), una vez por día
    private function recordatorios(Carbon $ahora): string
    {
        if ($ahora->hour < 7) {
            return 'espera a las 7 am';
        }
        $hoy = $ahora->copy()->startOfDay();
        $manana = $hoy->copy()->addDay();
        $enviados = 0;

        $porUsuario = Actividad::whereIn('tipo', ['examen', 'entrega', 'pago'])
            ->where('fecha', '<=', $manana->toDateString())
            ->with('usuario')->get()->groupBy('usuario_id');

        foreach ($porUsuario as $actividades) {
            $usuario = $actividades->first()->usuario;
            if (! $usuario || $usuario->suspendido || ! Cache::add('recordatorio:' . $usuario->id . ':' . $hoy->toDateString(), 1, now()->addDays(2))) {
                continue;
            }
            $lineas = [];
            foreach ($actividades as $a) {
                foreach ($a->fechasEntre($hoy, $manana->copy()->endOfDay()) as $dia) {
                    if ($a->repetir === 'no' && $a->hecha) {
                        continue;
                    }
                    $cuando = $dia->isSameDay($hoy) ? 'Hoy' : 'Mañana';
                    $lineas[] = "$cuando: " . (Actividad::TIPOS[$a->tipo][0] ?? '') . ' — ' . $a->titulo
                        . ($a->hora_inicio ? ' a las ' . substr($a->hora_inicio, 0, 5) : '')
                        . ($a->monto ? ' (S/ ' . number_format((float) $a->monto, 2) . ')' : '');
                }
            }
            if (! $lineas) {
                Cache::forget('recordatorio:' . $usuario->id . ':' . $hoy->toDateString());
                continue;
            }
            sort($lineas);
            $examenes = count(array_filter($lineas, fn ($l) => str_contains($l, 'Examen')));
            Aviso::enviar($usuario,
                count($lineas) === 1 ? $lineas[0] : 'Tienes ' . count($lineas) . ' pendientes para hoy y mañana',
                route('calendario'), 'calendar-check',
                $examenes ? '¡Se viene examen! Tus pendientes de hoy y mañana' : 'Tus pendientes de hoy y mañana',
                array_merge($lineas, ['Recuerda: Mi planificador te muestra también tus turnos libres para estudiar.']),
                'Abrir mi planificador');
            $enviados++;
        }

        return "$enviados avisos";
    }

    // domingo desde las 6 pm: cómo viene la semana
    private function resumenSemanal(Carbon $ahora): string
    {
        if (! $ahora->isSunday() || $ahora->hour < 18) {
            return 'solo domingos desde las 6 pm';
        }
        $desde = $ahora->copy()->addDay()->startOfDay();
        $hasta = $desde->copy()->addDays(6)->endOfDay();
        $enviados = 0;

        $estudiantes = Usuario::where('rol', 'estudiante')->where('suspendido', false)
            ->whereHas('actividades')->with('actividades')->get();
        foreach ($estudiantes as $u) {
            if (! Cache::add('resumen:' . $u->id . ':' . $desde->format('o-W'), 1, now()->addDays(8))) {
                continue;
            }
            $items = [];
            foreach ($u->actividades as $a) {
                foreach ($a->fechasEntre($desde, $hasta) as $dia) {
                    $items[] = [$dia->toDateString() . ($a->hora_inicio ?? ''), $a, $dia];
                }
            }
            if (! $items) {
                continue;
            }
            usort($items, fn ($x, $y) => $x[0] <=> $y[0]);
            $cuenta = collect($items)->countBy(fn ($i) => $i[1]->tipo);
            $pagos = collect($items)->filter(fn ($i) => $i[1]->tipo === 'pago')->sum(fn ($i) => (float) $i[1]->monto);

            $lineas = ['Así viene tu semana: ' . collect([
                $cuenta->get('examen') ? $cuenta['examen'] . ' examen' . ($cuenta['examen'] > 1 ? 'es' : '') : null,
                $cuenta->get('entrega') ? $cuenta['entrega'] . ' entrega' . ($cuenta['entrega'] > 1 ? 's' : '') : null,
                $pagos ? 'S/ ' . number_format($pagos, 2) . ' en pagos' : null,
                $cuenta->get('estudio') ? $cuenta['estudio'] . ' bloque' . ($cuenta['estudio'] > 1 ? 's' : '') . ' de estudio' : null,
            ])->filter()->implode(', ') . '.'];
            foreach (array_slice($items, 0, 12) as [, $a, $dia]) {
                $lineas[] = ucfirst($dia->translatedFormat('l j')) . ': ' . $a->titulo . ($a->hora_inicio ? ' (' . substr($a->hora_inicio, 0, 5) . ')' : '');
            }
            Aviso::enviar($u, 'Tu semana: ' . $lineas[0], route('calendario'), 'calendar-check', 'Tu plan de la semana', $lineas, 'Ver mi semana');
            $enviados++;
        }

        return "$enviados resúmenes";
    }

    // una copia de seguridad por día (desde las 3 am)
    private function respaldo(Carbon $ahora): string
    {
        if ($ahora->hour < 3) {
            return 'espera a las 3 am';
        }
        if (! Cache::add('respaldo:' . $ahora->toDateString(), 1, now()->addDays(2))) {
            return 'ya hecho hoy';
        }
        $ruta = Respaldo::crear('automática');
        EventoSeguridad::create(['tipo' => 'respaldo', 'detalle' => basename($ruta), 'ip' => request()->ip()]);

        return basename($ruta);
    }
}
