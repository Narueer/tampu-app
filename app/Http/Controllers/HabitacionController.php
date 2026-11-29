<?php

namespace App\Http\Controllers;

use App\Models\Habitacion;
use Illuminate\Http\Request;

class HabitacionController extends Controller
{
    const DISTRITOS = ['Cusco', 'Wanchaq', 'Santiago', 'San Sebastián', 'San Jerónimo', 'Saylla'];

    // filtros
    public function index(Request $request)
    {
        $consulta = Habitacion::publicadas()->with('arrendador')->withAvg('resenas', 'estrellas')->withCount('fotos')->withCount('resenas')
            ->withCount(['solicitudes as confirmadas_count' => fn ($q) => $q->where('confirmacion', 'coincide')]);

        if ($request->filled('distrito')) {
            $consulta->where('distrito', $request->distrito);
        }
        if ($request->filled('precio_max')) {
            $consulta->where('precio', '<=', (float) $request->precio_max);
        }
        if ($request->filled('tipo')) {
            $consulta->where('tipo', $request->tipo);
        }
        // ¿para cuándo lo necesita? (los que se liberan antes de esa fecha también sirven)
        if ($request->filled('desde') && ($fecha = rescue(fn () => \Illuminate\Support\Carbon::parse($request->desde), null, false))) {
            $consulta->where(fn ($q) => $q->whereNull('disponible_desde')->orWhereDate('disponible_desde', '<=', $fecha));
        }
        if ($request->filled('cerca_de')) {
            \App\Support\Lugares::filtrar($consulta, $request->cerca_de);
        }

        $orden = $request->orden === 'mayor' ? 'desc' : 'asc';

        // el mapa muestra todos los resultados, pero solo con las columnas que usa
        $paraMapa = (clone $consulta)->setEagerLoads([])->select('habitaciones.id', 'titulo', 'precio', 'lat', 'lng', 'tipo')
            ->whereNotNull('lat')->get();

        // la lista se muestra de 12 en 12 (paginacion)
        $habitaciones = $consulta
            ->orderByRaw('case when destacado_hasta is not null and destacado_hasta > ? then 0 else 1 end', [now()])   // destacados primero
            ->orderBy('precio', $orden)->orderBy('habitaciones.id')->paginate(12)->withQueryString();

        // datos para el mapa
        $puntos = $paraMapa->map(fn ($h) => $h->puntoMapa())->values();

        return view('habitaciones.index', [
            'habitaciones' => $habitaciones,
            'distritos' => self::DISTRITOS,
            'puntos' => $puntos,
            'favoritos' => $this->idsFavoritos(),
        ]);
    }

    public function show(Habitacion $habitacion)
    {
        abort_unless($habitacion->arrendador->esVerificado(), 404);

        $habitacion->load('resenas.estudiante', 'fotos');
        $usuario = auth()->user();
        $this->contarVista($habitacion, $usuario);
        $yaSolicito = false;
        $puedeResenar = false;
        $miResena = null;

        if ($usuario && $usuario->rol === 'estudiante') {
            $yaSolicito = $habitacion->solicitudes()
                ->where('usuario_id', $usuario->id)
                ->where('estado', 'pendiente')->exists();

            $puedeResenar = $habitacion->solicitudes()
                ->where('usuario_id', $usuario->id)
                ->where('estado', 'aceptada')
                ->whereDate('fecha_visita', '<=', now())->exists();

            $miResena = $habitacion->resenas->firstWhere('usuario_id', $usuario->id);
        }

        $idsFavoritos = $this->idsFavoritos();
        $esFavorito = in_array($habitacion->id, $idsFavoritos);

        // primero las del mismo distrito, luego las de precio parecido
        $similares = Habitacion::publicadas()->withAvg('resenas', 'estrellas')->withCount('fotos')
            ->withCount(['solicitudes as confirmadas_count' => fn ($q) => $q->where('confirmacion', 'coincide')])
            ->where('id', '!=', $habitacion->id)
            ->orderByRaw('case when distrito = ? then 0 else 1 end', [$habitacion->distrito])
            ->orderByRaw('abs(precio - ?)', [$habitacion->precio])
            ->take(6)->get();

        return view('habitaciones.show', compact('habitacion', 'yaSolicito', 'puedeResenar', 'miResena', 'esFavorito', 'similares', 'idsFavoritos'));
    }

    private function idsFavoritos(): array
    {
        $usuario = auth()->user();
        if (! $usuario || $usuario->rol !== 'estudiante') {
            return [];
        }

        return $usuario->favoritos()->pluck('habitaciones.id')->all();
    }

    // una vista por persona y por día (no cuenta al dueño)
    private function contarVista(Habitacion $habitacion, $usuario): void
    {
        if ($usuario && $usuario->id === $habitacion->usuario_id) {
            return;
        }
        $clave = 'visto-' . $habitacion->id . '-' . now()->toDateString();
        if (session()->has($clave) || preg_match('/bot|crawl|spider|preview/i', (string) request()->userAgent())) {
            return;
        }
        session()->put($clave, 1);
        $hoy = now('America/Lima')->toDateString();
        try {
            $filas = \Illuminate\Support\Facades\DB::table('habitacion_vistas')->where('habitacion_id', $habitacion->id)->where('fecha', $hoy)->increment('vistas');
            if (! $filas) {
                \Illuminate\Support\Facades\DB::table('habitacion_vistas')->insertOrIgnore(['habitacion_id' => $habitacion->id, 'fecha' => $hoy, 'vistas' => 1]);
            }
        } catch (\Throwable $e) {
            report($e);   // las estadísticas nunca deben romper la página
        }
    }

    // comparar 2 o 3 cuartos lado a lado
    public function comparar(Request $request)
    {
        $ids = collect(explode(',', (string) $request->query('ids')))->map(fn ($i) => (int) $i)->filter()->unique()->take(3);
        $cuartos = Habitacion::publicadas()->with('arrendador', 'fotos')->withAvg('resenas', 'estrellas')->withCount('resenas')
            ->withCount(['solicitudes as confirmadas_count' => fn ($q) => $q->where('confirmacion', 'coincide')])
            ->whereIn('id', $ids)->get()->sortBy(fn ($h) => $ids->search($h->id))->values();

        // servicios de todos, para hacer la tabla de ✓ y ✗
        $servicios = $cuartos->flatMap(fn ($h) => $h->listaServicios())->unique()->values();
        $minPrecio = $cuartos->min('precio');
        $maxEstrellas = $cuartos->max('resenas_avg_estrellas');

        return view('habitaciones.comparar', compact('cuartos', 'servicios', 'minPrecio', 'maxEstrellas'));
    }
}
