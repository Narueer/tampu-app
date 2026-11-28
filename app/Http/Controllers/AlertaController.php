<?php

namespace App\Http\Controllers;

use App\Models\AlertaCuarto;
use App\Models\Habitacion;
use Illuminate\Http\Request;

// "Avísame de cuartos nuevos": el estudiante guarda los filtros que está usando
class AlertaController extends Controller
{
    const MAXIMO = 5;

    public function guardar(Request $request)
    {
        $yo = $request->user();
        $filtros = array_filter($request->validate([
            'distrito' => ['nullable', 'string', 'max:40'],
            'precio_max' => ['nullable', 'numeric', 'min:0', 'max:20000'],
            'tipo' => ['nullable', 'in:' . implode(',', array_keys(Habitacion::TIPOS))],
            'cerca_de' => ['nullable', 'string', 'max:40'],
        ]), fn ($v) => $v !== null && $v !== '');

        $iguales = $yo->alertasCuartos->first(fn ($a) => $a->filtros == $filtros);
        if ($iguales) {
            return back()->with('ok', 'Ya tenías esta alerta: te avisaremos cuando aparezca un cuarto así.');
        }
        if ($yo->alertasCuartos()->count() >= self::MAXIMO) {
            return back()->with('error', 'Puedes tener hasta ' . self::MAXIMO . ' alertas. Borra alguna en "Mis favoritos".');
        }
        $alerta = $yo->alertasCuartos()->create(['filtros' => $filtros, 'ultimo_id' => (int) Habitacion::max('id')]);

        return back()->with('ok', '¡Listo! Te avisaremos por la campanita y por correo cuando publiquen: ' . $alerta->descripcion() . '.');
    }

    public function borrar(Request $request, AlertaCuarto $alerta)
    {
        abort_unless($alerta->usuario_id === $request->user()->id, 403);
        $alerta->delete();

        return back()->with('ok', 'Alerta eliminada.');
    }
}
