@extends('layouts.app')

@section('titulo', 'Mi perfil de roomie')

@section('contenido')
    <main class="contenedor">
        @include('partials.subnav')
        <form class="caja formulario-ancho roomie-form" action="{{ route('roomies.guardar') }}" method="POST">
            @csrf
            <span class="sobretitulo">Compañero de cuarto</span>
            <h1 class="titulo-pagina">Mi perfil de <em>roomie</em></h1>
            <p class="texto-suave">Cuéntales a otros estudiantes qué buscas. Mostramos tu primer nombre, tu foto, tu universidad y de dónde vienes; tu celular y tu correo nunca se muestran.</p>

            @include('partials.errores')

            <label>¿Qué buscas?</label>
            <div class="roomie-opciones">
                @foreach (\App\Models\PerfilRoomie::BUSCO as $v => $t)
                    <label class="opcion-tarjeta"><input type="radio" name="busco" value="{{ $v }}" @checked(old('busco', $perfil->busco) === $v)><span><i class="bi bi-{{ $v === 'cuarto' ? 'house-check' : 'search-heart' }}"></i> {{ $t }}</span></label>
                @endforeach
            </div>

            <div class="fila">
                <div>
                    <label for="universidad">Universidad o instituto</label>
                    <select id="universidad" name="universidad" data-buscable data-titulo="¿Dónde estudias?" data-icono="bi-mortarboard">
                        <option value="">Prefiero no decir</option>
                        @foreach ($universidades as $clave => $nombre)<option value="{{ $clave }}" @selected(old('universidad', $perfil->universidad) === $clave)>{{ $nombre }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="presupuesto">Lo máximo que pagarías por tu parte (S/ al mes)</label>
                    <input type="number" id="presupuesto" name="presupuesto" min="50" max="3000" step="10" required value="{{ old('presupuesto', $perfil->presupuesto) }}">
                </div>
                <div>
                    <label for="desde">¿Desde cuándo?</label>
                    <input type="month" id="desde" name="desde" value="{{ old('desde', $perfil->desde?->format('Y-m')) }}">
                </div>
            </div>

            <label>¿En qué distritos te gustaría vivir?</label>
            <div class="contrato-chips">
                @foreach ($distritos as $d)
                    <label><input type="checkbox" name="distritos[]" value="{{ $d }}" @checked(in_array($d, old('distritos', $perfil->distritos ?? [])))><span>{{ $d }}</span></label>
                @endforeach
            </div>

            <label>¿Cómo eres para convivir? <small class="texto-suave">(hasta 6)</small></label>
            <div class="contrato-chips">
                @foreach (\App\Models\PerfilRoomie::ESTILOS as $v => [$t, $i])
                    <label><input type="checkbox" name="estilo[]" value="{{ $v }}" @checked(in_array($v, old('estilo', $perfil->estilo ?? [])))><span><i class="bi bi-{{ $i }}"></i> {{ $t }}</span></label>
                @endforeach
            </div>

            <label for="sobre_mi">Sobre ti <small class="texto-suave">(opcional)</small></label>
            <textarea id="sobre_mi" name="sobre_mi" rows="3" maxlength="300" placeholder="Ej: Estudio Ingeniería Civil en la UNSAAC, soy de Sicuani. Busco a alguien tranquilo para compartir un minidepa cerca de la universidad.">{{ old('sobre_mi', $perfil->sobre_mi) }}</textarea>

            <button class="btn acceso-enviar"><i class="bi bi-check2"></i> Publicar mi perfil</button>
        </form>
    </main>
@endsection
