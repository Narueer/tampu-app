@extends('layouts.app')

@section('titulo', 'Comparar cuartos')

@php($unis = ['UNSAAC', 'U. Andina', 'U. Continental'])

@section('contenido')
    <main class="contenedor comparar">
        <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('habitaciones.index') }}" class="acceso-volver"><i class="bi bi-arrow-left"></i> Volver</a>
        <span class="sobretitulo">Lado a lado</span>
        <h1 class="titulo-pagina">Comparar <em>cuartos</em></h1>

        @if ($cuartos->count() < 2)
            <p class="vacio">Elige al menos 2 cuartos con el botón <b>«Comparar»</b> en <a href="{{ route('habitaciones.index') }}">Habitaciones</a>.</p>
        @else
            <p class="texto-suave">Marcamos con <span class="mejor-muestra">verde</span> lo mejor de cada fila.</p>
            <div class="tabla-scroll">
                <table class="comparar-tabla" style="--cols: {{ $cuartos->count() }}">
                    <thead>
                        <tr>
                            <th></th>
                            @foreach ($cuartos as $h)
                                <th>
                                    <a href="{{ route('habitaciones.show', $h) }}" class="cmp-foto"><img src="{{ $h->fotoUrl() }}" alt=""></a>
                                    <a href="{{ route('habitaciones.show', $h) }}" class="cmp-titulo">{{ $h->titulo }}</a>
                                    <button type="button" class="btn-enlace cmp-quitar" data-quitar="{{ $h->id }}" onclick="setTimeout(function(){location.href='{{ route('habitaciones.comparar') }}?ids={{ $cuartos->pluck('id')->reject(fn ($i) => $i === $h->id)->implode(',') }}'},50)">Quitar</button>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        <tr><th>Precio al mes</th>
                            @foreach ($cuartos as $h)<td class="{{ (float) $h->precio === (float) $minPrecio ? 'mejor' : '' }}"><b class="cmp-precio">S/ {{ number_format($h->precio, 0) }}</b>@if ((float) $h->precio !== (float) $minPrecio)<small>+S/ {{ number_format($h->precio - $minPrecio, 0) }}</small>@endif</td>@endforeach
                        </tr>
                        <tr><th>Tipo</th>@foreach ($cuartos as $h)<td><i class="bi bi-{{ $h->icono() }}"></i> {{ $h->tipoTexto() }}</td>@endforeach</tr>
                        <tr><th>Distrito</th>@foreach ($cuartos as $h)<td>{{ $h->distrito }}@if ($h->cerca_de)<small>cerca de {{ $h->cerca_de }}</small>@endif</td>@endforeach</tr>
                        <tr><th>Tamaño</th>
                            @php($maxM = $cuartos->max('metros'))
                            @foreach ($cuartos as $h)<td class="{{ $h->metros && $h->metros == $maxM ? 'mejor' : '' }}">{{ $h->metros ? $h->metros . ' m²' : '—' }}</td>@endforeach
                        </tr>
                        <tr><th>Baño</th>@foreach ($cuartos as $h)<td class="{{ $h->bano === 'propio' ? 'mejor' : '' }}">{{ $h->bano ? ucfirst($h->bano) : '—' }}</td>@endforeach</tr>
                        <tr><th>Piso</th>@foreach ($cuartos as $h)<td>{{ $h->piso ? $h->piso . '.°' : '—' }}</td>@endforeach</tr>
                        <tr><th>Garantía</th>
                            @php($minG = $cuartos->min(fn ($h) => (float) ($h->garantia ?? 0)))
                            @foreach ($cuartos as $h)<td class="{{ (float) ($h->garantia ?? 0) === (float) $minG ? 'mejor' : '' }}">{{ $h->garantia ? 'S/ ' . number_format($h->garantia, 0) : 'Sin garantía' }}</td>@endforeach
                        </tr>
                        <tr><th>Calificación</th>
                            @foreach ($cuartos as $h)
                                <td class="{{ $h->resenas_avg_estrellas && $h->resenas_avg_estrellas == $maxEstrellas ? 'mejor' : '' }}">
                                    @if ($h->resenas_avg_estrellas)@include('partials.estrellas', ['n' => $h->resenas_avg_estrellas]) <small>{{ number_format($h->resenas_avg_estrellas, 1) }} · {{ $h->resenas_count }} {{ $h->resenas_count === 1 ? 'reseña' : 'reseñas' }}</small>@else<span class="texto-suave">Sin reseñas</span>@endif
                                </td>
                            @endforeach
                        </tr>
                        <tr><th>Visitado y confirmado</th>@foreach ($cuartos as $h)<td class="{{ $h->confirmadas_count ? 'mejor' : '' }}">{!! $h->confirmadas_count ? '<i class="bi bi-patch-check-fill"></i> ' . $h->confirmadas_count . ' ' . ($h->confirmadas_count === 1 ? 'estudiante' : 'estudiantes') : '—' !!}</td>@endforeach</tr>
                        <tr class="cmp-grupo"><th colspan="{{ $cuartos->count() + 1 }}">¿Cuánto tardas a tu universidad?</th></tr>
                        @foreach ($unis as $u)
                            @php($dist = $cuartos->map(fn ($h) => collect($h->distancias())->firstWhere('clave', $u)))
                            @php($minMin = $dist->filter()->min('minutos'))
                            <tr><th>{{ \App\Support\Lugares::UNIVERSIDADES[$u]['nombre'] ?? $u }}</th>
                                @foreach ($dist as $d)<td class="{{ $d && $d['minutos'] == $minMin ? 'mejor' : '' }}">{{ $d ? $d['minutos'] . ' min ' . $d['modo'] . ' · ' . $d['km'] . ' km' : '—' }}</td>@endforeach
                            </tr>
                        @endforeach
                        <tr class="cmp-grupo"><th colspan="{{ $cuartos->count() + 1 }}">Servicios</th></tr>
                        @foreach ($servicios as $s)
                            <tr><th><i class="bi bi-{{ \App\Models\Habitacion::iconoServicio($s) }}"></i> {{ $s }}</th>
                                @foreach ($cuartos as $h)<td class="cmp-si-no">{!! in_array($s, $h->listaServicios()) ? '<i class="bi bi-check-circle-fill si" aria-label="Sí"></i>' : '<i class="bi bi-dash-circle no" aria-label="No"></i>' !!}</td>@endforeach
                            </tr>
                        @endforeach
                        <tr><th></th>@foreach ($cuartos as $h)<td><a href="{{ route('habitaciones.show', $h) }}" class="btn btn-chico">Ver y pedir visita</a></td>@endforeach</tr>
                    </tbody>
                </table>
            </div>
        @endif
    </main>
@endsection
