@extends('layouts.app')

@section('titulo', 'Bolsa de cosas usadas para estudiantes')
@section('descripcion', 'Colchones, escritorios, termas, libros y ropa de abrigo de estudiantes que se van de Cusco. Compra barato o recibe gratis.')

@section('contenido')
    <main class="contenedor bolsa">
        <div class="bolsa-hero">
            <div>
                <span class="sobretitulo">De estudiante a estudiante</span>
                <h1 class="titulo-pagina">Bolsa de cosas <em>usadas</em></h1>
                <p class="texto-suave">Los que terminan la carrera o se mudan dejan su colchón, su escritorio o sus libros a los que recién llegan. Barato o gratis, y conversan por el chat de TAMPU.</p>
            </div>
            @auth
                <a href="{{ route('bolsa.crear') }}" class="btn"><i class="bi bi-plus-lg"></i> Publicar algo</a>
            @else
                <a href="{{ route('login') }}" class="btn btn-borde">Inicia sesión para publicar</a>
            @endauth
        </div>

        <nav class="bolsa-categorias" aria-label="Categorías">
            <a href="{{ route('bolsa.index', request()->except('categoria', 'page')) }}" class="{{ request('categoria') ? '' : 'activo' }}"><i class="bi bi-grid"></i> Todo</a>
            @foreach (\App\Models\Articulo::CATEGORIAS as $c => [$nombre, $icono])
                <a href="{{ route('bolsa.index', ['categoria' => $c] + request()->except('categoria', 'page')) }}" class="{{ request('categoria') === $c ? 'activo' : '' }}"><i class="bi bi-{{ $icono }}"></i> {{ $nombre }}</a>
            @endforeach
        </nav>

        <form class="barra-filtros" method="GET">
            @if (request('categoria'))<input type="hidden" name="categoria" value="{{ request('categoria') }}">@endif
            <input type="search" name="buscar" value="{{ request('buscar') }}" placeholder="¿Qué buscas? (colchón, terma…)" aria-label="Buscar">
            <select name="distrito" aria-label="Distrito">
                <option value="">Cualquier distrito</option>
                @foreach ($distritos as $d)<option @selected(request('distrito') === $d)>{{ $d }}</option>@endforeach
            </select>
            <label class="check-linea"><input type="checkbox" name="gratis" value="1" @checked(request()->boolean('gratis'))> Solo regalos</label>
            <button class="btn">Buscar</button>
            @if (request()->except('page'))<a href="{{ route('bolsa.index') }}" class="limpiar-filtros">Limpiar</a>@endif
        </form>

        @if ($mios->isNotEmpty())
            <details class="caja bolsa-mios" @if (session('ok')) open @endif>
                <summary><i class="bi bi-person-badge"></i> Lo que publicaste ({{ $mios->where('vendido', false)->count() }} activas)</summary>
                <ul>
                    @foreach ($mios as $a)
                        <li class="{{ $a->vendido ? 'vendido' : '' }}">
                            <b>{{ $a->titulo }}</b>
                            <span>{{ $a->gratis() ? 'Regalo' : 'S/ ' . number_format((float) $a->precio, 0) }}{{ $a->vendido ? ' · entregado' : '' }}</span>
                            <a href="{{ route('bolsa.editar', $a) }}" class="btn-enlace">Editar</a>
                            <form action="{{ route('bolsa.vendido', $a) }}" method="POST">@csrf @method('PATCH')<button class="btn-enlace">{{ $a->vendido ? 'Volver a publicar' : 'Ya lo entregué' }}</button></form>
                            <form action="{{ route('bolsa.borrar', $a) }}" method="POST">@csrf @method('DELETE')<button class="btn-enlace peligro">Borrar</button></form>
                        </li>
                    @endforeach
                </ul>
            </details>
        @endif

        @if ($articulos->isEmpty())
            <p class="vacio"><img src="{{ asset('img/3d/cuarto.webp') }}" alt="" class="ilustracion-vacia">Todavía no hay cosas {{ request()->except('page') ? 'con esos filtros' : 'publicadas' }}. ¿Te vas de Cusco o te sobra algo? Publícalo y ayuda a alguien que recién llega.</p>
        @else
            <div class="bolsa-lista">
                @foreach ($articulos as $a)
                    @php([$catNombre, $catIcono] = \App\Models\Articulo::CATEGORIAS[$a->categoria] ?? ['Otros', 'box-seam'])
                    <article class="bolsa-item">
                        <div class="bolsa-foto">
                            @if ($a->fotoUrl())
                                <img src="{{ $a->fotoUrl() }}" alt="{{ $a->titulo }}" loading="lazy">
                            @else
                                <span class="bolsa-sin-foto"><i class="bi bi-{{ $catIcono }}"></i></span>
                            @endif
                            <span class="bolsa-precio {{ $a->gratis() ? 'gratis' : '' }}">{{ $a->gratis() ? '¡Gratis!' : 'S/ ' . number_format((float) $a->precio, 0) }}</span>
                        </div>
                        <div class="bolsa-info">
                            <small class="bolsa-cat"><i class="bi bi-{{ $catIcono }}"></i> {{ $catNombre }} · {{ \App\Models\Articulo::ESTADOS[$a->estado] ?? '' }}</small>
                            <h2>{{ $a->titulo }}</h2>
                            @if ($a->descripcion)<p>{{ \Illuminate\Support\Str::limit($a->descripcion, 110) }}</p>@endif
                            <p class="bolsa-quien">
                                @include('partials.avatar', ['u' => $a->usuario])
                                <span>{{ explode(' ', $a->usuario->nombre)[0] }} · <i class="bi bi-geo-alt"></i> {{ $a->distrito }} · {{ $a->created_at->locale('es')->diffForHumans() }}</span>
                            </p>
                            @auth
                                @if (auth()->id() === $a->usuario_id)
                                    <a href="{{ route('bolsa.editar', $a) }}" class="btn btn-borde btn-chico btn-ancho">Editar</a>
                                @else
                                    <form action="{{ route('bolsa.escribir', $a) }}" method="POST">
                                        @csrf
                                        <button class="btn btn-chico btn-ancho"><i class="bi bi-chat-dots"></i> Me interesa</button>
                                    </form>
                                    @if (auth()->user()->rol === 'admin')
                                        <form action="{{ route('bolsa.borrar', $a) }}" method="POST" class="bolsa-admin">@csrf @method('DELETE')<button class="btn-enlace peligro"><i class="bi bi-trash"></i> Quitar (admin)</button></form>
                                    @endif
                                @endif
                            @else
                                <a href="{{ route('login') }}" class="btn btn-borde btn-chico btn-ancho">Inicia sesión para escribir</a>
                            @endauth
                        </div>
                    </article>
                @endforeach
            </div>
            {{ $articulos->links() }}
        @endif

        <p class="aviso bolsa-aviso"><i class="bi bi-shield-check"></i> Para entregar o recoger, quedan en un lugar público (la puerta de la universidad, una plaza) y de día. No pagues por adelantado sin ver el artículo.</p>
    </main>
@endsection
