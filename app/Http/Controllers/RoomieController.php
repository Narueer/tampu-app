<?php

namespace App\Http\Controllers;

use App\Models\Conversacion;
use App\Models\PerfilRoomie;
use App\Models\Usuario;
use App\Support\Lugares;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// buscar compañero de cuarto entre estudiantes
class RoomieController extends Controller
{
    public function index(Request $request)
    {
        $yo = $request->user();
        $mio = $yo->perfilRoomie;
        $perfiles = PerfilRoomie::with('usuario')->where('activo', true)->where('usuario_id', '!=', $yo->id)
            ->whereHas('usuario', fn ($q) => $q->where('suspendido', false)->where('rol', 'estudiante'))
            ->when($request->filled('universidad'), fn ($q) => $q->where('universidad', $request->universidad))
            ->when($request->filled('presupuesto'), fn ($q) => $q->where('presupuesto', '<=', (int) $request->presupuesto))
            ->when($request->filled('busco'), fn ($q) => $q->where('busco', $request->busco))
            ->get()
            ->when($request->filled('distrito'), fn ($c) => $c->filter(fn ($p) => in_array($request->distrito, $p->distritos ?? [])))
            ->map(function ($p) use ($mio) {
                $p->afinidad = $mio ? $mio->afinidad($p) : null;

                return $p;
            })
            ->sortByDesc(fn ($p) => [$p->afinidad ?? 0, $p->updated_at->timestamp])
            ->values();

        return view('roomies.index', [
            'perfiles' => $perfiles,
            'mio' => $mio,
            'universidades' => self::universidades(),
            'distritos' => HabitacionController::DISTRITOS,
        ]);
    }

    public function editar(Request $request)
    {
        return view('roomies.perfil', [
            'perfil' => $request->user()->perfilRoomie ?? new PerfilRoomie(['presupuesto' => 300, 'distritos' => [], 'estilo' => [], 'busco' => 'companero', 'activo' => true]),
            'universidades' => self::universidades(),
            'distritos' => HabitacionController::DISTRITOS,
        ]);
    }

    public function guardar(Request $request)
    {
        if (preg_match('/^\d{4}-\d{2}$/', (string) $request->desde)) {
            $request->merge(['desde' => $request->desde . '-01']);   // el campo "mes" manda 2026-12
        }
        $datos = $request->validate([
            'universidad' => ['nullable', Rule::in(array_keys(self::universidades()))],
            'presupuesto' => ['required', 'integer', 'min:50', 'max:3000'],
            'distritos' => ['required', 'array', 'min:1', 'max:6'],
            'distritos.*' => [Rule::in(HabitacionController::DISTRITOS)],
            'desde' => ['nullable', 'date'],
            'busco' => ['required', Rule::in(array_keys(PerfilRoomie::BUSCO))],
            'estilo' => ['nullable', 'array', 'max:6'],
            'estilo.*' => [Rule::in(array_keys(PerfilRoomie::ESTILOS))],
            'sobre_mi' => ['nullable', 'string', 'max:300'],
        ], [
            'distritos.required' => 'Elige al menos un distrito donde te gustaría vivir.',
            'estilo.max' => 'Elige hasta 6 cosas que te describan.',
        ]);
        $datos['estilo'] = $datos['estilo'] ?? [];
        $datos['activo'] = true;
        $request->user()->perfilRoomie()->updateOrCreate([], $datos);

        return redirect()->route('roomies.index')->with('ok', 'Tu perfil de roomie está publicado. Solo lo ven otros estudiantes con sesión iniciada.');
    }

    public function pausar(Request $request)
    {
        $perfil = $request->user()->perfilRoomie;
        abort_unless($perfil, 404);
        $perfil->update(['activo' => ! $perfil->activo]);

        return back()->with('ok', $perfil->activo ? 'Tu perfil vuelve a estar visible.' : 'Tu perfil está oculto. Nadie lo verá hasta que lo actives.');
    }

    // abrir chat con otro estudiante que también busca roomie
    public function escribir(Request $request, PerfilRoomie $perfil)
    {
        $yo = $request->user();
        abort_unless($perfil->activo && $perfil->usuario_id !== $yo->id, 404);
        if (! $yo->perfilRoomie) {
            return redirect()->route('roomies.perfil')->with('error', 'Primero crea tu perfil de roomie: así la otra persona también puede conocerte.');
        }
        $otro = $perfil->usuario_id;
        $conversacion = Conversacion::de($yo)
            ->where(fn ($q) => $q->where('usuario_a_id', $otro)->orWhere('usuario_b_id', $otro))
            ->whereNull('habitacion_id')->whereNull('trabajo_id')->first()
            ?? Conversacion::create(['usuario_a_id' => $yo->id, 'usuario_b_id' => $otro]);

        if (! $conversacion->mensajes()->exists()) {
            $perfil->usuario->notify(new \App\Notifications\Aviso(
                explode(' ', $yo->nombre)[0] . ' vio tu perfil de roomie y quiere conversar',
                route('mensajes.ver', $conversacion), 'people'));
        }

        return redirect()->route('mensajes.ver', $conversacion);
    }

    public static function universidades(): array
    {
        return collect(Lugares::UNIVERSIDADES)->map(fn ($u) => $u['nombre'])->all();
    }
}
