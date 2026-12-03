{{-- cuando todavía no hay cuartos o trabajos publicados (TAMPU recién lanzado) --}}
@php($esCuarto = $tipo === 'cuarto')
<div class="primeros revelar">
    <div class="primeros-icono"><i class="bi bi-{{ $esCuarto ? 'house-heart' : 'briefcase' }}"></i></div>
    <div class="primeros-texto">
        <span class="sobretitulo">TAMPU recién empieza</span>
        <h3>{{ $esCuarto ? 'Sé el primero en publicar tu cuarto' : 'Sé la primera empresa en publicar' }}</h3>
        <p>{{ $esCuarto
            ? 'Si alquilas cuartos o minidepas en Cusco, publícalos gratis. Los estudiantes piden la visita por aquí y te pagan sin adelantos a ciegas.'
            : 'Si buscas personal de medio tiempo o por horas, publica tu oferta gratis. Solo la verán los estudiantes a los que no les choca con sus clases.' }}</p>
        <div class="primeros-botones">
            @guest
                <a href="{{ route('registro') }}" class="btn">{{ $esCuarto ? 'Publicar mi cuarto gratis' : 'Publicar mi oferta gratis' }}</a>
            @else
                @if (auth()->user()->rol === ($esCuarto ? 'arrendador' : 'empleador'))
                    <a href="{{ route($esCuarto ? 'arrendador.habitaciones.create' : 'empleador.trabajos.create') }}" class="btn">{{ $esCuarto ? 'Publicar mi cuarto' : 'Publicar mi oferta' }}</a>
                @endif
            @endguest
            @if ($esCuarto)
                <a href="{{ auth()->check() ? route('habitaciones.index') . '#alertaBusqueda' : route('registro') }}" class="btn btn-borde"><i class="bi bi-bell"></i> Avísame cuando haya cuartos</a>
            @else
                <a href="{{ route('llegada') }}" class="btn btn-borde"><i class="bi bi-signpost-split"></i> Recién llegué a Cusco</a>
            @endif
        </div>
    </div>
</div>
