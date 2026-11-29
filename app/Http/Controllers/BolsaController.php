<?php

namespace App\Http\Controllers;

use App\Models\Articulo;
use App\Models\Conversacion;
use App\Support\Archivos;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// bolsa de cosas usadas: estudiantes que se van venden o regalan a los que llegan
class BolsaController extends Controller
{
    const MAXIMO = 15;

    public function index(Request $request)
    {
        $articulos = Articulo::with('usuario')->where('vendido', false)
            ->whereHas('usuario', fn ($q) => $q->where('suspendido', false))
            ->when($request->filled('categoria'), fn ($q) => $q->where('categoria', $request->categoria))
            ->when($request->filled('distrito'), fn ($q) => $q->where('distrito', $request->distrito))
            ->when($request->boolean('gratis'), fn ($q) => $q->where('precio', '<=', 0))
            ->when($request->filled('buscar'), fn ($q) => $q->whereLike('titulo', '%' . trim($request->buscar) . '%'))
            ->latest()->paginate(18)->withQueryString();
        $mios = $request->user() ? $request->user()->articulos()->latest()->get() : collect();

        return view('bolsa.index', ['articulos' => $articulos, 'mios' => $mios, 'distritos' => HabitacionController::DISTRITOS]);
    }

    public function crear()
    {
        return view('bolsa.form', ['articulo' => new Articulo(['estado' => 'bueno', 'categoria' => 'muebles']), 'distritos' => HabitacionController::DISTRITOS]);
    }

    public function guardar(Request $request)
    {
        $yo = $request->user();
        if ($yo->articulos()->where('vendido', false)->count() >= self::MAXIMO) {
            return back()->withInput()->with('error', 'Puedes tener hasta ' . self::MAXIMO . ' cosas publicadas a la vez. Marca como vendidas las que ya entregaste.');
        }
        $datos = $this->validar($request);
        if ($request->hasFile('foto')) {
            $datos['foto'] = Archivos::guardarFoto($request->file('foto'), 'bolsa');
        }
        $yo->articulos()->create($datos);

        return redirect()->route('bolsa.index')->with('ok', '¡Publicado! Los interesados te escribirán por el chat de TAMPU.');
    }

    public function editar(Request $request, Articulo $articulo)
    {
        $this->esMio($request, $articulo);

        return view('bolsa.form', ['articulo' => $articulo, 'distritos' => HabitacionController::DISTRITOS]);
    }

    public function actualizar(Request $request, Articulo $articulo)
    {
        $this->esMio($request, $articulo);
        $datos = $this->validar($request, true);
        if ($request->hasFile('foto')) {
            Archivos::borrarFoto($articulo->foto);
            $datos['foto'] = Archivos::guardarFoto($request->file('foto'), 'bolsa');
        }
        $articulo->update($datos);

        return redirect()->route('bolsa.index')->with('ok', 'Cambios guardados.');
    }

    public function vendido(Request $request, Articulo $articulo)
    {
        $this->esMio($request, $articulo);
        $articulo->update(['vendido' => ! $articulo->vendido]);

        return back()->with('ok', $articulo->vendido ? '¡Bien! Ya no aparece en la bolsa.' : 'Vuelve a estar publicado.');
    }

    public function borrar(Request $request, Articulo $articulo)
    {
        abort_unless($articulo->usuario_id === $request->user()->id || $request->user()->rol === 'admin', 403);
        Archivos::borrarFoto($articulo->foto);
        $articulo->delete();

        return back()->with('ok', 'Publicación eliminada.');
    }

    // abrir chat con quien publicó
    public function escribir(Request $request, Articulo $articulo)
    {
        $yo = $request->user();
        abort_if($articulo->vendido || $articulo->usuario_id === $yo->id, 404);
        $otro = $articulo->usuario_id;
        $conversacion = Conversacion::de($yo)
            ->where(fn ($q) => $q->where('usuario_a_id', $otro)->orWhere('usuario_b_id', $otro))
            ->whereNull('habitacion_id')->whereNull('trabajo_id')->first()
            ?? Conversacion::create(['usuario_a_id' => $yo->id, 'usuario_b_id' => $otro]);
        $articulo->usuario->notify(new \App\Notifications\Aviso(
            explode(' ', $yo->nombre)[0] . ' está interesado en tu «' . $articulo->titulo . '»', route('mensajes.ver', $conversacion), 'bag-heart'));

        return redirect()->route('mensajes.ver', $conversacion)->with('borrador', 'Hola, ¿todavía tienes «' . $articulo->titulo . '»?');
    }

    private function validar(Request $request, bool $editando = false): array
    {
        $datos = $request->validate([
            'titulo' => ['required', 'string', 'max:80'],
            'categoria' => ['required', Rule::in(array_keys(Articulo::CATEGORIAS))],
            'regalo' => ['nullable', 'boolean'],
            'precio' => ['nullable', 'numeric', 'min:0', 'max:5000'],
            'estado' => ['required', Rule::in(array_keys(Articulo::ESTADOS))],
            'distrito' => ['required', Rule::in(HabitacionController::DISTRITOS)],
            'descripcion' => ['nullable', 'string', 'max:500'],
            'foto' => [$editando ? 'nullable' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ], ['titulo.required' => 'Ponle un nombre (por ejemplo: Colchón de 1.5 plazas).']);
        $datos['precio'] = $request->boolean('regalo') ? 0 : (float) ($datos['precio'] ?? 0);
        unset($datos['regalo'], $datos['foto']);

        return $datos;
    }

    private function esMio(Request $request, Articulo $articulo): void
    {
        abort_unless($articulo->usuario_id === $request->user()->id, 403);
    }
}
