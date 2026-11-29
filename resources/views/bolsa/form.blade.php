@extends('layouts.app')

@section('titulo', $articulo->exists ? 'Editar publicación' : 'Publicar en la bolsa')

@section('contenido')
    <main class="contenedor">
        <form class="caja formulario-ancho bolsa-form" action="{{ $articulo->exists ? route('bolsa.actualizar', $articulo) : route('bolsa.guardar') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @if ($articulo->exists) @method('PUT') @endif
            <a href="{{ route('bolsa.index') }}" class="volver"><i class="bi bi-arrow-left"></i> Bolsa de cosas usadas</a>
            <h1 class="titulo-pagina">{{ $articulo->exists ? 'Editar' : '¿Qué quieres' }} <em>{{ $articulo->exists ? 'publicación' : 'dejar?' }}</em></h1>
            <p class="texto-suave">Los interesados te escriben por el chat de TAMPU: tu celular no se muestra.</p>

            @include('partials.errores')

            <label for="titulo">¿Qué es?</label>
            <input id="titulo" name="titulo" maxlength="80" required value="{{ old('titulo', $articulo->titulo) }}" placeholder="Ej: Colchón de 1.5 plazas, escritorio, terma eléctrica">

            <label>Categoría</label>
            <div class="bolsa-cat-elegir">
                @foreach (\App\Models\Articulo::CATEGORIAS as $c => [$nombre, $icono])
                    <label class="opcion-tarjeta"><input type="radio" name="categoria" value="{{ $c }}" @checked(old('categoria', $articulo->categoria) === $c) required><span><i class="bi bi-{{ $icono }}"></i> {{ $nombre }}</span></label>
                @endforeach
            </div>

            <div class="fila">
                <div>
                    <label for="precio">Precio (S/)</label>
                    <input type="number" id="precio" name="precio" min="0" max="5000" step="1" value="{{ old('precio', $articulo->exists && ! $articulo->gratis() ? (int) $articulo->precio : '') }}" placeholder="Ej: 80">
                    <label class="check-linea"><input type="checkbox" name="regalo" value="1" id="regalo" @checked(old('regalo', $articulo->exists && $articulo->gratis()))> Lo regalo 🎁</label>
                </div>
                <div>
                    <label for="estado">Estado</label>
                    <select id="estado" name="estado">
                        @foreach (\App\Models\Articulo::ESTADOS as $v => $t)<option value="{{ $v }}" @selected(old('estado', $articulo->estado) === $v)>{{ $t }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="distrito">¿Dónde se recoge?</label>
                    <select id="distrito" name="distrito" required>
                        @foreach ($distritos as $d)<option @selected(old('distrito', $articulo->distrito ?? auth()->user()->distrito) === $d)>{{ $d }}</option>@endforeach
                    </select>
                </div>
            </div>

            <label for="descripcion">Detalles <span class="texto-suave">(opcional)</span></label>
            <textarea id="descripcion" name="descripcion" rows="3" maxlength="500" placeholder="Medidas, cuánto uso tiene, si hay que recogerlo antes de una fecha…">{{ old('descripcion', $articulo->descripcion) }}</textarea>

            <label for="foto">Foto <span class="texto-suave">(opcional, hasta 3 MB)</span></label>
            @if ($articulo->fotoUrl())<img src="{{ $articulo->fotoUrl() }}" alt="" class="bolsa-foto-actual">@endif
            <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">

            <button class="btn" data-cargando="Guardando…">{{ $articulo->exists ? 'Guardar cambios' : 'Publicar' }}</button>
        </form>
    </main>
    <script>
        document.getElementById('regalo').addEventListener('change', function () { var p = document.getElementById('precio'); p.disabled = this.checked; if (this.checked) p.value = ''; });
        if (document.getElementById('regalo').checked) document.getElementById('precio').disabled = true;
    </script>
@endsection
