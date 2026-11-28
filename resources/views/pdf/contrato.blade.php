@php
    use Illuminate\Support\Carbon;
    $logo = public_path('img/logo-160.png');
    $inicio = Carbon::parse($c['inicio']);
    $fin = Carbon::parse($c['fin']);
    $garantia = (float) ($c['garantia'] ?? 0);
    $f = fn ($fecha) => $fecha->translatedFormat('j \d\e F \d\e Y');
    $n = 0;
    $clausula = function ($titulo) use (&$n) {
        $ordinales = ['PRIMERA', 'SEGUNDA', 'TERCERA', 'CUARTA', 'QUINTA', 'SEXTA', 'SÉTIMA', 'OCTAVA', 'NOVENA', 'DÉCIMA', 'UNDÉCIMA', 'DUODÉCIMA', 'DECIMOTERCERA'];

        return $ordinales[$n++] . ' — ' . $titulo;
    };
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Contrato de alquiler {{ $codigo }}</title>
<style>
    @page { margin: 46px 58px 78px; }
    body { font-family: 'DejaVu Serif', serif; font-size: 10.5px; line-height: 1.62; color: #2f3431; }
    .agua { position: fixed; top: 250px; left: 120px; width: 440px; height: 440px; opacity: 0.05; z-index: -1; }
    .pie { position: fixed; bottom: -56px; left: 0; right: 0; font-family: 'DejaVu Sans', sans-serif; font-size: 7.5px; color: #7a8079; border-top: 1px solid #d8cbb5; padding-top: 6px; }
    .pie td { font-size: 7.5px; color: #7a8079; }
    .tejido td { height: 5px; font-size: 0; line-height: 0; }
    .cab td { vertical-align: middle; }
    .cab img { width: 46px; height: 46px; }
    .marca { font-size: 20px; font-weight: bold; color: #34483e; line-height: 1; }
    .lema { font-family: 'DejaVu Sans', sans-serif; font-size: 7px; letter-spacing: 2.5px; color: #86652f; font-weight: bold; }
    .cod { text-align: right; font-family: 'DejaVu Sans', sans-serif; font-size: 8px; color: #7a8079; }
    .cod b { font-family: 'DejaVu Sans Mono', monospace; font-size: 11px; color: #34483e; letter-spacing: 1px; }
    h1 { text-align: center; font-size: 17px; letter-spacing: 1.5px; margin: 22px 0 2px; color: #343936; }
    .sub { text-align: center; font-family: 'DejaVu Sans', sans-serif; font-size: 8.5px; letter-spacing: 2px; color: #965c57; margin-bottom: 16px; }
    p { margin: 0 0 8px; text-align: justify; }
    h2 { font-family: 'DejaVu Sans', sans-serif; font-size: 9px; letter-spacing: 1.5px; color: #34483e; margin: 16px 0 5px; padding-bottom: 3px; border-bottom: 1px solid #e3dccd; }
    ul { margin: 0 0 8px 0; padding-left: 18px; }
    li { margin-bottom: 2px; }
    .resumen { width: 100%; border-collapse: collapse; margin: 6px 0 4px; font-family: 'DejaVu Sans', sans-serif; }
    .resumen td { border: 1px solid #e3dccd; padding: 7px 10px; font-size: 9.5px; vertical-align: top; }
    .resumen .etq { font-size: 7px; letter-spacing: 1.5px; color: #7a8079; font-weight: bold; display: block; }
    .resumen b { font-size: 11px; color: #343936; }
    .nota { font-family: 'DejaVu Sans', sans-serif; font-size: 8.5px; color: #6f756f; background: #f5f3ed; border-left: 3px solid #b58a4a; padding: 8px 12px; margin-top: 14px; }
    .firmas { width: 100%; margin-top: 48px; page-break-inside: avoid; }
    .firmas td { width: 50%; text-align: center; padding: 0 24px; vertical-align: bottom; font-family: 'DejaVu Sans', sans-serif; font-size: 9px; }
    .firmas .linea { border-top: 1px solid #343936; padding-top: 5px; }
    .huella { width: 54px; height: 66px; border: 1px dashed #b9b3a5; margin: 0 auto 8px; font-size: 6.5px; color: #a9a395; padding-top: 26px; }
    .verifica { margin-top: 24px; border: 1px solid #d8cbb5; border-radius: 8px; page-break-inside: avoid; }
    .verifica td { padding: 8px 12px; font-family: 'DejaVu Sans', sans-serif; font-size: 8.5px; color: #4f5650; vertical-align: middle; }
    .verifica .url { font-family: 'DejaVu Sans Mono', monospace; color: #53677a; font-size: 8px; }
</style>
</head>
<body>
    <img src="{{ $logo }}" class="agua" alt="">
    <div class="pie">
        <table width="100%" cellpadding="0" cellspacing="0"><tr>
            <td>Contrato modelo generado con TAMPU · {{ $codigo }}</td>
            <td style="text-align: right;">Verificable en {{ $verificar }}</td>
        </tr></table>
    </div>

    <table width="100%" cellpadding="0" cellspacing="0" class="cab"><tr>
        <td width="56"><img src="{{ $logo }}" alt=""></td>
        <td><div class="marca">Tampu</div><div class="lema">CUSCO · ESTUDIANTES</div></td>
        <td class="cod">Código del documento<br><b>{{ $codigo }}</b></td>
    </tr></table>
    <table width="100%" cellpadding="0" cellspacing="0" class="tejido" style="margin-top: 8px;"><tr>
        @foreach (array_merge(...array_fill(0, 8, ['#b58a4a', '#965c57', '#D8CBB5', '#53677a', '#965c57', '#465548'])) as $color)<td style="background: {{ $color }};"></td>@endforeach
    </tr></table>

    <h1>CONTRATO DE ARRENDAMIENTO DE HABITACIÓN</h1>
    <div class="sub">PARA ESTUDIANTE · CUSCO</div>

    <table class="resumen" cellpadding="0" cellspacing="0"><tr>
        <td><span class="etq">RENTA MENSUAL</span><b>S/ {{ number_format((float) $c['renta'], 2) }}</b></td>
        <td><span class="etq">PLAZO</span><b>{{ $c['meses'] }} {{ $c['meses'] == 1 ? 'mes' : 'meses' }}</b><br>{{ $inicio->format('d/m/Y') }} al {{ $fin->format('d/m/Y') }}</td>
        <td><span class="etq">DÍA DE PAGO</span><b>{{ $c['dia_pago'] }} de cada mes</b></td>
        <td><span class="etq">GARANTÍA</span><b>{{ $garantia > 0 ? 'S/ ' . number_format($garantia, 2) : 'Sin garantía' }}</b></td>
    </tr></table>

    <p style="margin-top: 14px;">Conste por el presente documento el contrato de arrendamiento que celebran, de una parte, <b>{{ $arrendador->nombre }}</b>, identificado(a) con DNI N.º <b>{{ $arrendador->dni ?: '__________' }}</b>, a quien en adelante se le llamará <b>EL ARRENDADOR</b>; y de la otra parte, <b>{{ $estudiante->nombre }}</b>, identificado(a) con DNI N.º <b>{{ $estudiante->dni }}</b>, a quien en adelante se le llamará <b>EL ESTUDIANTE</b>; en los términos y condiciones siguientes:</p>

    <h2>{{ $clausula('EL INMUEBLE') }}</h2>
    <p>EL ARRENDADOR es poseedor de la habitación «{{ $h->titulo }}» ({{ $h->tipoTexto() }}), ubicada en {{ $h->direccion }}, distrito de {{ $h->distrito }}, provincia y departamento del Cusco{{ $h->metros ? ', de ' . $h->metros . ' m² aproximadamente' : '' }}{{ $h->piso ? ', en el ' . $h->piso . '.° piso' : '' }}{{ $h->bano ? ', con baño ' . $h->bano : '' }}. EL ESTUDIANTE la visitó y la acepta en el estado en que se encuentra.</p>

    <h2>{{ $clausula('OBJETO Y USO') }}</h2>
    <p>EL ARRENDADOR da en alquiler la habitación a EL ESTUDIANTE, quien la usará únicamente como vivienda durante sus estudios. EL ESTUDIANTE no podrá subarrendarla ni cederla a otra persona sin autorización escrita de EL ARRENDADOR.</p>

    <h2>{{ $clausula('PLAZO') }}</h2>
    <p>El plazo es de <b>{{ $c['meses'] }} {{ $c['meses'] == 1 ? 'mes' : 'meses' }}</b>, desde el <b>{{ $f($inicio) }}</b> hasta el <b>{{ $f($fin) }}</b>. Podrá renovarse por acuerdo de ambas partes.</p>

    <h2>{{ $clausula('RENTA Y FORMA DE PAGO') }}</h2>
    <p>La renta mensual es de <b>S/ {{ number_format((float) $c['renta'], 2) }} ({{ \App\Models\Recibo::enLetras((float) $c['renta']) }})</b>, que EL ESTUDIANTE pagará por adelantado hasta el día <b>{{ $c['dia_pago'] }}</b> de cada mes. Por cada pago, EL ARRENDADOR entregará un recibo, que puede emitir desde TAMPU con código QR verificable.</p>

    <h2>{{ $clausula('GARANTÍA') }}</h2>
    @if ($garantia > 0)
        <p>EL ESTUDIANTE entrega una garantía de <b>S/ {{ number_format($garantia, 2) }} ({{ \App\Models\Recibo::enLetras($garantia) }})</b>, que no se considera pago de renta. Al terminar el contrato, EL ARRENDADOR la devolverá en un plazo máximo de <b>15 días</b>, descontando solo los daños comprobados que no se deban al uso normal, o las deudas pendientes, explicando por escrito cada descuento.</p>
    @else
        <p>Las partes acuerdan que <b>no se entrega garantía</b>.</p>
    @endif

    @if (! empty($c['incluye']))
        <h2>{{ $clausula('SERVICIOS INCLUIDOS') }}</h2>
        <p>La renta incluye: {{ implode(', ', $c['incluye']) }}. Cualquier servicio no mencionado corre por cuenta de quien lo contrate.</p>
    @endif

    <h2>{{ $clausula('OBLIGACIONES DEL ARRENDADOR') }}</h2>
    <ul>
        <li>Entregar la habitación limpia y con los servicios funcionando.</li>
        <li>Respetar la privacidad de EL ESTUDIANTE: no ingresar a la habitación sin su permiso, salvo emergencia.</li>
        <li>Hacer las reparaciones que no se deban al mal uso (techo, tuberías, instalación eléctrica).</li>
        <li>Entregar recibo por cada pago y no cobrar montos que no estén en este contrato.</li>
    </ul>

    <h2>{{ $clausula('OBLIGACIONES DEL ESTUDIANTE') }}</h2>
    <ul>
        <li>Pagar la renta a tiempo y cuidar la habitación y las áreas comunes.</li>
        <li>Avisar de inmediato cualquier daño o desperfecto.</li>
        <li>No hacer cambios en la habitación sin permiso.</li>
        <li>Devolver la habitación al terminar, en el estado en que la recibió, salvo el desgaste normal.</li>
    </ul>

    @if (! empty($c['reglas']))
        <h2>{{ $clausula('REGLAS DE CONVIVENCIA') }}</h2>
        <ul>
            @foreach ($c['reglas'] as $regla)<li>{{ $regla }}</li>@endforeach
        </ul>
    @endif

    <h2>{{ $clausula('TÉRMINO ANTICIPADO') }}</h2>
    <p>Cualquiera de las partes puede terminar el contrato antes del plazo, avisando por escrito (mensaje de TAMPU, WhatsApp o carta) con <b>{{ $c['aviso_dias'] }} días</b> de anticipación. Si EL ESTUDIANTE se retira sin avisar, EL ARRENDADOR podrá cobrar la renta de esos días de la garantía.</p>

    @if (! empty($c['extra']))
        <h2>{{ $clausula('ACUERDOS ADICIONALES') }}</h2>
        <p>{!! nl2br(e($c['extra'])) !!}</p>
    @endif

    <h2>{{ $clausula('DISPOSICIONES FINALES') }}</h2>
    <p>Para todo lo no previsto se aplica el Código Civil peruano. Las partes declaran que firman este contrato libremente y que leyeron todas sus cláusulas.</p>
    <p>Firmado en la ciudad del Cusco, el ______ de ____________________ de {{ now()->year }}.</p>

    <table class="firmas" cellpadding="0" cellspacing="0"><tr>
        <td><div class="huella">HUELLA</div><div class="linea"><b>{{ $arrendador->nombre }}</b><br>EL ARRENDADOR · DNI {{ $arrendador->dni ?: '__________' }}</div></td>
        <td><div class="huella">HUELLA</div><div class="linea"><b>{{ $estudiante->nombre }}</b><br>EL ESTUDIANTE · DNI {{ $estudiante->dni }}</div></td>
    </tr></table>

    <table class="verifica" width="100%" cellpadding="0" cellspacing="0"><tr>
        <td width="80"><img src="{{ $qr }}" alt="QR" width="72" height="72"></td>
        <td>Este contrato se generó en TAMPU con el código <b>{{ $codigo }}</b>. Escanea el QR para ver el resumen registrado (plazo, renta y partes).<br><span class="url">{{ $verificar }}</span></td>
    </tr></table>

    <div class="nota"><b>Importante:</b> este es un contrato <b>modelo</b> que TAMPU arma con los datos que ustedes ingresaron. No reemplaza la asesoría de un abogado. Si quieren más seguridad, pueden legalizar las firmas en una notaría.</div>
</body>
</html>
