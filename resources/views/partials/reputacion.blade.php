{{-- reputación del estudiante como inquilino (lo que dijeron otros arrendadores) --}}
@php($rep = \App\Models\ResenaInquilino::de($estudiante->id))
@if ($rep)
    <span class="reputacion" title="Según {{ $rep['total'] }} {{ $rep['total'] === 1 ? 'arrendador' : 'arrendadores' }} que lo tuvieron de inquilino">
        <i class="bi bi-star-fill"></i> {{ number_format($rep['promedio'], 1) }} como inquilino
        @foreach ($rep['sellos'] as $sello)<span class="sello-rep">{{ $sello }}</span>@endforeach
    </span>
@else
    <span class="reputacion nueva"><i class="bi bi-person-check"></i> Aún sin reseñas como inquilino</span>
@endif
