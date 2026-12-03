@extends('layouts.app')

@section('titulo', 'Llegué a Cusco: tu lista de los primeros días')
@section('descripcion', 'Lo que conviene hacer antes de viajar y en tus primeros días en Cusco: cuarto, soroche, números de emergencia, carné universitario, buses y cómo ahorrar.')

@section('contenido')
    @php($hechosN = count(array_intersect($hechos, \App\Support\Llegada::claves())))
    <main class="llegada">
        <section class="llegada-hero">
            <div class="contenedor llegada-hero-contenido">
                <div>
                    <span class="sobretitulo">Guía para recién llegados</span>
                    <h1>Llegué a <em>Cusco</em>, ¿y ahora?</h1>
                    <p>Todo lo que conviene hacer antes de viajar y en tus primeras semanas, en orden. Ve marcando lo que ya hiciste{{ auth()->check() ? ': se guarda en tu cuenta.' : '. Si creas tu cuenta, se guarda para siempre.' }}</p>
                </div>
                <div class="llegada-anillo" id="llegadaAnillo" data-total="{{ $total }}" data-hechos="{{ $hechosN }}" style="--avance: {{ $total ? round($hechosN / $total * 100) : 0 }}">
                    <svg viewBox="0 0 120 120" aria-hidden="true"><circle cx="60" cy="60" r="52" class="pista"/><circle cx="60" cy="60" r="52" class="barra" pathLength="100"/></svg>
                    <div><b id="llegadaCuenta">{{ $hechosN }}</b><span>de {{ $total }} listos</span></div>
                </div>
            </div>
        </section>

        <div class="contenedor llegada-cuerpo">
            <nav class="llegada-indice" aria-label="Secciones">
                @foreach ($pasos as $titulo => [$icono, $items])
                    <a href="#s{{ $loop->index }}"><i class="bi bi-{{ $icono }}"></i> {{ $titulo }}</a>
                @endforeach
            </nav>

            <div class="llegada-secciones" id="llegadaLista" data-marcar="{{ auth()->check() ? route('llegada.marcar') : '' }}">
                @foreach ($pasos as $titulo => [$icono, $items])
                    <section class="llegada-seccion" id="s{{ $loop->index }}">
                        <h2><span class="llegada-icono"><i class="bi bi-{{ $icono }}"></i></span> {{ $titulo }}</h2>
                        <ul>
                            @foreach ($items as $clave => $p)
                                <li class="llegada-paso {{ in_array($clave, $hechos) ? 'hecho' : '' }}">
                                    <label>
                                        <input type="checkbox" data-clave="{{ $clave }}" @checked(in_array($clave, $hechos))>
                                        <span class="llegada-check" aria-hidden="true"><i class="bi bi-check-lg"></i></span>
                                        <span class="llegada-texto"><b>{{ $p[0] }}</b><small>{{ $p[1] }}</small></span>
                                    </label>
                                    @if (! empty($p[2]) && (! auth()->check() || auth()->user()->rol === 'estudiante' || ! in_array($p[2], ['roomies.index', 'estudiante.panel', 'calendario'], true)))
                                        <a href="{{ route($p[2]) }}" class="btn btn-borde btn-chico">{{ $p[3] }} <i class="bi bi-arrow-right"></i></a>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach

                <section class="llegada-emergencia">
                    <h2><i class="bi bi-telephone-fill"></i> Números de emergencia (gratis)</h2>
                    <div class="numeros">
                        <a href="tel:105"><b>105</b><span>Policía</span></a>
                        <a href="tel:116"><b>116</b><span>Bomberos</span></a>
                        <a href="tel:106"><b>106</b><span>SAMU (ambulancia)</span></a>
                        <a href="tel:100"><b>100</b><span>Violencia familiar</span></a>
                        <a href="tel:113"><b>113</b><span>Salud · opción 5: salud mental</span></a>
                    </div>
                </section>

                @guest
                    <p class="llegada-cta"><i class="bi bi-person-plus"></i> <span><b>¿Recién llegas?</b> Crea tu cuenta gratis para guardar tu avance, pedir visitas y recibir avisos.</span> <a href="{{ route('registro') }}" class="btn">Crear mi cuenta</a></p>
                @endguest
            </div>
        </div>
    </main>
@endsection

@push('scripts')
    <script>
        (function () {
            var lista = document.getElementById('llegadaLista');
            var anillo = document.getElementById('llegadaAnillo');
            var cuenta = document.getElementById('llegadaCuenta');
            var url = lista.dataset.marcar;
            var total = +anillo.dataset.total;
            var guardados = [];
            if (!url) { try { guardados = JSON.parse(localStorage.getItem('tampu:llegada') || '[]'); } catch (e) {} }
            var cajas = lista.querySelectorAll('input[data-clave]');
            function contar() {
                var n = lista.querySelectorAll('input[data-clave]:checked').length;
                cuenta.textContent = n;
                anillo.style.setProperty('--avance', Math.round(n / total * 100));
                anillo.classList.toggle('completo', n === total);
            }
            cajas.forEach(function (c) {
                if (!url && guardados.indexOf(c.dataset.clave) >= 0) { c.checked = true; c.closest('li').classList.add('hecho'); }
                c.addEventListener('change', function () {
                    c.closest('li').classList.toggle('hecho', c.checked);
                    contar();
                    if (url) {
                        fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, Accept: 'application/json' }, body: JSON.stringify({ clave: c.dataset.clave }) });
                    } else {
                        var marcados = Array.prototype.filter.call(cajas, function (x) { return x.checked; }).map(function (x) { return x.dataset.clave; });
                        try { localStorage.setItem('tampu:llegada', JSON.stringify(marcados)); } catch (e) {}
                    }
                });
            });
            contar();
        })();
    </script>
@endpush
