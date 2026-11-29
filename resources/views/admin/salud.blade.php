@extends('layouts.app')

@section('titulo', 'Salud del sistema')

@section('contenido')
    <main class="contenedor">
        @include('partials.subnav')

        <div class="salud-cabecera">
            <div>
                <h1 class="titulo-pagina">¿Todo funciona?</h1>
                <p class="texto-suave">Un solo botón revisa la base de datos, los correos, las fotos, las tareas automáticas, las copias de seguridad, la configuración de Render y que las páginas principales abran. Úsalo después de cada cambio que subas.</p>
            </div>
            <div class="salud-botones">
                <a href="{{ route('admin.salud', ['revisar' => 1]) }}" class="btn" data-cargando="Revisando…"><i class="bi bi-heart-pulse"></i> {{ $resultados ? 'Revisar otra vez' : 'Revisar ahora' }}</a>
                <form action="{{ route('admin.salud.aviso') }}" method="POST">
                    @csrf
                    <button class="btn btn-borde"><i class="bi bi-bell"></i> Mandarme un aviso de prueba</button>
                </form>
                <button type="button" class="btn btn-borde" data-activar-push hidden></button>
            </div>
        </div>

        @if ($resultados)
            <div class="salud-resumen {{ $resumen['falla'] ? 'mal' : ($resumen['aviso'] ? 'regular' : 'bien') }}">
                <i class="bi bi-{{ $resumen['falla'] ? 'x-octagon-fill' : ($resumen['aviso'] ? 'exclamation-triangle-fill' : 'check-circle-fill') }}"></i>
                <div>
                    <b>{{ $resumen['falla'] ? 'Hay ' . $resumen['falla'] . ($resumen['falla'] === 1 ? ' cosa que no funciona' : ' cosas que no funcionan') : ($resumen['aviso'] ? 'Funciona, con ' . $resumen['aviso'] . ' detalle' . ($resumen['aviso'] > 1 ? 's' : '') . ' por revisar' : '¡Todo funciona!') }}</b>
                    <span>{{ $resumen['ok'] }} bien · {{ $resumen['aviso'] }} avisos · {{ $resumen['falla'] }} fallas · revisado {{ now()->format('d/m H:i') }}</span>
                </div>
            </div>

            @foreach (collect($resultados)->groupBy('grupo') as $grupo => $filas)
                <section class="caja salud-grupo">
                    <h2>{{ $grupo }}</h2>
                    <ul>
                        @foreach ($filas as $f)
                            <li class="salud-{{ $f['estado'] }}">
                                <i class="bi bi-{{ ['ok' => 'check-circle-fill', 'aviso' => 'exclamation-triangle-fill', 'falla' => 'x-circle-fill'][$f['estado']] }}"></i>
                                <b>{{ $f['nombre'] }}</b>
                                <span>{{ $f['detalle'] }}</span>
                                <small>{{ $f['ms'] }} ms</small>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        @else
            <section class="caja salud-vacio">
                <i class="bi bi-clipboard2-pulse"></i>
                <p>Toca <b>Revisar ahora</b>. Tarda unos segundos porque abre las páginas una por una.</p>
                <p class="texto-suave">También puedes revisarlo desde la terminal con <code>php artisan tampu:revisar</code>.</p>
            </section>
        @endif
    </main>
@endsection
