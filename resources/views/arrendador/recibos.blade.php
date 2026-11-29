@extends('layouts.app')

@section('titulo', 'Inquilinos y recibos')

@section('contenido')
    <main class="contenedor">
        @include('partials.subnav')

        <div class="cabecera-panel">
            <div>
                <h1 class="titulo-pagina">Inquilinos y <em>recibos</em></h1>
                <p class="texto-suave">Registra cada pago y el estudiante recibe al instante su recibo en PDF con QR. Así los dos tienen respaldo.</p>
                @include('partials.video-guia', ['cual' => 'recibos', 'texto' => 'Ver en video', 'clase' => 'btn btn-borde btn-chico'])
            </div>
            <div class="recibos-total"><small>Cobrado este mes</small><b>S/ {{ number_format((float) $esteMes, 2) }}</b></div>
        </div>

        <h2 class="subtitulo-seccion">Tus inquilinos</h2>
        @if ($inquilinos->isEmpty())
            <p class="vacio">Cuando aceptes una visita, el estudiante aparecerá aquí para registrar sus pagos y generar el contrato.</p>
        @else
            <div class="inquilinos">
                @foreach ($inquilinos as $s)
                    <article class="caja inquilino">
                        <div class="inquilino-cab">
                            @include('partials.avatar', ['u' => $s->estudiante])
                            <div>
                                <b>{{ $s->estudiante->nombre }}</b>
                                <small>{{ $s->habitacion->titulo }}</small>
                            </div>
                        </div>
                        {{-- ¿pagó este mes? --}}
                        @if ($s->pagado)
                            <p class="cobro-estado al-dia"><i class="bi bi-check-circle-fill"></i> Pagó {{ now('America/Lima')->translatedFormat('F') }} (recibo {{ $s->pagado->serie() }})</p>
                        @elseif ($s->dia_pago)
                            @php($vence = now('America/Lima')->startOfMonth()->addDays($s->dia_pago - 1))
                            <p class="cobro-estado {{ $vence->isPast() ? 'atrasado' : 'pendiente' }}"><i class="bi bi-{{ $vence->isPast() ? 'exclamation-circle-fill' : 'clock' }}"></i>
                                {{ $vence->isPast() ? 'Sin recibo de ' . now('America/Lima')->translatedFormat('F') . ' (vencía el ' . $s->dia_pago . ')' : 'Paga el ' . $s->dia_pago . ($s->renta ? ' · S/ ' . number_format((float) $s->renta, 0) : '') }}</p>
                        @else
                            <p class="cobro-estado sin-dato"><i class="bi bi-calendar-plus"></i> Pon el día de pago para recordárselo</p>
                        @endif
                        <div class="inquilino-acciones">
                            <a href="{{ route('contrato', $s) }}" class="btn btn-borde btn-chico"><i class="bi bi-file-earmark-text"></i> Contrato</a>
                            <details class="registrar-pago">
                                <summary class="btn btn-borde btn-chico"><i class="bi bi-calendar-check"></i> Día de pago</summary>
                                <form action="{{ route('arrendador.recibos.cobro', $s) }}" method="POST">
                                    @csrf @method('PATCH')
                                    <p class="ayuda-chica">Un día antes y el mismo día le recordamos el pago a {{ explode(' ', $s->estudiante->nombre)[0] }}. Si no hay recibo, a ti te avisamos 3 días después.</p>
                                    <div class="fila-dos">
                                        <label>Día del mes
                                            <select name="dia_pago"><option value="">Sin recordatorio</option>@for ($d = 1; $d <= 28; $d++)<option value="{{ $d }}" @selected($s->dia_pago == $d)>{{ $d }}</option>@endfor</select>
                                        </label>
                                        <label>Renta (S/)<input type="number" name="renta" step="0.5" min="1" value="{{ $s->renta ? (float) $s->renta : (float) $s->habitacion->precio }}"></label>
                                    </div>
                                    <button class="btn btn-chico">Guardar</button>
                                </form>
                            </details>
                            <details class="registrar-pago">
                                <summary class="btn btn-borde btn-chico"><i class="bi bi-star"></i> {{ $s->resenaInquilino ? 'Tu reseña (' . $s->resenaInquilino->estrellas . '★)' : 'Calificar' }}</summary>
                                <form action="{{ route('arrendador.recibos.calificar', $s) }}" method="POST">
                                    @csrf
                                    @php($r = $s->resenaInquilino)
                                    <p class="ayuda-chica">¿Cómo es {{ explode(' ', $s->estudiante->nombre)[0] }} como inquilino? Otros arrendadores verán el promedio, no tu nombre.</p>
                                    <div class="estrellas-elegir" role="radiogroup" aria-label="Estrellas">
                                        @for ($e = 5; $e >= 1; $e--)
                                            <input type="radio" name="estrellas" id="e{{ $s->id }}-{{ $e }}" value="{{ $e }}" @checked(($r->estrellas ?? 5) == $e) required><label for="e{{ $s->id }}-{{ $e }}" title="{{ $e }} estrellas"><i class="bi bi-star-fill"></i></label>
                                        @endfor
                                    </div>
                                    <label class="check-linea"><input type="checkbox" name="puntual" value="1" @checked($r->puntual ?? true)> Paga puntual</label>
                                    <label class="check-linea"><input type="checkbox" name="cuidadoso" value="1" @checked($r->cuidadoso ?? true)> Cuida el cuarto</label>
                                    <label class="check-linea"><input type="checkbox" name="respetuoso" value="1" @checked($r->respetuoso ?? true)> Buen vecino (respeta horarios y reglas)</label>
                                    <label>Comentario <small>(opcional)</small><input name="comentario" maxlength="300" value="{{ $r->comentario ?? '' }}"></label>
                                    <button class="btn btn-chico">Guardar reseña</button>
                                </form>
                            </details>
                            <details class="registrar-pago">
                                <summary class="btn btn-chico"><i class="bi bi-receipt"></i> Registrar pago</summary>
                                <form action="{{ route('arrendador.recibos.guardar', $s) }}" method="POST">
                                    @csrf
                                    <div class="fila-dos">
                                        <label>Monto (S/)<input type="number" name="monto" step="0.5" min="1" required value="{{ (float) $s->habitacion->precio }}"></label>
                                        <label>Fecha de pago<input type="date" name="pagado_el" required value="{{ now('America/Lima')->toDateString() }}" max="{{ now('America/Lima')->toDateString() }}"></label>
                                    </div>
                                    <label>Concepto<input name="concepto" maxlength="120" required value="Alquiler de {{ now('America/Lima')->translatedFormat('F Y') }}"></label>
                                    <label>¿Cómo pagó?
                                        <select name="metodo">
                                            @foreach (\App\Models\Recibo::METODOS as $v => $t)<option value="{{ $v }}">{{ $t }}</option>@endforeach
                                        </select>
                                    </label>
                                    <label>Nota <small>(opcional)</small><input name="nota" maxlength="200" placeholder="Ej: incluye luz de noviembre"></label>
                                    <button class="btn btn-chico">Emitir recibo</button>
                                </form>
                            </details>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif

        <h2 class="subtitulo-seccion">Recibos emitidos</h2>
        @if ($recibos->isEmpty())
            <p class="vacio">Todavía no emitiste recibos.</p>
        @else
            <div class="tabla-scroll">
                <table class="tabla">
                    <tr><th>N.º</th><th>Estudiante</th><th>Concepto</th><th>Pagado el</th><th>Monto</th><th></th></tr>
                    @foreach ($recibos as $r)
                        <tr class="{{ $r->anulado_at ? 'fila-alerta' : '' }}">
                            <td class="mono">{{ $r->serie() }}</td>
                            <td>{{ $r->estudiante->nombre }}</td>
                            <td>{{ $r->concepto }}<br><small class="texto-suave">{{ \App\Models\Recibo::METODOS[$r->metodo] ?? '' }} · {{ $r->habitacion->titulo }}</small></td>
                            <td>{{ $r->pagado_el->format('d/m/Y') }}</td>
                            <td><b>S/ {{ number_format((float) $r->monto, 2) }}</b></td>
                            <td class="acciones">
                                <a href="{{ route('recibos.pdf', $r) }}" class="btn btn-borde btn-chico"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
                                @if ($r->anulado_at)
                                    <span class="estado est-mal">Anulado</span>
                                @else
                                    <form action="{{ route('arrendador.recibos.anular', $r) }}" method="POST" onsubmit="return confirm('¿Anular el recibo {{ $r->serie() }}? Su QR dirá que ya no es válido.')">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-borde btn-chico btn-peligro">Anular</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </table>
            </div>
            @include('partials.paginacion', ['p' => $recibos])
        @endif
    </main>
@endsection
