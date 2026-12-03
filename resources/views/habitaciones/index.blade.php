@extends('layouts.app')

@section('titulo', request('distrito') ? 'Habitaciones en ' . request('distrito') . ', Cusco' : 'Habitaciones para estudiantes en Cusco')
@section('descripcion', 'Cuartos, habitaciones compartidas y minidepartamentos para estudiantes en ' . (request('distrito') ?: 'Cusco') . '. Arrendadores verificados, precios y mapa con la distancia a tu universidad.')

@push('estilos')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('contenido')
    @include('partials.banner', ['titulo' => 'Habitaciones para estudiantes', 'texto' => 'Cuartos verificados cerca de tu universidad. Filtra por distrito y precio, y mira dónde quedan en el mapa.', 'imagen' => 'img/cusco/plaza.jpg'])

    <main class="contenedor">

        <div class="con-filtros">
            <!-- filtros -->
            <form class="filtros" action="{{ route('habitaciones.index') }}" method="GET">
                <h3>Filtros</h3>
                <label for="distrito">Distrito</label>
                <select id="distrito" name="distrito" data-buscable data-titulo="Elige un distrito">
                    <option value="">Todos</option>
                    @foreach ($distritos as $d)
                        <option @selected(request('distrito') === $d)>{{ $d }}</option>
                    @endforeach
                </select>

                <label for="precioMax">Precio máximo (S/)</label>
                <input type="number" id="precioMax" name="precio_max" value="{{ request('precio_max') }}" placeholder="Ej: 400" min="0">

                <label for="desde">¿Para cuándo lo necesitas?</label>
                <input type="date" id="desde" name="desde" value="{{ request('desde') }}" min="{{ now()->toDateString() }}">

                <label for="tipo">Tipo</label>
                <select id="tipo" name="tipo">
                    <option value="">Todos</option>
                    @foreach (\App\Models\Habitacion::TIPOS as $valor => $texto)
                        <option value="{{ $valor }}" @selected(request('tipo') === $valor)>{{ $texto }}</option>
                    @endforeach
                </select>

                <label for="cerca">Cerca de</label>
                @php $cercaElegido = request('cerca_de'); $cercaConocido = isset(\App\Support\Lugares::UNIVERSIDADES[$cercaElegido]); @endphp
                <select id="cerca" name="cerca_de">
                    <option value="">Cualquiera</option>
                    @if ($cercaElegido && ! $cercaConocido)
                        <option value="{{ $cercaElegido }}" selected>{{ $cercaElegido }}</option>
                    @endif
                    @foreach (\App\Support\Lugares::porTipo() as $titulo => $lista)
                        <optgroup label="{{ $titulo }}">
                            @foreach ($lista as $clave => $u)
                                <option value="{{ $clave }}" @selected($cercaElegido === $clave)>{{ $u['nombre'] }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>

                <label for="orden">Ordenar por precio</label>
                <select id="orden" name="orden">
                    <option value="menor">Menor a mayor</option>
                    <option value="mayor" @selected(request('orden') === 'mayor')>Mayor a menor</option>
                </select>

                <button type="submit" class="btn">Filtrar</button>
                <a href="{{ route('habitaciones.index') }}" class="limpiar">Limpiar filtros</a>
            </form>

            <!-- lista -->
            <div class="resultados">
                <!-- chips para cambiar de distrito rapido -->
                <div class="chips-filtro" aria-label="Distritos">
                    <a href="{{ route('habitaciones.index', request()->except('distrito')) }}" class="{{ request('distrito') ? '' : 'activo' }}">Todos</a>
                    @foreach ($distritos as $d)
                        <a href="{{ route('habitaciones.index', array_merge(request()->except('distrito'), ['distrito' => $d])) }}" class="{{ request('distrito') === $d ? 'activo' : '' }}">{{ $d }}</a>
                    @endforeach
                </div>

                <p class="presu-aviso" id="presuAviso" data-calc="{{ route('calculadora') }}" hidden></p>

                {{-- guardar esta búsqueda como alerta --}}
                @auth
                    @if (auth()->user()->rol === 'estudiante')
                        <form class="alerta-busqueda" id="alertaBusqueda" action="{{ route('alertas.guardar') }}" method="POST">
                            @csrf
                            @foreach (['distrito', 'precio_max', 'tipo', 'cerca_de'] as $f)
                                @if (request()->filled($f))<input type="hidden" name="{{ $f }}" value="{{ request($f) }}">@endif
                            @endforeach
                            <i class="bi bi-bell"></i>
                            <span>¿No encuentras lo que buscas? Te avisamos cuando publiquen un cuarto con estos filtros.</span>
                            <button class="btn btn-chico">Avisarme de cuartos así</button>
                        </form>
                    @endif
                @else
                    <p class="alerta-busqueda"><i class="bi bi-bell"></i><span>¿No encuentras lo que buscas? <a href="{{ route('registro') }}">Crea tu cuenta</a> y te avisamos cuando publiquen un cuarto así.</span></p>
                @endauth
                <div class="barra-resultados">
                    <p id="total">{{ $habitaciones->total() }} habitación(es) encontrada(s)</p>
                    @include('partials.video-guia', ['cual' => 'comparar', 'texto' => 'Alertas y comparar (video)', 'clase' => 'btn-enlace'])
                    <div class="cambiar-vista" role="group" aria-label="Forma de ver">
                        <button type="button" data-vista="cuadricula" aria-label="Ver en cuadrícula" title="Cuadrícula"><i class="bi bi-grid"></i></button>
                        <button type="button" data-vista="lista" aria-label="Ver en lista" title="Lista"><i class="bi bi-list-ul"></i></button>
                    </div>
                </div>
                @if ($puntos->isNotEmpty())
                    <div id="mapa" class="mapa" data-puntos='@json($puntos)'></div>
                @endif
                <div class="tarjetas">
                    @forelse ($habitaciones as $h)
                        @include('partials.tarjeta-habitacion')
                    @empty
                        <p class="vacio"><img src="{{ asset('img/3d/cuarto.webp') }}?v={{ @filemtime(public_path('img/3d/cuarto.webp')) }}" alt="" class="ilustracion-vacia">No hay habitaciones con esos filtros. Prueba con otro distrito o un precio mayor.</p>
                    @endforelse
                </div>
                @include('partials.paginacion', ['p' => $habitaciones])
            </div>
        </div>
    </main>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="{{ asset('js/mapa.js') }}?v={{ filemtime(public_path('js/mapa.js')) }}"></script>
@endpush
