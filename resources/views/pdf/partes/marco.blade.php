{{-- marca de agua, pie con tejido y cabecera verde de los PDF de TAMPU --}}
@php
    $logo = public_path('img/logo-160.png');
    $tejido = ['#b58a4a', '#965c57', '#D8CBB5', '#53677a', '#965c57', '#465548'];
@endphp
    <img src="{{ $logo }}" class="agua" alt="">
    <div class="agua-texto">TAMPU</div>

    {{-- pie fijo (va antes para que dompdf lo repita) --}}
    <div class="pie">
        <table width="100%" cellpadding="0" cellspacing="0" class="tejido"><tr>
            @foreach (array_merge(...array_fill(0, 8, $tejido)) as $color)<td style="background: {{ $color }};"></td>@endforeach
        </tr></table>
        <div class="pie-texto">
            <table width="100%" cellpadding="0" cellspacing="0"><tr>
                <td>{{ config('tampu.pie_documentos') }}</td>
                <td style="text-align: right;">{{ parse_url(config('app.url'), PHP_URL_HOST) }} · {{ config('tampu.correo') }}</td>
            </tr></table>
        </div>
    </div>

    {{-- cabecera --}}
    <div class="cabecera">
        <table width="100%" cellpadding="0" cellspacing="0"><tr>
            <td width="62"><img src="{{ $logo }}" class="cab-logo" alt=""></td>
            <td>
                <div class="marca">Tampu</div>
                <div class="lema">CUSCO · ESTUDIANTES</div>
            </td>
            <td class="codigo-caja">
                <div class="etq">{{ $etiqueta ?? 'CONSTANCIA N.º' }}</div>
                <div class="num">{{ $codigo }}</div>
                <div class="fecha">{{ $fechaTexto }}</div>
            </td>
        </tr></table>
    </div>
    <table width="100%" cellpadding="0" cellspacing="0" class="tejido"><tr>
        @foreach (array_merge(...array_fill(0, 8, $tejido)) as $color)<td style="background: {{ $color }};"></td>@endforeach
    </tr></table>

