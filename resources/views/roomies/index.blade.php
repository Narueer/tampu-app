@extends('layouts.app')

@section('titulo', 'Busca roomie')

@section('contenido')
    <main class="contenedor roomies">
        @include('partials.subnav')

        <div class="roomies-hero">
            <div>
                <span class="sobretitulo">Compartir sale más barato</span>
                <h1 class="titulo-pagina">Encuentra tu <em>roomie</em></h1>
                <p class="texto-suave">Estudiantes que buscan con quién compartir un cuarto o un depa. Solo los ven estudiantes con cuenta, y nunca mostramos tu celular: conversan por el chat de TAMPU.</p>
                @include('partials.video-guia', ['cual' => 'roomies', 'texto' => 'Cómo funciona (video)', 'clase' => 'btn btn-borde btn-chico'])
            </div>
            <div class="roomies-mio">
                @if ($mio)
                    @include('partials.avatar', ['u' => auth()->user()])
                    <div>
                        <b>Tu perfil está {{ $mio->activo ? 'visible' : 'oculto' }}</b>
                        <small>Hasta S/ {{ $mio->presupuesto }} · {{ implode(', ', array_slice($mio->distritos ?? [], 0, 3)) }}</small>
                    </div>
                    <a href="{{ route('roomies.perfil') }}" class="btn btn-borde btn-chico">Editar</a>
                    <form action="{{ route('roomies.pausar') }}" method="POST">@csrf<button class="btn-enlace">{{ $mio->activo ? 'Ocultar' : 'Mostrar' }}</button></form>
                @else
                    <i class="bi bi-person-plus"></i>
                    <div><b>Crea tu perfil de roomie</b><small>Así otros estudiantes te encuentran y ves qué tanto coinciden.</small></div>
                    <a href="{{ route('roomies.perfil') }}" class="btn btn-chico">Crear perfil</a>
                @endif
            </div>
        </div>

        <form class="barra-filtros filtros-roomie" method="GET">
            <select name="universidad" aria-label="Universidad">
                <option value="">Cualquier universidad o instituto</option>
                @foreach ($universidades as $clave => $nombre)<option value="{{ $clave }}" @selected(request('universidad') === $clave)>{{ $nombre }}</option>@endforeach
            </select>
            <select name="distrito" aria-label="Distrito">
                <option value="">Cualquier distrito</option>
                @foreach ($distritos as $d)<option @selected(request('distrito') === $d)>{{ $d }}</option>@endforeach
            </select>
            <select name="presupuesto" aria-label="Presupuesto">
                <option value="">Cualquier presupuesto</option>
                @foreach ([250, 350, 450, 600] as $p)<option value="{{ $p }}" @selected((int) request('presupuesto') === $p)>Hasta S/ {{ $p }}</option>@endforeach
            </select>
            <select name="busco" aria-label="Qué busca">
                <option value="">Todos</option>
                <option value="cuarto" @selected(request('busco') === 'cuarto')>Ya tienen cuarto</option>
                <option value="companero" @selected(request('busco') === 'companero')>Buscan juntos</option>
            </select>
            <button class="btn">Filtrar</button>
            @if (request()->query())<a href="{{ route('roomies.index') }}" class="limpiar-filtros">Limpiar</a>@endif
        </form>

        @if ($perfiles->isEmpty())
            <p class="vacio"><img src="{{ asset('img/3d/cuarto.webp') }}" alt="" class="ilustracion-vacia">Todavía no hay estudiantes con esos filtros. {{ $mio ? 'Te avisaremos cuando alguien te escriba.' : 'Crea tu perfil: quizás tú seas el primero que otros encuentren.' }}</p>
        @else
            <div class="roomies-lista">
                @foreach ($perfiles as $p)
                    @php($u = $p->usuario)
                    @php($partes = preg_split('/\s+/', trim($u->nombre)))
                    <article class="caja roomie">
                        @if ($p->afinidad !== null)
                            <span class="roomie-afinidad" style="--p: {{ $p->afinidad }}" title="Qué tanto coinciden en universidad, zona, presupuesto y forma de vivir">{{ $p->afinidad }}%<small>afinidad</small></span>
                        @endif
                        <div class="roomie-cab">
                            @include('partials.avatar', ['u' => $u, 'clase' => 'roomie-foto'])
                            <div>
                                <h2>{{ $partes[0] }}{{ isset($partes[1]) ? ' ' . mb_substr($partes[1], 0, 1) . '.' : '' }} @include('partials.insignia-uni', ['usuario' => $u])</h2>
                                <small>{{ $p->universidad ? ($universidades[$p->universidad] ?? $p->universidad) : 'Estudiante' }}@if ($u->procedencia) · de {{ \Illuminate\Support\Str::before($u->procedencia, ',') }}@endif</small>
                            </div>
                        </div>
                        <p class="roomie-busco"><i class="bi bi-{{ $p->busco === 'cuarto' ? 'house-check' : 'search-heart' }}"></i> {{ \App\Models\PerfilRoomie::BUSCO[$p->busco] ?? '' }}</p>
                        <div class="roomie-datos">
                            <span><i class="bi bi-cash-coin"></i> Hasta <b>S/ {{ $p->presupuesto }}</b> por su parte</span>
                            <span><i class="bi bi-geo-alt"></i> {{ implode(', ', $p->distritos ?? []) }}</span>
                            @if ($p->desde)<span><i class="bi bi-calendar-event"></i> Desde {{ $p->desde->translatedFormat('F Y') }}</span>@endif
                        </div>
                        @if ($p->estilo)
                            <ul class="roomie-estilo">
                                @foreach ($p->estilo as $e)
                                    @if (isset(\App\Models\PerfilRoomie::ESTILOS[$e]))
                                        <li class="{{ $mio && in_array($e, $mio->estilo ?? []) ? 'comun' : '' }}"><i class="bi bi-{{ \App\Models\PerfilRoomie::ESTILOS[$e][1] }}"></i> {{ \App\Models\PerfilRoomie::ESTILOS[$e][0] }}</li>
                                    @endif
                                @endforeach
                            </ul>
                        @endif
                        @if ($p->sobre_mi)<p class="roomie-sobre">«{{ $p->sobre_mi }}»</p>@endif
                        <form action="{{ route('roomies.escribir', $p) }}" method="POST" class="roomie-accion">
                            @csrf
                            <button class="btn btn-chico"><i class="bi bi-chat-dots"></i> Escribirle</button>
                            <small class="texto-suave">Actualizado {{ $p->updated_at->locale('es')->diffForHumans() }}</small>
                        </form>
                    </article>
                @endforeach
            </div>
        @endif

        <p class="roomies-consejo"><i class="bi bi-shield-check"></i> <b>Consejos:</b> conózcanse en un lugar público antes de decidir, visiten juntos el cuarto y pongan por escrito cómo dividen el alquiler y los servicios.</p>
    </main>
@endsection
