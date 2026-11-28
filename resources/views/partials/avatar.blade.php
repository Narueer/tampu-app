{{-- foto de la persona, o sus iniciales si no subió foto --}}
@if ($u->foto)
    <img src="{{ $u->fotoUrl() }}" alt="" class="{{ $clase ?? 'avatar-chico' }}">
@else
    <span class="{{ $clase ?? 'avatar-chico' }} avatar-letras" aria-hidden="true">{{ $u->iniciales() }}</span>
@endif
