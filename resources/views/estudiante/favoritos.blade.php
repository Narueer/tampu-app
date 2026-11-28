@extends('layouts.app')

@section('titulo', 'Mis favoritos')

@section('contenido')
    <main class="contenedor">
        @include('partials.subnav')

        <h1 class="titulo-pagina">Mis favoritos</h1>

        {{-- alertas de cuartos nuevos --}}
        <section class="caja alertas-caja">
            <div class="alertas-cab">
                <span class="alertas-icono"><i class="bi bi-bell"></i></span>
                <div>
                    <h2>Alertas de cuartos nuevos</h2>
                    <p class="texto-suave">Te avisamos por la campanita y por correo apenas publiquen un cuarto como el que buscas.</p>
                </div>
                <a href="{{ route('habitaciones.index') }}" class="btn btn-borde btn-chico"><i class="bi bi-plus-lg"></i> Nueva alerta</a>
            </div>
            @if ($alertas->isEmpty())
                <p class="vacio-chico">No tienes alertas. En <a href="{{ route('habitaciones.index') }}">Habitaciones</a>, elige los filtros que quieras y toca <b>«Avisarme de cuartos así»</b>.</p>
            @else
                <ul class="alertas-lista">
                    @foreach ($alertas as $a)
                        <li>
                            <i class="bi bi-bell-fill"></i>
                            <a href="{{ $a->url() }}"><b>{{ $a->descripcion() }}</b><small>{{ $a->avisos ? $a->avisos . ' ' . ($a->avisos === 1 ? 'aviso enviado' : 'avisos enviados') . ($a->ultimo_aviso_at ? ' · último ' . $a->ultimo_aviso_at->locale('es')->diffForHumans() : '') : 'Activa desde ' . $a->created_at->format('d/m/Y') }}</small></a>
                            <form action="{{ route('alertas.borrar', $a) }}" method="POST">
                                @csrf @method('DELETE')
                                <button class="btn-icono" aria-label="Borrar alerta"><i class="bi bi-x-lg"></i></button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <h2 class="subtitulo-seccion">Cuartos guardados</h2>

        <div class="tarjetas">
            @forelse ($habitaciones as $h)
                @include('partials.tarjeta-habitacion', ['favoritos' => [$h->id]])
            @empty
                <p class="vacio"><img src="{{ asset('img/3d/cuarto.webp') }}?v={{ @filemtime(public_path('img/3d/cuarto.webp')) }}" alt="" class="ilustracion-vacia">No guardaste habitaciones todavía. Toca el corazón en una habitación para guardarla.</p>
            @endforelse
        </div>
    </main>
@endsection
