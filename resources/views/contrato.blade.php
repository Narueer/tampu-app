@extends('layouts.app')

@section('titulo', 'Contrato de alquiler')

@php
    $p = $previo ?? [];
    $serv = array_values(array_diff($h->listaServicios(), ['Agua y luz']));
    $opcionesIncluye = array_values(array_unique(array_merge(['Agua', 'Luz', 'Wifi', 'Agua caliente', 'Cocina compartida', 'Lavandería', 'Limpieza de áreas comunes'], $serv)));
    $opcionesReglas = ['Silencio desde las 10:00 p. m.', 'No fumar dentro de la casa', 'Visitas solo hasta las 9:00 p. m.', 'No se permiten mascotas', 'Mantener limpias las áreas comunes', 'Avisar si se recibe una visita que se queda a dormir'];
    $marcadoIncluye = $p['incluye'] ?? array_values(array_intersect($opcionesIncluye, array_merge(['Agua', 'Luz'], $serv)));
    $marcadoReglas = $p['reglas'] ?? ['Mantener limpias las áreas comunes'];
@endphp

@section('contenido')
    <main class="contenedor contrato-pagina">
        <a href="{{ url()->previous() }}" class="acceso-volver"><i class="bi bi-arrow-left"></i> Volver</a>
        <div class="contrato-grid">
            <form class="caja contrato-form" action="{{ route('contrato.pdf', $solicitud) }}" method="POST">
                @csrf
                <span class="sobretitulo">Documento para imprimir y firmar</span>
                <h1 class="titulo-pagina">Contrato de <em>alquiler</em></h1>
                <p class="texto-suave">Completa los datos y TAMPU arma un contrato simple y claro entre <b>{{ $h->arrendador->nombre }}</b> y <b>{{ $solicitud->estudiante->nombre }}</b> por «{{ $h->titulo }}». Cualquiera de los dos puede generarlo; lo ideal es llenarlo juntos.</p>

                @include('partials.errores')

                <div class="contrato-campos">
                    <div><label for="inicio">Desde</label><input type="date" id="inicio" name="inicio" required value="{{ old('inicio', $p['inicio'] ?? now()->addDays(3)->startOfMonth()->addMonth()->toDateString()) }}"></div>
                    <div><label for="meses">Por cuántos meses</label>
                        <select id="meses" name="meses">
                            @foreach ([1, 3, 4, 5, 6, 9, 10, 12] as $m)
                                <option value="{{ $m }}" @selected((int) old('meses', $p['meses'] ?? 5) === $m)>{{ $m }} {{ $m === 1 ? 'mes' : 'meses' }}{{ $m === 5 ? ' (un semestre)' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div><label for="renta">Renta mensual (S/)</label><input type="number" id="renta" name="renta" min="1" step="0.5" required value="{{ old('renta', $p['renta'] ?? (float) $h->precio) }}"></div>
                    <div><label for="dia_pago">Se paga el día</label>
                        <select id="dia_pago" name="dia_pago">
                            @for ($d = 1; $d <= 28; $d++)<option value="{{ $d }}" @selected((int) old('dia_pago', $p['dia_pago'] ?? 5) === $d)>{{ $d }} de cada mes</option>@endfor
                        </select>
                    </div>
                    <div><label for="garantia">Garantía (S/)</label><input type="number" id="garantia" name="garantia" min="0" step="0.5" value="{{ old('garantia', $p['garantia'] ?? (float) ($h->garantia ?? 0)) }}"><small class="ayuda">0 si no hay garantía.</small></div>
                    <div><label for="aviso_dias">Aviso para irse antes</label>
                        <select id="aviso_dias" name="aviso_dias">
                            @foreach ([15, 30, 60] as $d)<option value="{{ $d }}" @selected((int) old('aviso_dias', $p['aviso_dias'] ?? 30) === $d)>{{ $d }} días antes</option>@endforeach
                        </select>
                    </div>
                </div>

                <fieldset class="contrato-chips">
                    <legend>¿Qué incluye la renta?</legend>
                    @foreach ($opcionesIncluye as $o)
                        <label><input type="checkbox" name="incluye[]" value="{{ $o }}" @checked(in_array($o, $marcadoIncluye))><span>{{ $o }}</span></label>
                    @endforeach
                </fieldset>

                <fieldset class="contrato-chips">
                    <legend>Reglas de la casa</legend>
                    @foreach ($opcionesReglas as $o)
                        <label><input type="checkbox" name="reglas[]" value="{{ $o }}" @checked(in_array($o, $marcadoReglas))><span>{{ $o }}</span></label>
                    @endforeach
                </fieldset>

                <label for="extra">Otros acuerdos <small class="texto-suave">(opcional)</small></label>
                <textarea id="extra" name="extra" rows="3" maxlength="600" placeholder="Ej: El arrendador pintará la habitación antes de la entrada.">{{ old('extra', $p['extra'] ?? '') }}</textarea>

                <button class="btn acceso-enviar"><i class="bi bi-file-earmark-text"></i> Generar contrato en PDF</button>
                <p class="acceso-nota">Es un <b>modelo</b>: no reemplaza la asesoría de un abogado. Si lo generan otra vez con cambios, mantiene el mismo código.</p>
            </form>

            <aside class="contrato-lado">
                <div class="caja">
                    <h2><i class="bi bi-shield-check"></i> Por qué firmar un contrato</h2>
                    <ul>
                        <li>Deja claro <b>cuánto</b> se paga, <b>cuándo</b> y qué incluye.</li>
                        <li>Asegura que la <b>garantía</b> se devuelve en 15 días.</li>
                        <li>Protege tu <b>privacidad</b>: nadie entra a tu cuarto sin permiso.</li>
                        <li>Tiene un <b>QR</b> para comprobar que es auténtico.</li>
                    </ul>
                </div>
                <div class="caja contrato-pasos">
                    <h2><i class="bi bi-list-check"></i> Después</h2>
                    <ol>
                        <li>Impriman dos copias.</li>
                        <li>Fírmenlo los dos y pongan su huella.</li>
                        <li>Cada uno se queda con una copia.</li>
                        <li>Por cada pago, pidan el recibo en TAMPU.</li>
                    </ol>
                </div>
            </aside>
        </div>
    </main>
@endsection
