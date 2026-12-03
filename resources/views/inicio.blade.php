@extends('layouts.app')

@section('titulo', 'Cuartos y trabajos para estudiantes en Cusco')
@section('descripcion', 'Encuentra habitaciones verificadas cerca de la UNSAAC, la U. Andina y la U. Continental, y trabajos de medio tiempo que respetan tu horario de clases en Cusco.')

@push('meta')
    <script type="application/ld+json">
        {!! json_encode([
            "\x40context" => 'https://schema.org',
            "\x40type" => 'WebSite',
            'name' => 'TAMPU',
            'url' => route('inicio'),
            'description' => 'Habitaciones verificadas y trabajos de medio tiempo para estudiantes en Cusco.',
            'inLanguage' => 'es-PE',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
    </script>
@endpush

@push('estilos')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('contenido')
    <!-- portada con carrusel de Bootstrap -->
    <section id="portada" class="carousel slide carousel-fade portada-carrusel" data-bs-ride="carousel" data-bs-interval="6000">
        <div class="carousel-indicators">
            <button type="button" data-bs-target="#portada" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Diapositiva 1"></button>
            <button type="button" data-bs-target="#portada" data-bs-slide-to="1" aria-label="Diapositiva 2"></button>
            <button type="button" data-bs-target="#portada" data-bs-slide-to="2" aria-label="Diapositiva 3"></button>
        </div>

        <div class="carousel-inner">
            <div class="carousel-item active" style="--fondo-img: url('{{ asset('img/cusco/plaza.jpg') }}')">
                <div class="contenedor portada-texto">
                    <span class="portada-etiqueta"><i class="bi bi-geo-alt-fill"></i> Cusco, Perú</span>
                    <h1>Llegaste a Cusco.<br><span>No estás solo en el camino.</span></h1>
                    <p>Encuentra una habitación segura y un trabajo que encaje con tus clases. Arrendadores y empresas verificados.</p>
                    <div class="portada-botones">
                        <a href="{{ route('habitaciones.index') }}" class="btn btn-grande"><i class="bi bi-house-door"></i> Buscar habitación</a>
                        <a href="{{ route('trabajos.index') }}" class="btn btn-claro btn-grande"><i class="bi bi-briefcase"></i> Buscar trabajo</a>
                    </div>
                </div>
            </div>
            <div class="carousel-item" style="--fondo-img: url('{{ asset('img/habitaciones/h1.jpg') }}')">
                <div class="contenedor portada-texto">
                    <span class="portada-etiqueta"><i class="bi bi-patch-check-fill"></i> Cuartos verificados</span>
                    <h1>Visita antes de pagar.<br><span>Sin adelantos a ciegas.</span></h1>
                    <p>Pide una visita desde la página. El celular del arrendador recién aparece cuando acepta, y después puedes dejar tu reseña.</p>
                    <div class="portada-botones">
                        <a href="{{ route('habitaciones.index') }}" class="btn btn-grande"><i class="bi bi-map"></i> Ver el mapa de cuartos</a>
                    </div>
                </div>
            </div>
            <div class="carousel-item" style="--fondo-img: url('{{ asset('img/cusco/san-blas.jpg') }}')">
                <div class="contenedor portada-texto">
                    <span class="portada-etiqueta"><i class="bi bi-calendar-check-fill"></i> Trabajo + estudios</span>
                    <h1>Trabajos que respetan<br><span>tu horario de clases.</span></h1>
                    <p>Marca tus clases una vez y te mostramos solo las ofertas que no chocan con ellas.</p>
                    <div class="portada-botones">
                        <a href="{{ route('registro') }}" class="btn btn-grande"><i class="bi bi-person-plus"></i> Crear mi cuenta gratis</a>
                    </div>
                </div>
            </div>
        </div>

        <a href="#contenido-inicio" class="bajar" aria-label="Bajar al contenido"><span></span></a>

        <button class="carousel-control-prev" type="button" data-bs-target="#portada" data-bs-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Anterior</span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#portada" data-bs-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Siguiente</span>
        </button>
    </section>

    <!-- buscador flotante encima de la portada -->
    <div class="contenedor">
        <form class="buscador-flotante" action="{{ route('habitaciones.index') }}" method="GET">
            <div>
                <label for="bDistrito"><i class="bi bi-geo-alt"></i> Distrito</label>
                <select id="bDistrito" name="distrito" data-buscable data-titulo="¿En qué distrito buscas?">
                    <option value="">Todos los distritos</option>
                    @foreach ($distritos as $d)
                        <option>{{ $d }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="bPrecio"><i class="bi bi-cash-coin"></i> Precio máximo</label>
                <select id="bPrecio" name="precio_max">
                    <option value="">Cualquier precio</option>
                    <option value="250">Hasta S/ 250</option>
                    <option value="350">Hasta S/ 350</option>
                    <option value="450">Hasta S/ 450</option>
                </select>
            </div>
            <div>
                <label for="bTipo"><i class="bi bi-door-open"></i> Tipo</label>
                <select id="bTipo" name="tipo">
                    <option value="">Todos</option>
                    @foreach (\App\Models\Habitacion::TIPOS as $valor => $texto)
                        <option value="{{ $valor }}">{{ $texto }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-grande"><i class="bi bi-search"></i> Buscar</button>
        </form>
    </div>

    <!-- cinta que se desliza sola -->
    <div class="cinta" aria-label="Universidades y ventajas">
        <div class="cinta-pista">
            @foreach ([1, 2] as $vuelta)
                <div class="cinta-grupo" @if ($vuelta === 2) aria-hidden="true" @endif>
                    @foreach ($universidades as $u)
                        <span><i class="bi bi-mortarboard"></i> {{ $u['nombre'] }}</span>
                    @endforeach
                    <span><i class="bi bi-patch-check"></i> Cuartos verificados</span>
                    <span><i class="bi bi-house-heart"></i> Visita antes de pagar</span>
                    <span><i class="bi bi-calendar2-week"></i> Trabajos según tu horario</span>
                </div>
            @endforeach
        </div>
    </div>

    <main class="sin-espacio" id="contenido-inicio">
        @if ($numeros['habitaciones'] >= 15)
        <!-- numeros -->
        <section class="seccion-numeros">
            <div class="contenedor">
                <div class="row g-3 text-center">
                    <div class="col-6 col-md-3 revelar">
                        <b class="contador" data-hasta="{{ $numeros['habitaciones'] }}">{{ $numeros['habitaciones'] }}</b>
                        <span>habitaciones publicadas</span>
                    </div>
                    <div class="col-6 col-md-3 revelar">
                        <b class="contador" data-hasta="{{ $numeros['trabajos'] }}">{{ $numeros['trabajos'] }}</b>
                        <span>ofertas de trabajo</span>
                    </div>
                    <div class="col-6 col-md-3 revelar">
                        <b class="contador" data-hasta="{{ $numeros['verificados'] }}">{{ $numeros['verificados'] }}</b>
                        <span>cuentas verificadas</span>
                    </div>
                    <div class="col-6 col-md-3 revelar">
                        <b class="contador" data-hasta="{{ $numeros['distritos'] }}">{{ $numeros['distritos'] }}</b>
                        <span>distritos de Cusco</span>
                    </div>
                </div>
            </div>
        </section>
        @endif

        <!-- como funciona -->
        <section class="seccion">
            <div class="contenedor">
                <div class="encabezado-seccion tejido revelar">
                    <span class="sobretitulo">En tres pasos</span>
                    <h2>¿Cómo <em>funciona</em>?</h2>
                    <div class="pasos-video">
                        @include('partials.video-guia', ['cual' => 'visitante', 'texto' => 'Míralo en video'])
                        <a href="{{ route('calculadora') }}" class="btn btn-borde"><i class="bi bi-calculator"></i> ¿Me alcanza? Calcula tu mes</a>
                    </div>
                </div>
                @php
                    $pasos = [
                        ['paso-registro', 'Mochila de viaje y carnet verificado', 'Regístrate', 'Crea tu cuenta e indica de dónde vienes. Con el correo de tu universidad quedas como estudiante verificado.', route('registro'), 'Crear mi cuenta'],
                        ['paso-horario', 'Calendario con los turnos de clase marcados', 'Marca tu horario', 'Te mostramos solo los trabajos que no chocan con tus clases.', route('trabajos.index'), 'Ver trabajos'],
                        ['paso-visita', 'Casita con su llave', 'Solicita una visita', 'Visita la habitación antes de pagar. Nunca des adelantos sin ver el cuarto.', route('habitaciones.index'), 'Buscar cuartos'],
                    ];
                @endphp
                <ol class="como-pasos">
                    @foreach ($pasos as $i => [$img, $alt, $titulo, $texto, $url, $accion])
                        <li class="como-paso revelar">
                            <span class="como-num" aria-hidden="true">{{ sprintf('%02d', $i + 1) }}</span>
                            <div class="como-ilustracion"><img src="{{ asset("img/3d/$img.webp") }}?v={{ filemtime(public_path("img/3d/$img.webp")) }}" alt="{{ $alt }}" loading="lazy" width="560" height="390"></div>
                            <span class="como-etiqueta">Paso {{ $i + 1 }}</span>
                            <h3>{{ $titulo }}</h3>
                            <p>{{ $texto }}</p>
                            <a href="{{ $url }}" class="como-enlace">{{ $accion }} <i class="bi bi-arrow-right"></i></a>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        <!-- el cuarto se arma con el scroll (animación de Blender) -->
        @include('partials.cuarto-scroll')

        <!-- por que tampu, con fotos flotantes -->
        <section class="seccion fondo-blanco">
            <div class="contenedor">
                <div class="row g-4 g-lg-5 align-items-center">
                    <div class="col-lg-6 revelar">
                        {{-- maqueta 3D de un cuarto de estudiante (hecha en Blender por el equipo) --}}
                        <div class="ilustracion-panel">
                            @include('partials.modelo-3d', [
                                'modelo' => 'modelos/cuarto.glb',
                                'poster' => 'img/3d/cuarto.webp',
                                'alt' => 'Maqueta 3D de un cuarto de estudiante con cama, escritorio y ventana a los cerros',
                                'orbita' => '40deg 60deg 92%',
                                'puntos' => [
                                    ['0.55 1.45 -1.25', 'La ventana', 'Pregunta hacia dónde da: con sol de mañana el cuarto es más abrigado.'],
                                    ['0.75 0.86 -0.6', 'El escritorio', 'Revisa que haya enchufe cerca y buena luz para estudiar de noche.'],
                                    ['-0.85 0.62 -0.2', 'La cama', 'En Cusco las noches son frías: pregunta si incluyen frazadas.'],
                                    ['1.2 0.6 0.55', 'Tu mochila', '¿Llegas de provincia? Visita el cuarto antes de pagar cualquier adelanto.'],
                                ],
                            ])
                            <div class="ilustracion-pie">
                                <span><i class="bi bi-patch-check"></i> Arrendadores con DNI revisado</span>
                                @if ($numeros['promedio'])<span><i class="bi bi-star"></i> {{ number_format($numeros['promedio'], 1) }} de 5 en reseñas de visitas</span>@endif
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6 revelar">
                        <span class="sobretitulo">Por qué TAMPU</span>
                        <h2 class="titulo-grande">Un lugar seguro para <em>empezar</em> en Cusco</h2>
                        <p class="texto-suave">En la época inca los tampus eran casas de descanso en el Qhapaq Ñan. Nosotros queremos ser eso para quien llega de provincia.</p>
                        <ul class="lista-ventajas">
                            <li><i class="bi bi-shield-check"></i><div><b>Cuentas verificadas</b><span>El administrador revisa el DNI o RUC antes de que alguien publique.</span></div></li>
                            <li><i class="bi bi-geo"></i><div><b>Mapa de cuartos</b><span>Mira dónde queda cada habitación y qué tan cerca está de tu universidad.</span></div></li>
                            <li><i class="bi bi-chat-heart"></i><div><b>Chat y asistente</b><span>Escribe al arrendador o pregunta al asistente a cualquier hora.</span></div></li>
                            <li><i class="bi bi-flag"></i><div><b>Reportes</b><span>Si algo no está bien, repórtalo y el administrador lo revisa.</span></div></li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <!-- cerca de tu universidad -->
        <section class="seccion">
            <div class="contenedor">
                <div class="encabezado-seccion revelar">
                    <span class="sobretitulo">Elige por dónde estudias</span>
                    <h2>Cuartos cerca de <em>donde estudias</em></h2>
                </div>
                <div class="row g-3">
                    @foreach ($universidades->where('tipo', 'universidad') as $u)
                        <div class="col-6 col-lg revelar">
                            {{-- si todavía no hay cuartos marcados cerca, el enlace lleva a todos los cuartos --}}
                            <a href="{{ $u['total'] > 0 ? route('habitaciones.index', ['cerca_de' => $u['clave']]) : route('habitaciones.index') }}" class="tarjeta-uni {{ $u['foto'] ? 'con-foto' : '' }}">
                                @if ($u['foto'])
                                    <span class="foto-lugar">
                                        <img src="{{ $u['foto'] }}" alt="Sede de {{ $u['completo'] }}" loading="lazy">
                                        {{-- la licencia CC BY pide nombrar al autor: va en un ícono pequeño sobre la foto --}}
                                        @if ($u['credito'])<i class="bi bi-info-circle credito-foto" title="{{ $u['credito'] }}" aria-label="{{ $u['credito'] }}"></i>@endif
                                    </span>
                                @endif
                                <i class="bi bi-{{ $u['icono'] }}"></i>
                                <b>{{ $u['nombre'] }}</b>
                                <small>{{ $u['lugar'] }}</small>
                                <span>@if ($u['total'] > 0){{ $u['total'] }} {{ $u['total'] === 1 ? 'cuarto' : 'cuartos' }}@else Ver cuartos @endif <i class="bi bi-arrow-right"></i></span>
                            </a>
                        </div>
                    @endforeach
                </div>

                <!-- institutos: agrupados por tipo, como chips -->
                <div class="institutos revelar">
                    <p class="institutos-titulo"><i class="bi bi-buildings"></i> ¿Estudias en un instituto? También te buscamos cuarto cerca</p>
                    @foreach (\App\Support\Lugares::TIPOS as $tipo => $titulo)
                        @continue($tipo === 'universidad')
                        <div class="institutos-grupo">
                            <span class="institutos-tipo">{{ $titulo }}</span>
                            <div class="institutos-lista">
                                @foreach ($universidades->where('tipo', $tipo) as $u)
                                    <a href="{{ $u['total'] > 0 ? route('habitaciones.index', ['cerca_de' => $u['clave']]) : route('habitaciones.index') }}" class="chip-instituto" title="{{ $u['completo'] }}">
                                        <i class="bi bi-{{ $u['icono'] }}"></i>
                                        {{ $u['nombre'] }}
                                        @if ($u['total'] > 0)<em>{{ $u['total'] }}</em>@endif
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        @if ($barrios->isNotEmpty())
        <!-- barrios de cusco -->
        <section class="seccion fondo-blanco">
            <div class="contenedor">
                <div class="encabezado-seccion con-flechas revelar">
                    <div>
                        <span class="sobretitulo">Barrios de Cusco</span>
                        <h2>¿Dónde te <em>gustaría vivir</em>?</h2>
                    </div>
                    <a href="{{ route('habitaciones.index') }}" class="btn btn-borde">Ver todos <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="barrios">
                    @foreach ($barrios as $b)
                        <a href="{{ route('habitaciones.index', ['distrito' => $b['nombre']]) }}" class="barrio revelar" style="--fondo-img: url('{{ $b['foto'] }}')">
                            <span class="barrio-numero">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <div class="barrio-texto">
                                <h3>{{ $b['nombre'] }}</h3>
                                <p>{{ $b['texto'] }}</p>
                                <span class="barrio-datos">{{ $b['total'] }} {{ $b['total'] == 1 ? 'cuarto' : 'cuartos' }} · desde S/ {{ number_format($b['desde'], 0) }} <i class="bi bi-arrow-up-right"></i></span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        <!-- mapa con todos los cuartos -->
        <section class="seccion">
            <div class="contenedor">
                <div class="row g-4 align-items-center">
                    <div class="col-lg-4 revelar">
                        <span class="sobretitulo">Mira dónde quedan</span>
                        <h2 class="titulo-grande">Todos los cuartos <em>en un mapa</em></h2>
                        <p class="texto-suave">Cada marcador muestra el precio. Los íconos de birrete son las universidades, para que veas qué tan cerca estarías.</p>
                        <div class="distritos-lista">
                            @foreach ($distritos as $d)
                                @if (isset($porDistrito[$d]))
                                    <a href="{{ route('habitaciones.index', ['distrito' => $d]) }}">
                                        <span>{{ $d }}</span>
                                        <small>{{ $porDistrito[$d]->total }} · desde S/ {{ number_format($porDistrito[$d]->desde, 0) }}</small>
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    </div>
                    <div class="col-lg-8 revelar">
                        <div id="mapa" class="mapa mapa-portada" data-puntos='@json($puntos)'></div>
                    </div>
                </div>
            </div>
        </section>
        @endif

        <!-- habitaciones en carrusel deslizable -->
        <section class="seccion">
            <div class="contenedor">
                <div class="encabezado-seccion con-flechas revelar">
                    <div>
                        <span class="sobretitulo">Recién publicadas</span>
                        <h2>Habitaciones <em>recientes</em></h2>
                    </div>
                    <div class="flechas" @if ($destacadas->isEmpty()) hidden @endif>
                        <button type="button" class="flecha" data-carril="#carrilCuartos" data-dir="-1" aria-label="Anteriores"><i class="bi bi-chevron-left"></i></button>
                        <button type="button" class="flecha" data-carril="#carrilCuartos" data-dir="1" aria-label="Siguientes"><i class="bi bi-chevron-right"></i></button>
                    </div>
                </div>
                @if ($destacadas->isEmpty())
                    @include('partials.primeros', ['tipo' => 'cuarto'])
                @else
                <div class="carril" id="carrilCuartos">
                    @foreach ($destacadas as $h)
                        <div class="carril-item">
                            @include('partials.tarjeta-habitacion')
                        </div>
                    @endforeach
                </div>
                @endif
                <p class="centrado"><a href="{{ route('habitaciones.index') }}" class="btn btn-borde">Ver todas las habitaciones <i class="bi bi-arrow-right"></i></a></p>
            </div>
        </section>

        <!-- trabajos -->
        <section class="seccion fondo-blanco">
            <div class="contenedor">
                <div class="encabezado-seccion revelar">
                    <span class="sobretitulo">Para tus horas libres</span>
                    <h2>Trabajos <em>recientes</em></h2>
                </div>
                @if ($trabajos->isEmpty())
                    @include('partials.primeros', ['tipo' => 'trabajo'])
                @else
                <div class="row g-4">
                    @foreach ($trabajos as $t)
                        <div class="col-md-4 revelar">
                            @include('partials.tarjeta-trabajo')
                        </div>
                    @endforeach
                </div>
                @endif
                <p class="centrado"><a href="{{ route('trabajos.index') }}" class="btn btn-borde">Ver todos los trabajos <i class="bi bi-arrow-right"></i></a></p>
            </div>
        </section>

        <!-- linea de tiempo: de los tampus incas a hoy -->
        <section class="seccion seccion-historia">
            <div class="contenedor">
                <div class="encabezado-seccion tejido revelar">
                    <span class="sobretitulo">De dónde viene el nombre</span>
                    <h2>Del Qhapaq Ñan <em>a tu primer cuarto</em></h2>
                </div>
                <ol class="linea-historia">
                    <li class="revelar">
                        <span class="hito-fecha">Siglo XV</span>
                        <i class="bi bi-signpost-split"></i>
                        <h3>El camino inca</h3>
                        <p>El Qhapaq Ñan unía el Tawantinsuyu con miles de kilómetros de caminos que salían desde Cusco.</p>
                    </li>
                    <li class="revelar">
                        <span class="hito-fecha">En el camino</span>
                        <i class="bi bi-house-door"></i>
                        <h3>Los tampus</h3>
                        <p>A lo largo de la ruta había tampus: casas de descanso con techo, comida y depósitos para el viajero.</p>
                    </li>
                    <li class="revelar">
                        <span class="hito-fecha">2014</span>
                        <i class="bi bi-globe-americas"></i>
                        <h3>Patrimonio mundial</h3>
                        <p>La UNESCO declaró al Qhapaq Ñan Patrimonio de la Humanidad, compartido por seis países.</p>
                    </li>
                    <li class="revelar">
                        <span class="hito-fecha">Hoy</span>
                        <i class="bi bi-phone"></i>
                        <h3>TAMPU</h3>
                        <p>Una casa de paso digital para el estudiante que llega a Cusco: cuarto seguro y trabajo que respeta sus clases.</p>
                    </li>
                </ol>
            </div>
        </section>

        <!-- opiniones en carrusel -->
        @if ($resenas->isNotEmpty())
            <section class="seccion seccion-opiniones">
                <div class="contenedor">
                    <div class="encabezado-seccion revelar">
                        <span class="sobretitulo">Después de la visita</span>
                        <h2>Lo que dicen <em>los estudiantes</em></h2>
                    </div>
                    <div id="opiniones" class="carousel slide revelar" data-bs-ride="carousel" data-bs-interval="7000">
                        <div class="carousel-inner">
                            @foreach ($resenas as $r)
                                <div class="carousel-item {{ $loop->first ? 'active' : '' }}">
                                    <figure class="opinion">
                                        <i class="bi bi-quote opinion-comillas"></i>
                                        <p class="estrellas">@include('partials.estrellas', ['n' => $r->estrellas])</p>
                                        <blockquote>{{ $r->comentario }}</blockquote>
                                        <figcaption>
                                            <span class="avatar-letras">{{ $r->estudiante->iniciales() }}</span>
                                            <span><b>{{ $r->estudiante->nombre }}</b><small>sobre "{{ $r->habitacion->titulo }}"</small></span>
                                        </figcaption>
                                    </figure>
                                </div>
                            @endforeach
                        </div>
                        <div class="carousel-indicators opiniones-puntos">
                            @foreach ($resenas as $r)
                                <button type="button" data-bs-target="#opiniones" data-bs-slide-to="{{ $loop->index }}" class="{{ $loop->first ? 'active' : '' }}" aria-label="Opinión {{ $loop->iteration }}"></button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>
        @endif

        <!-- vivir en cusco: fotos en mosaico y consejos para quien llega -->
        <section class="seccion fondo-blanco">
            <div class="contenedor">
                <div class="row g-4 g-lg-5 align-items-center">
                    <div class="col-lg-5 revelar">
                        <span class="sobretitulo">Tu nueva ciudad</span>
                        <h2 class="titulo-grande">Cusco te recibe, <em>nosotros te orientamos</em></h2>
                        <p class="texto-suave">Llegar de provincia a una ciudad nueva es más fácil cuando alguien te cuenta lo básico. Esto es lo que les decimos a todos los que recién llegan.</p>
                        <ol class="consejos">
                            <li><b>La altura</b><span>Cusco está a unos 3 400 m. Los primeros días camina despacio, come ligero y toma bastante agua.</span></li>
                            <li><b>El frío de la noche</b><span>De día hace sol, pero las noches son frías casi todo el año. Pregunta si el cuarto tiene agua caliente.</span></li>
                            <li><b>Visita antes de pagar</b><span>Nunca mandes un adelanto por un cuarto que no viste. En TAMPU la visita se pide desde la página.</span></li>
                        </ol>
                    </div>
                    <div class="col-lg-7 revelar">
                        <div class="mosaico">
                            <figure class="mosaico-alto">
                                <img src="{{ asset('img/cusco/plaza.jpg') }}" alt="Plaza de Armas del Cusco" loading="lazy">
                                <figcaption>Plaza de Armas</figcaption>
                            </figure>
                            <figure>
                                <img src="{{ asset('img/cusco/san-blas.jpg') }}" alt="Barrio de San Blas" loading="lazy">
                                <figcaption>San Blas</figcaption>
                            </figure>
                            <figure>
                                <img src="{{ asset('img/cusco/cuesta-san-blas.jpg') }}" alt="Cuesta de San Blas" loading="lazy">
                                <figcaption>Cuesta de San Blas</figcaption>
                            </figure>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- preguntas frecuentes -->
        <section class="seccion">
            <div class="contenedor">
                <div class="row g-4 g-lg-5">
                    <div class="col-lg-4 revelar">
                        <span class="sobretitulo">Preguntas frecuentes</span>
                        <h2 class="titulo-grande">Lo que todos <em>preguntan</em></h2>
                        <p class="texto-suave">Si tu duda no está aquí, escríbenos o pregúntale al asistente del botón de abajo.</p>
                        <a href="{{ route('contacto') }}" class="btn btn-borde mt-3">Escríbenos <i class="bi bi-arrow-right"></i></a>
                    </div>
                    <div class="col-lg-8 revelar">
                        <div class="accordion preguntas" id="preguntas">
                            @foreach ([
                                ['¿Usar TAMPU cuesta algo?', 'No. Buscar cuartos, postular a trabajos y publicar es gratis para estudiantes, arrendadores y empresas.'],
                                ['¿Cómo sé que el arrendador es real?', 'Antes de publicar, el administrador revisa el DNI o RUC de cada cuenta. Solo las cuentas verificadas aparecen en la página.'],
                                ['¿Qué hago si me piden un adelanto sin ver el cuarto?', 'No lo pagues. Pide la visita desde la página y usa el botón "Reportar" en la publicación. El administrador lo revisa.'],
                                ['¿Cómo funciona el filtro por horario?', 'Marcas en tu panel los turnos en los que tienes clases. En Trabajos puedes ver solo las ofertas que no se cruzan con ellos.'],
                                ['¿Cuándo veo el celular del arrendador?', 'Cuando el arrendador acepta tu solicitud de visita. Así tus datos y los suyos quedan protegidos.'],
                                ['¿Puedo instalar TAMPU en mi celular?', 'Sí. Desde el navegador del celular elige "Instalar app" o "Agregar a pantalla de inicio" y se abre como una aplicación.'],
                            ] as [$pregunta, $respuesta])
                                <div class="accordion-item">
                                    <h3 class="accordion-header">
                                        <button class="accordion-button {{ $loop->first ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#pregunta{{ $loop->index }}" aria-expanded="{{ $loop->first ? 'true' : 'false' }}">
                                            <span class="pregunta-numero">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span> {{ $pregunta }}
                                        </button>
                                    </h3>
                                    <div id="pregunta{{ $loop->index }}" class="accordion-collapse collapse {{ $loop->first ? 'show' : '' }}" data-bs-parent="#preguntas">
                                        <div class="accordion-body">{{ $respuesta }}</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- boletin y app en el celular -->
        <section class="seccion seccion-app" id="boletin">
            <div class="contenedor">
                <div class="row g-5 align-items-center">
                    <div class="col-lg-5 revelar">
                        <div class="celular-escena">
                            <div class="celular">
                                <img src="{{ asset('img/app-celular.jpg') }}?v={{ @filemtime(public_path('img/app-celular.jpg')) }}" alt="TAMPU abierto en un celular">
                            </div>
                            <div class="globo-flotante globo-app flotar-lento">
                                <i class="bi bi-bell-fill"></i>
                                <div><b>Aviso de TAMPU</b><small>Publicaron un cuarto como el que buscas</small></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-7 revelar">
                        <span class="sobretitulo">En tu bolsillo</span>
                        <h2 class="titulo-grande">Lleva TAMPU <em>en tu celular</em></h2>
                        <p class="texto-suave">Instálala como app desde el navegador y recibe los avisos de tus visitas y postulaciones. Si quieres, también te avisamos por correo cuando haya cuartos nuevos.</p>
                        <form action="{{ route('boletin') }}" method="POST" class="form-boletin">
                            @csrf
                            <label for="correoBoletin" class="visually-hidden">Tu correo</label>
                            <input type="email" id="correoBoletin" name="email" placeholder="tu correo electrónico" required maxlength="100">
                            <button type="submit" class="btn">Avísame <i class="bi bi-arrow-right"></i></button>
                        </form>
                        @include('partials.errores')
                        <div class="app-ventajas">
                            <span><i class="bi bi-lightning-charge"></i> Abre al instante</span>
                            <span><i class="bi bi-bell"></i> Avisos de visitas</span>
                            <span><i class="bi bi-wifi-off"></i> Funciona con mala señal</span>
                        </div>
                        <button type="button" class="btn btn-borde mt-4 oculto" data-instalar><i class="bi bi-phone"></i> Instalar la app</button>
                    </div>
                </div>
            </div>
        </section>

        <!-- llamado para arrendadores y empresas -->
        <section class="banda-cta" style="--fondo-img: url('{{ asset('img/cusco/catedral.jpg') }}')">
            <div class="contenedor revelar">
                <div>
                    <h2>¿Tienes un cuarto o un trabajo <em>para estudiantes?</em></h2>
                    <p>Publica gratis. Verificamos tu cuenta y los estudiantes te escriben directamente.</p>
                    <a href="{{ route('registro') }}" class="btn btn-grande btn-claro">Publicar gratis</a>
                </div>
                @include('partials.modelo-3d', [
                    'modelo' => 'modelos/casa.glb',
                    'poster' => 'img/3d/casa.webp',
                    'alt' => 'Casa cusqueña de adobe con balcón y base de piedra inca',
                    'clase' => 'banda-ilustracion',
                    'orbita' => '28deg 64deg 100%',
                    'puntos' => [
                        ['-0.6 1.0 0.36', 'Puerta propia', 'Los estudiantes valoran entrar sin depender del horario del dueño.'],
                        ['0.15 1.72 0.72', 'Fotos reales', 'Sube fotos del cuarto y del balcón: así te escriben más.'],
                        ['0 0.3 0.66', 'Dirección exacta', 'Marca el punto en el mapa: el estudiante ve qué tan lejos queda su universidad.'],
                    ],
                ])
            </div>
        </section>
    </main>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="{{ asset('js/mapa.js') }}?v={{ filemtime(public_path('js/mapa.js')) }}"></script>
    <script src="{{ asset('js/modelos.js') }}?v={{ filemtime(public_path('js/modelos.js')) }}"></script>
    <script src="{{ asset('js/scroll3d.js') }}?v={{ filemtime(public_path('js/scroll3d.js')) }}"></script>
@endpush
