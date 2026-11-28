@php
    // dompdf no entiende flex ni grid: todo va con tablas y posiciones fijas
    $esVisita = $tipo === 'visita';
    $logo = public_path('img/logo-160.png');
    $molle = '#34483e';
    $aceptada = $esVisita ? $solicitud->updated_at : $postulacion->updated_at;
    $tejido = ['#b58a4a', '#965c57', '#D8CBB5', '#53677a', '#965c57', '#465548'];
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Constancia {{ $codigo }}</title>
<style>
    @include('pdf.partes.estilos')
</style>
</head>
<body>
    @include('pdf.partes.marco', ['etiqueta' => 'CONSTANCIA N.º', 'fechaTexto' => 'Emitida el ' . $emitida->timezone('America/Lima')->translatedFormat('j \\d\\e F \\d\\e Y')])
    {{-- sello --}}
    <div class="sello">
        <div class="sello-interno">
            <div class="s1">{{ $esVisita ? 'VISITA' : 'POSTULACIÓN' }}</div>
            <div class="s2">ACEPTADA</div>
            <div class="s3">{{ $aceptada->format('d/m/Y') }}</div>
        </div>
    </div>

    <div class="hoja">
        <div class="tipo">{{ $esVisita ? 'CONSTANCIA DE VISITA' : 'CONSTANCIA DE POSTULACIÓN' }}</div>
        @if ($esVisita)
            <h1>Visita <em>aceptada</em></h1>
            <p class="intro">Se deja constancia de que el arrendador <b>aceptó</b> la siguiente solicitud de visita, registrada en la plataforma TAMPU.</p>
        @else
            <h1>Postulación <em>aceptada</em></h1>
            <p class="intro">Se deja constancia de que la empresa <b>aceptó</b> la postulación del estudiante a la siguiente oferta publicada en TAMPU.</p>
        @endif

        {{-- quiénes --}}
        <table class="partes" cellpadding="0" cellspacing="0"><tr>
            <td class="parte">
                <div class="barra-color" style="background: #465548;"></div>
                <div class="rol">ESTUDIANTE</div>
                <div class="nombre">{{ $estudiante->nombre }}</div>
                <div class="dato">DNI {{ $estudiante->dni }}</div>
                <div class="dato">Procedencia: {{ $estudiante->procedencia ?: '—' }}</div>
            </td>
            <td class="parte-sep"></td>
            <td class="parte">
                <div class="barra-color" style="background: #965c57;"></div>
                <div class="rol">{{ $esVisita ? 'ARRENDADOR' : 'EMPRESA' }}</div>
                <div class="nombre">{{ $esVisita ? $contraparte->nombre : $trabajo->empresa }}</div>
                @unless ($esVisita)
                    <div class="dato">Contacto: {{ $contraparte->nombre }}</div>
                @endunless
                <div class="dato">Celular: {{ $contraparte->celular ?: '—' }}</div>
            </td>
        </tr></table>

        {{-- detalle --}}
        <div class="seccion">{{ $esVisita ? 'DATOS DE LA HABITACIÓN' : 'DATOS DE LA OFERTA' }}</div>
        <table class="detalle" cellpadding="0" cellspacing="0">
            @if ($esVisita)
                <tr><td class="campo">Habitación</td><td class="valor">{{ $habitacion->titulo }}</td></tr>
                <tr class="par"><td class="campo">Dirección</td><td class="valor">{{ $habitacion->direccion }}, {{ $habitacion->distrito }}</td></tr>
                <tr><td class="campo">Precio mensual</td><td class="valor"><span class="precio">S/ {{ number_format($habitacion->precio, 2) }}</span></td></tr>
                <tr class="par"><td class="campo">Fecha de la visita</td><td class="valor">{{ ucfirst($solicitud->fecha_visita->translatedFormat('l j \d\e F \d\e Y')) }}</td></tr>
                <tr><td class="campo">Aceptada el</td><td class="valor">{{ $aceptada->format('d/m/Y') }} a las {{ $aceptada->format('H:i') }}</td></tr>
            @else
                <tr><td class="campo">Puesto</td><td class="valor">{{ $trabajo->titulo }}</td></tr>
                <tr class="par"><td class="campo">Modalidad</td><td class="valor">{{ ucfirst($trabajo->modalidad) }}</td></tr>
                <tr><td class="campo">Horario</td><td class="valor">{{ $trabajo->horarioTexto() }}</td></tr>
                <tr class="par"><td class="campo">Pago</td><td class="valor"><span class="precio">S/ {{ number_format($trabajo->pago, 2) }}</span> por {{ $trabajo->pago_por === 'dia' ? 'día' : $trabajo->pago_por }}</td></tr>
                <tr><td class="campo">Aceptada el</td><td class="valor">{{ $aceptada->format('d/m/Y') }} a las {{ $aceptada->format('H:i') }}</td></tr>
            @endif
        </table>

        <div class="consejo">
            @if ($esVisita)
                <b>Importante:</b> no pagues ningún adelanto antes de visitar la habitación. Si te piden dinero por adelantado, repórtalo en TAMPU.
            @else
                <b>Importante:</b> este documento respalda la aceptación dentro de TAMPU. Las condiciones finales del trabajo se acuerdan directamente con la empresa.
            @endif
        </div>

        <div class="seccion">QUÉ SIGUE</div>
        <table class="sigue" cellpadding="0" cellspacing="0"><tr>
            @if ($esVisita)
                <td><div class="n">1</div><b>Confirma la hora</b><span class="t">Escribe al arrendador por celular y acuerden la hora exacta.</span></td><td><div class="n">2</div><b>Lleva tu DNI</b><span class="t">Y si puedes, ve acompañado. Revisa luz, agua, baño y seguridad.</span></td><td><div class="n">3</div><b>Paga solo después</b><span class="t">Si todo está bien, firma un contrato y pide recibo por cada pago.</span></td>
            @else
                <td><div class="n">1</div><b>Revisa tus mensajes</b><span class="t">La empresa te escribirá por el chat de TAMPU para coordinar.</span></td><td><div class="n">2</div><b>Acuerda las condiciones</b><span class="t">Horario, pago y tareas, de preferencia por escrito.</span></td><td><div class="n">3</div><b>Cuida tus clases</b><span class="t">Tu horario de estudio va primero. TAMPU solo te muestra turnos compatibles.</span></td>
            @endif
        </tr></table>

        {{-- verificación con QR y firma --}}
        <table width="100%" cellpadding="0" cellspacing="0"><tr>
            <td style="vertical-align: bottom; padding-right: 20px;">
                <table class="verifica" cellpadding="0" cellspacing="0"><tr>
                    <td class="qr"><img src="{{ $qr }}" alt="QR" width="92" height="92"></td>
                    <td>
                        <div class="v-tit">Constancia verificable</div>
                        Escanea el código QR con la cámara del celular para comprobar que la emitió TAMPU y que sigue vigente.
                        <div class="v-cod">Código único: <b>{{ $codigo }}</b></div>
                        <span class="url">{{ $verificar }}</span>
                    </td>
                </tr></table>
            </td>
            <td class="firma" style="vertical-align: bottom;">
                <div class="nombre-firma">Equipo TAMPU</div>
                <div class="linea">Plataforma TAMPU · Cusco</div>
            </td>
        </tr></table>
    </div>
</body>
</html>
