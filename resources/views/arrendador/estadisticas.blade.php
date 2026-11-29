@extends('layouts.app')

@section('titulo', 'Estadísticas de mis cuartos')

@section('contenido')
    <main class="contenedor">
        @include('partials.subnav')

        <h1 class="titulo-pagina">Cómo les va a tus <em>cuartos</em></h1>
        <p class="texto-suave">Últimos 30 días. Las vistas cuentan a cada persona una vez por día; las tuyas no se cuentan.</p>
        @include('partials.video-guia', ['cual' => 'recibos', 'texto' => 'Ver en video', 'clase' => 'btn btn-borde btn-chico'])

        <div class="est-kpis">
            <div class="caja"><i class="bi bi-eye"></i><b>{{ number_format($resumen['vistas']) }}</b><span>vistas</span></div>
            <div class="caja"><i class="bi bi-heart"></i><b>{{ $resumen['favoritos'] }}</b><span>guardaron tus cuartos</span></div>
            <div class="caja"><i class="bi bi-envelope-paper"></i><b>{{ $resumen['solicitudes'] }}</b><span>pidieron visita</span></div>
            <div class="caja"><i class="bi bi-house-check"></i><b>{{ $resumen['aceptadas'] }}</b><span>visitas aceptadas</span></div>
        </div>

        @forelse ($filas as $f)
            @php($max = max(1, max($f->serie)))
            <article class="caja est-cuarto">
                <div class="est-cab">
                    <img src="{{ $f->h->fotoUrl() }}" alt="">
                    <div>
                        <h2><a href="{{ route('habitaciones.show', $f->h) }}">{{ $f->h->titulo }}</a></h2>
                        <small>{{ $f->h->distrito }} · S/ {{ number_format($f->h->precio, 0) }}{{ $f->promedio ? ' · cuartos parecidos: S/ ' . number_format($f->promedio, 0) . ' en promedio' : '' }}</small>
                    </div>
                    @include('partials.estado', ['estado' => $f->h->estado])
                </div>

                <div class="est-cuerpo">
                    <div class="est-numeros">
                        <div><b>{{ $f->mes }}</b><span>vistas (30 días)</span></div>
                        <div><b>{{ $f->favoritos }}</b><span>favoritos</span></div>
                        <div><b>{{ $f->h->solicitudes_count }}</b><span>solicitudes</span></div>
                        <div><b>{{ $f->mes ? $f->conversion . '%' : '—' }}</b><span>de las vistas pidieron visita</span></div>
                    </div>
                    {{-- vistas por día, en barritas --}}
                    <svg class="est-grafico" viewBox="0 0 300 70" preserveAspectRatio="none" role="img" aria-label="Vistas por día en los últimos 30 días">
                        @foreach ($f->serie as $i => $v)
                            @php($alto = $v ? max(3, $v / $max * 60) : 1.5)
                            <rect x="{{ $i * 10 + 1 }}" y="{{ 66 - $alto }}" width="8" height="{{ $alto }}" rx="2" fill="{{ $i === 29 ? '#965c57' : '#879484' }}"><title>{{ \Illuminate\Support\Carbon::parse($dias[$i])->format('d/m') }}: {{ $v }} {{ $v === 1 ? 'vista' : 'vistas' }}</title></rect>
                        @endforeach
                        <line x1="0" y1="67" x2="300" y2="67" stroke="#d8d8d1" />
                    </svg>
                    <div class="est-ejes"><span>hace 30 días</span><span>hoy</span></div>
                </div>

                @if ($f->consejos)
                    <ul class="est-consejos">
                        @foreach ($f->consejos as [$icono, $texto])<li><i class="bi {{ $icono }}"></i> {{ $texto }}</li>@endforeach
                    </ul>
                @endif
            </article>
        @empty
            <p class="vacio">Publica tu primer cuarto para ver aquí cuántas personas lo visitan.</p>
        @endforelse
    </main>
@endsection
