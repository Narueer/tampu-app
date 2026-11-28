@php($anulado = (bool) $recibo->anulado_at)
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Recibo {{ $recibo->serie() }}</title>
<style>
    @include('pdf.partes.estilos')
    .monto-caja { width: 100%; border-collapse: separate; border-spacing: 0; margin: 4px 0 18px; }
    .monto-caja td { vertical-align: middle; }
    .monto { background: #34483e; color: #fff; border-radius: 12px; padding: 14px 18px; width: 210px; }
    .monto .etq { font-size: 7.5px; letter-spacing: 2px; color: #D8CBB5; font-weight: bold; }
    .monto .cifra { font-family: 'DejaVu Serif', serif; font-size: 26px; font-weight: bold; line-height: 1.15; }
    .letras { padding-left: 16px; font-size: 11px; color: #4f5650; }
    .letras b { font-family: 'DejaVu Serif', serif; font-style: italic; font-size: 13px; color: #343936; }
    .renglon td { padding: 9px 12px; border-bottom: 1px dotted #c9bfa9; font-size: 11px; }
    .renglon td.campo { width: 28%; color: #7a8079; font-size: 9.5px; letter-spacing: 1px; text-transform: uppercase; }
    .sello-anulado { border-color: #8e4b46 !important; color: #8e4b46 !important; }
    .sello-anulado .sello-interno { border-color: #8e4b46 !important; }
    .firmas { width: 100%; margin-top: 34px; }
    .firmas td { width: 50%; text-align: center; vertical-align: bottom; padding: 0 30px; }
    .firmas .linea-firma { border-top: 1px solid #343936; padding-top: 5px; font-size: 9px; color: #4f5650; }
</style>
</head>
<body>
    @include('pdf.partes.marco', ['codigo' => $recibo->serie(), 'etiqueta' => 'RECIBO DE PAGO N.º', 'fechaTexto' => 'Pagado el ' . $recibo->pagado_el->translatedFormat('j \\d\\e F \\d\\e Y')])

    <div class="sello {{ $anulado ? 'sello-anulado' : '' }}">
        <div class="sello-interno">
            <div class="s1">ALQUILER</div>
            <div class="s2">{{ $anulado ? 'ANULADO' : 'PAGADO' }}</div>
            <div class="s3">{{ $recibo->pagado_el->format('d/m/Y') }}</div>
        </div>
    </div>

    <div class="hoja">
        <div class="tipo">RECIBO DE ALQUILER</div>
        <h1>Pago <em>recibido</em></h1>
        <p class="intro">El arrendador declara que recibió el siguiente pago del estudiante, registrado en la plataforma TAMPU.</p>

        <table class="monto-caja" cellpadding="0" cellspacing="0"><tr>
            <td class="monto">
                <div class="etq">MONTO</div>
                <div class="cifra">S/ {{ number_format((float) $recibo->monto, 2) }}</div>
            </td>
            <td class="letras">Son: <b>{{ \App\Models\Recibo::enLetras((float) $recibo->monto) }}</b></td>
        </tr></table>

        <table class="detalle renglon" cellpadding="0" cellspacing="0">
            <tr><td class="campo">Recibí de</td><td class="valor">{{ $recibo->estudiante->nombre }} · DNI {{ $recibo->estudiante->dni }}</td></tr>
            <tr class="par"><td class="campo">Por concepto de</td><td class="valor">{{ $recibo->concepto }}</td></tr>
            <tr><td class="campo">Habitación</td><td class="valor">{{ $recibo->habitacion->titulo }}</td></tr>
            <tr class="par"><td class="campo">Dirección</td><td class="valor">{{ $recibo->habitacion->direccion }}, {{ $recibo->habitacion->distrito }} – Cusco</td></tr>
            <tr><td class="campo">Forma de pago</td><td class="valor">{{ \App\Models\Recibo::METODOS[$recibo->metodo] ?? $recibo->metodo }}</td></tr>
            @if ($recibo->nota)
                <tr class="par"><td class="campo">Nota</td><td class="valor">{{ $recibo->nota }}</td></tr>
            @endif
        </table>

        @if ($anulado)
            <div class="consejo" style="border-left-color: #8e4b46; background: #f7ebe8;"><b style="color: #8e4b46;">Recibo anulado</b> el {{ $recibo->anulado_at->timezone('America/Lima')->format('d/m/Y') }}. No vale como comprobante de pago.</div>
        @else
            <div class="consejo"><b>Guárdalo:</b> este recibo respalda tu pago. Si el arrendador te pide de nuevo el mismo mes, muéstraselo o escanea el QR con él.</div>
        @endif

        <table width="100%" cellpadding="0" cellspacing="0"><tr>
            <td style="vertical-align: bottom;">
                <table class="verifica" cellpadding="0" cellspacing="0"><tr>
                    <td class="qr"><img src="{{ $qr }}" alt="QR" width="92" height="92"></td>
                    <td>
                        <div class="v-tit">Recibo verificable</div>
                        Escanea el QR para comprobar que es auténtico y que no fue anulado.
                        <div class="v-cod">Código único: <b>{{ $codigo }}</b></div>
                        <span class="url">{{ $verificar }}</span>
                    </td>
                </tr></table>
            </td>
        </tr></table>

        <table class="firmas" cellpadding="0" cellspacing="0"><tr>
            <td><div class="nombre-firma serif" style="font-style: italic; font-size: 14px; color: #465548;">{{ $recibo->arrendador->nombre }}</div><div class="linea-firma">Arrendador · emitido desde TAMPU</div></td>
            <td><div style="height: 20px;"></div><div class="linea-firma">{{ $recibo->estudiante->nombre }} · Estudiante</div></td>
        </tr></table>
    </div>
</body>
</html>
