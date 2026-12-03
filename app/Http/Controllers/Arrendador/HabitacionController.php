<?php

namespace App\Http\Controllers\Arrendador;

use App\Http\Controllers\Controller;
use App\Http\Controllers\HabitacionController as Publico;
use App\Models\Habitacion;
use App\Models\Solicitud;
use App\Notifications\Aviso;
use App\Support\Archivos;
use Illuminate\Http\Request;

class HabitacionController extends Controller
{
    const MAX_GALERIA = 6;

    public function index(Request $request)
    {
        $habitaciones = $request->user()->habitaciones()->withCount('solicitudes')->withAvg('resenas', 'estrellas')->latest()->get();

        return view('arrendador.index', compact('habitaciones'));
    }

    public function create(Request $request)
    {
        $this->soloVerificado($request);

        return view('arrendador.form', ['habitacion' => new Habitacion(), 'distritos' => Publico::DISTRITOS]);
    }

    public function store(Request $request)
    {
        $this->soloVerificado($request);
        $datos = $this->validar($request);
        $datos['foto'] = $this->subirFoto($request);

        $habitacion = $request->user()->habitaciones()->create($datos);
        $this->guardarGaleria($request, $habitacion);

        return redirect()->route('arrendador.habitaciones.index')->with('ok', 'Habitación publicada.');
    }

    public function edit(Request $request, Habitacion $habitacion)
    {
        $this->esSuya($request, $habitacion);

        return view('arrendador.form', ['habitacion' => $habitacion, 'distritos' => Publico::DISTRITOS]);
    }

    public function update(Request $request, Habitacion $habitacion)
    {
        $this->esSuya($request, $habitacion);
        $datos = $this->validar($request, true);

        if ($request->hasFile('foto')) {
            $this->borrarFoto($habitacion);
            $datos['foto'] = $this->subirFoto($request);
        }

        $habitacion->update($datos);
        $this->guardarGaleria($request, $habitacion);

        return redirect()->route('arrendador.habitaciones.index')->with('ok', 'Habitación actualizada.');
    }

    public function destroy(Request $request, Habitacion $habitacion)
    {
        $this->esSuya($request, $habitacion);
        $this->borrarFoto($habitacion);
        foreach ($habitacion->fotos as $f) {
            Archivos::borrarFoto($f->ruta);
        }
        $habitacion->delete();

        return back()->with('ok', 'Habitación eliminada.');
    }

    public function solicitudes(Request $request)
    {
        $solicitudes = Solicitud::with(['habitacion', 'estudiante'])
            ->whereHas('habitacion', fn ($q) => $q->where('usuario_id', $request->user()->id))
            ->latest()->get();

        return view('arrendador.solicitudes', compact('solicitudes'));
    }

    public function responder(Request $request, Solicitud $solicitud)
    {
        abort_unless($solicitud->habitacion->usuario_id === $request->user()->id, 403);
        $request->validate(['estado' => 'required|in:aceptada,rechazada']);

        $solicitud->update(['estado' => $request->estado]);

        $texto = $request->estado === 'aceptada' ? 'aceptó' : 'rechazó';
        $acepto = $request->estado === 'aceptada';
        Aviso::enviar($solicitud->estudiante,
            $request->user()->nombre . ' ' . $texto . ' tu visita a "' . $solicitud->habitacion->titulo . '"',
            route('estudiante.panel'), 'house-door',
            $acepto ? '¡Aceptaron tu visita!' : 'Tu visita no fue aceptada',
            $acepto ? [
                $request->user()->nombre . ' aceptó tu visita a «' . $solicitud->habitacion->titulo . '» el ' . $solicitud->fecha_visita->format('d/m/Y') . '.',
                'Su celular es ' . $request->user()->celular . '. Escríbele para confirmar la hora.',
                'Recuerda: no pagues ningún adelanto antes de ver el cuarto.',
            ] : [
                $request->user()->nombre . ' no pudo aceptar tu visita a «' . $solicitud->habitacion->titulo . '».',
                'Hay más cuartos esperándote en TAMPU: prueba con otro del mismo distrito.',
            ], $acepto ? 'Ver mi visita' : 'Buscar otro cuarto');

        return back()->with('ok', 'Solicitud ' . $request->estado . '.');
    }

    // el arrendador pide que su cuarto salga primero; el administrador decide
    public function pedirDestacar(Request $request, Habitacion $habitacion)
    {
        abort_unless($habitacion->usuario_id === $request->user()->id, 403);
        if ($habitacion->destacado()) {
            return back()->with('ok', 'Tu cuarto ya está destacado hasta el ' . $habitacion->destacado_hasta->format('d/m') . '.');
        }
        \App\Support\CorreoAdmin::enviar('Piden destacar un cuarto', 'Destacar', [
            'Arrendador' => $request->user()->nombre . ' (' . $request->user()->email . ')',
            'Cuarto' => $habitacion->titulo,
            'Precio' => 'S/ ' . number_format((float) $habitacion->precio, 0) . ' · ' . $habitacion->distrito,
        ], 'Ábrelo y usa el botón «Destacar 30 días» si corresponde.', route('habitaciones.show', $habitacion), 'Ver el cuarto');

        return back()->with('ok', 'Listo, le avisamos al equipo de TAMPU. Te escribiremos cuando tu cuarto esté destacado.');
    }

    private function validar(Request $request, bool $editando = false): array
    {
        $datos = $request->validate([
            'titulo' => 'required|string|max:120',
            'descripcion' => 'required|string|max:1000',
            'distrito' => 'required|in:' . implode(',', Publico::DISTRITOS),
            'direccion' => 'required|string|max:150',
            'cerca_de' => 'nullable|string|max:80',
            'lat' => 'nullable|numeric|between:-14,-13',
            'lng' => 'nullable|numeric|between:-72.5,-71.5',
            'precio' => 'required|numeric|min:50|max:5000',
            'tipo' => 'required|in:' . implode(',', array_keys(Habitacion::TIPOS)),
            'servicios' => 'nullable|array',
            'estado' => 'required|in:disponible,ocupada',
            'foto' => ($editando ? 'nullable' : 'required') . '|image|mimes:jpg,jpeg,png,webp|max:2048',
            'metros' => 'nullable|integer|min:4|max:200',
            'piso' => 'nullable|integer|min:1|max:20',
            'bano' => 'nullable|in:propio,compartido',
            'garantia' => 'nullable|numeric|min:0|max:5000',
            'disponible_desde' => 'nullable|date|before:+1 year',
            'galeria' => 'nullable|array|max:' . self::MAX_GALERIA,
            'galeria.*' => 'image|mimes:jpg,jpeg,png,webp|max:2048',
            'quitar' => 'nullable|array',
        ], [
            'galeria.max' => 'Puedes subir hasta ' . self::MAX_GALERIA . ' fotos más.',
        ]);

        $datos['servicios'] = implode(', ', $request->input('servicios', []));
        // una fecha que ya pasó es lo mismo que "disponible ya"
        if (! empty($datos['disponible_desde']) && \Illuminate\Support\Carbon::parse($datos['disponible_desde'])->lte(today())) {
            $datos['disponible_desde'] = null;
        }
        unset($datos['foto'], $datos['galeria'], $datos['quitar']);

        return $datos;
    }

    // fotos extra: primero se quitan las marcadas y luego se suben las nuevas, sin pasar el maximo
    private function guardarGaleria(Request $request, Habitacion $habitacion): void
    {
        $quitar = $habitacion->fotos()->whereIn('id', $request->input('quitar', []))->get();
        foreach ($quitar as $f) {
            Archivos::borrarFoto($f->ruta);
            $f->delete();
        }

        $libres = self::MAX_GALERIA - $habitacion->fotos()->count();
        $orden = (int) $habitacion->fotos()->max('orden');
        foreach (array_slice($request->file('galeria', []), 0, max(0, $libres)) as $archivo) {
            $habitacion->fotos()->create([
                'ruta' => Archivos::guardarFoto($archivo, 'habitaciones'),
                'orden' => ++$orden,
            ]);
        }
    }

    // nombre aleatorio para la foto
    private function subirFoto(Request $request): string
    {
        return Archivos::guardarFoto($request->file('foto'), 'habitaciones');
    }

    private function borrarFoto(Habitacion $habitacion): void
    {
        Archivos::borrarFoto($habitacion->foto);
    }

    private function esSuya(Request $request, Habitacion $habitacion): void
    {
        abort_unless($habitacion->usuario_id === $request->user()->id, 403);
    }

    private function soloVerificado(Request $request): void
    {
        if (! $request->user()->esVerificado()) {
            // en vez de una página de error, vuelve al panel explicando qué falta
            throw new \Illuminate\Http\Exceptions\HttpResponseException(redirect()->route('arrendador.habitaciones.index')->with('error',
                $request->user()->verificacion === 'rechazado'
                    ? 'No pudimos verificar tu cuenta. Revisa tu correo o escríbenos desde Contacto para resolverlo.'
                    : 'Estamos revisando tu cuenta (normalmente en menos de 24 horas). Te avisaremos por correo apenas puedas publicar.'));
        }
    }

    // cuántas personas ven, guardan y piden visita a cada cuarto
    public function estadisticas(Request $request)
    {
        $yo = $request->user();
        $desde = now('America/Lima')->subDays(29)->startOfDay();
        $habitaciones = $yo->habitaciones()->withCount('fotos')->withAvg('resenas', 'estrellas')
            ->withCount(['solicitudes', 'solicitudes as aceptadas_count' => fn ($q) => $q->where('estado', 'aceptada'),
                'solicitudes as pendientes_count' => fn ($q) => $q->where('estado', 'pendiente')])
            ->latest()->get();
        $ids = $habitaciones->pluck('id');

        $vistas = \Illuminate\Support\Facades\DB::table('habitacion_vistas')->whereIn('habitacion_id', $ids)->where('fecha', '>=', $desde->toDateString())
            ->get()->groupBy('habitacion_id');
        $totales = \Illuminate\Support\Facades\DB::table('habitacion_vistas')->whereIn('habitacion_id', $ids)
            ->selectRaw('habitacion_id, SUM(vistas) as total')->groupBy('habitacion_id')->pluck('total', 'habitacion_id');
        $favoritos = \Illuminate\Support\Facades\DB::table('favoritos')->whereIn('habitacion_id', $ids)
            ->selectRaw('habitacion_id, COUNT(*) as total')->groupBy('habitacion_id')->pluck('total', 'habitacion_id');
        // precio promedio de cuartos parecidos (mismo distrito y tipo), para comparar
        $promedios = Habitacion::publicadas()->selectRaw('distrito, tipo, AVG(precio) as promedio, COUNT(*) as n')->groupBy('distrito', 'tipo')->get()
            ->keyBy(fn ($r) => $r->distrito . '|' . $r->tipo);

        $dias = collect(range(0, 29))->map(fn ($i) => $desde->copy()->addDays($i)->toDateString());
        $filas = $habitaciones->map(function ($h) use ($vistas, $totales, $favoritos, $promedios, $dias) {
            $porDia = collect($vistas->get($h->id, []))->pluck('vistas', 'fecha');
            $serie = $dias->map(fn ($d) => (int) ($porDia[$d] ?? 0))->all();
            $mes = array_sum($serie);
            $prom = $promedios[$h->distrito . '|' . $h->tipo] ?? null;
            $consejos = [];
            if ($h->fotos_count < 3) {
                $consejos[] = ['bi-images', 'Sube al menos 4 fotos: los cuartos con más fotos reciben más visitas.'];
            }
            if ($mes >= 20 && $h->solicitudes_count === 0) {
                $consejos[] = ['bi-cash-coin', 'Muchas personas lo ven pero nadie pide visita: revisa el precio o la descripción.'];
            }
            if ($prom && $prom->n >= 3 && $h->precio > $prom->promedio * 1.2) {
                $consejos[] = ['bi-graph-up-arrow', 'Está S/ ' . number_format($h->precio - $prom->promedio, 0) . ' sobre el promedio de cuartos parecidos en ' . $h->distrito . '.'];
            }
            if ($h->pendientes_count > 0) {
                $consejos[] = ['bi-hourglass-split', 'Tienes ' . $h->pendientes_count . ' ' . ($h->pendientes_count === 1 ? 'solicitud' : 'solicitudes') . ' sin responder: contestar rápido da confianza.'];
            }

            return (object) [
                'h' => $h, 'serie' => $serie, 'mes' => $mes, 'total' => (int) ($totales[$h->id] ?? 0),
                'favoritos' => (int) ($favoritos[$h->id] ?? 0), 'conversion' => $mes ? round($h->solicitudes_count / max($mes, 1) * 100) : 0,
                'promedio' => $prom && $prom->n >= 2 ? (float) $prom->promedio : null, 'consejos' => $consejos,
            ];
        });

        $resumen = [
            'vistas' => $filas->sum('mes'),
            'favoritos' => $filas->sum('favoritos'),
            'solicitudes' => $habitaciones->sum('solicitudes_count'),
            'aceptadas' => $habitaciones->sum('aceptadas_count'),
        ];

        return view('arrendador.estadisticas', compact('filas', 'resumen', 'dias'));
    }
}
