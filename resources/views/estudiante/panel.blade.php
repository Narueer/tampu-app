@extends('layouts.app')

@section('titulo', 'Mi panel')

@section('contenido')
    <main class="contenedor">
        @include('partials.subnav')

        @include('partials.bienvenida', [
            'subtitulo' => 'Aquí ves tus visitas, tus postulaciones y tu horario de clases.',
            'acciones' => [[route('habitaciones.index'), 'search', 'Buscar cuarto'], [route('trabajos.index', ['compatible' => 1]), 'briefcase', 'Trabajos compatibles']],
        ])

        @include('partials.kpis', ['kpis' => [
            ['house-door', $solicitudes->count(), 'Visitas solicitadas', 'terracota'],
            ['check2-circle', $solicitudes->where('estado', 'aceptada')->count(), 'Visitas aceptadas', 'verde'],
            ['person-workspace', $postulaciones->count(), 'Postulaciones', 'azul'],
            ['heart', auth()->user()->favoritos()->count(), 'Favoritos', 'rosa', route('estudiante.favoritos')],
        ]])

        {{-- pago del cuarto y guía de llegada --}}
        @php($conPago = $solicitudes->where('estado', 'aceptada')->whereNotNull('dia_pago'))
        @php($llegadaHechos = count(array_intersect(auth()->user()->llegada ?? [], \App\Support\Llegada::claves())))
        <div class="panel-tiras">
            @foreach ($conPago as $s)
                @php($pagado = $s->pagoDelMes())
                <div class="tira-pago {{ $pagado ? 'al-dia' : '' }}">
                    <i class="bi bi-{{ $pagado ? 'check-circle-fill' : 'cash-coin' }}"></i>
                    <span>@if ($pagado)<b>Pago de {{ now('America/Lima')->translatedFormat('F') }} listo</b> Recibo {{ $pagado->serie() }}@else<b>Tu pago: el {{ $s->dia_pago }} de cada mes</b> {{ $s->renta ? 'S/ ' . number_format((float) $s->renta, 0) . ' · ' : '' }}{{ $s->habitacion->titulo }}. Te avisamos un día antes.@endif</span>
                </div>
            @endforeach
            @if ($llegadaHechos < \App\Support\Llegada::total())
                <a href="{{ route('llegada') }}" class="tira-llegada">
                    <i class="bi bi-signpost-split"></i>
                    <span><b>Llegué a Cusco: {{ $llegadaHechos }} de {{ \App\Support\Llegada::total() }} listos</b> Tu lista de los primeros días (soroche, carné, buses, emergencias).</span>
                    <i class="bi bi-arrow-right"></i>
                </a>
            @endif
        </div>

        <div class="caja">
            <h2><i class="bi bi-calendar-week"></i> Mi horario de clases</h2>
            <p class="texto-suave">Marca los turnos en los que tienes clases. En Trabajos podrás ver solo las ofertas que no se cruzan con ellos.</p>
            <form action="{{ route('estudiante.horario') }}" method="POST">
                @csrf
                @include('partials.horario', ['marcados' => $marcados])
                <button type="submit" class="btn">Guardar horario</button>
                <a href="{{ route('trabajos.index', ['compatible' => 1]) }}" class="btn btn-borde">Ver trabajos compatibles</a>
                <a href="{{ route('calendario') }}" class="btn btn-borde"><i class="bi bi-calendar3"></i> Ver en el calendario</a>
            </form>
        </div>

        <div class="caja" id="misVisitas">
            <h2><i class="bi bi-house-door"></i> Mis solicitudes de visita</h2>
            @if ($solicitudes->isEmpty())
                <p class="vacio">Aún no solicitaste visitas. <a href="{{ route('habitaciones.index') }}">Busca una habitación</a>.</p>
            @else
                <div class="tabla-scroll">
                    <table class="tabla">
                        <tr>
                            <th>Habitación</th>
                            <th>Fecha de visita</th>
                            <th>Estado</th>
                            <th>Contacto</th>
                            <th>Opciones</th>
                        </tr>
                        @foreach ($solicitudes as $s)
                            <tr>
                                <td><a href="{{ route('habitaciones.show', $s->habitacion) }}">{{ $s->habitacion->titulo }}</a></td>
                                <td>{{ $s->fecha_visita->format('d/m/Y') }}</td>
                                <td>@include('partials.estado', ['estado' => $s->estado])</td>
                                <td>
                                    @if ($s->estado === 'aceptada')
                                        {{ $s->habitacion->arrendador->nombre }}: <b>{{ $s->habitacion->arrendador->celular }}</b>
                                    @else
                                        <span class="texto-suave">—</span>
                                    @endif
                                </td>
                                <td class="acciones">
                                    @if ($s->estado === 'aceptada')
                                        <a href="{{ route('constancia.visita', $s) }}" class="btn btn-borde btn-chico"><i class="bi bi-file-earmark-pdf"></i> Constancia</a>
                                        <a href="{{ route('contrato', $s) }}" class="btn btn-borde btn-chico"><i class="bi bi-file-earmark-text"></i> Contrato</a>
                                        @if ($s->fecha_visita->isPast() || $s->fecha_visita->isToday())
                                            <a href="{{ route('habitaciones.show', $s->habitacion) }}#resenas" class="btn btn-borde btn-chico"><i class="bi bi-star"></i> Reseña</a>
                                        @endif
                                        @if ($s->puedeConfirmar())
                                            {{-- ¿el cuarto era como en las fotos? --}}
                                            <form method="POST" action="{{ route('estudiante.confirmar', $s) }}" class="confirmar-visita">
                                                @csrf
                                                <span>¿Era como en las fotos?</span>
                                                <button name="coincide" value="si" class="btn btn-chico"><i class="bi bi-hand-thumbs-up"></i> Sí</button>
                                                <button name="coincide" value="no" class="btn btn-borde btn-chico" onclick="return confirm('Vamos a avisar al administrador para que revise esta publicación. ¿Continuar?')"><i class="bi bi-hand-thumbs-down"></i> No</button>
                                            </form>
                                        @elseif ($s->confirmacion)
                                            <span class="confirmado-{{ $s->confirmacion }}"><i class="bi bi-{{ $s->confirmacion === 'coincide' ? 'patch-check-fill' : 'flag-fill' }}"></i> {{ $s->confirmacion === 'coincide' ? 'Confirmaste la visita' : 'Reportado' }}</span>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </table>
                </div>
            @endif
        </div>

        @if ($recibos->isNotEmpty())
            <div class="caja" id="misRecibos">
                <h2><i class="bi bi-receipt"></i> Mis recibos de pago</h2>
                <p class="texto-suave">Cada recibo tiene un QR para comprobar que es auténtico. Guárdalos: son tu respaldo.</p>
                <ul class="lista-recibos">
                    @foreach ($recibos as $r)
                        <li class="{{ $r->anulado_at ? 'anulado' : '' }}">
                            <span class="lr-icono"><i class="bi bi-receipt"></i></span>
                            <span class="lr-texto"><b>{{ $r->concepto }}</b><small>{{ $r->habitacion->titulo }} · {{ $r->pagado_el->format('d/m/Y') }} · {{ \App\Models\Recibo::METODOS[$r->metodo] ?? '' }}{{ $r->anulado_at ? ' · ANULADO' : '' }}</small></span>
                            <b class="lr-monto">S/ {{ number_format((float) $r->monto, 2) }}</b>
                            <a href="{{ route('recibos.pdf', $r) }}" class="btn btn-borde btn-chico"><i class="bi bi-download"></i> PDF</a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="caja">
            <h2><i class="bi bi-briefcase"></i> Mis postulaciones</h2>
            @if ($postulaciones->isEmpty())
                <p class="vacio">Aún no postulaste a ningún trabajo. <a href="{{ route('trabajos.index') }}">Mira las ofertas</a>.</p>
            @else
                <div class="tabla-scroll">
                    <table class="tabla">
                        <tr>
                            <th>Oferta</th>
                            <th>Horario</th>
                            <th>Estado</th>
                            <th>Contacto</th>
                            <th>Opciones</th>
                        </tr>
                        @foreach ($postulaciones as $p)
                            <tr>
                                <td><b>{{ $p->trabajo->titulo }}</b><br><span class="texto-suave">{{ $p->trabajo->empresa }}</span></td>
                                <td>{{ $p->trabajo->horarioTexto() }}</td>
                                <td>@include('partials.estado', ['estado' => $p->estado])</td>
                                <td>
                                    @if ($p->estado === 'aceptada')
                                        {{ $p->trabajo->empleador->nombre }}: <b>{{ $p->trabajo->empleador->celular }}</b>
                                    @else
                                        <span class="texto-suave">—</span>
                                    @endif
                                </td>
                                <td class="acciones">
                                    @if ($p->estado === 'aceptada')
                                        <a href="{{ route('constancia.postulacion', $p) }}" class="btn btn-borde btn-chico"><i class="bi bi-file-earmark-pdf"></i> Constancia</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </table>
                </div>
            @endif
        </div>
    </main>
@endsection
