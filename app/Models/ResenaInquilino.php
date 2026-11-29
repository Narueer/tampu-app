<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// reseña que el arrendador deja al estudiante que vivió en su cuarto
class ResenaInquilino extends Model
{
    protected $table = 'resenas_inquilino';

    protected $fillable = ['solicitud_id', 'arrendador_id', 'estudiante_id', 'estrellas', 'puntual', 'cuidadoso', 'respetuoso', 'comentario'];

    protected function casts(): array
    {
        return ['puntual' => 'boolean', 'cuidadoso' => 'boolean', 'respetuoso' => 'boolean'];
    }

    public function arrendador()
    {
        return $this->belongsTo(Usuario::class, 'arrendador_id');
    }

    // resumen de la reputación de un estudiante: promedio, cantidad y sellos
    public static function de(int $estudianteId): ?array
    {
        $r = self::where('estudiante_id', $estudianteId)->get();
        if ($r->isEmpty()) {
            return null;
        }
        $sellos = [];
        foreach (['puntual' => 'Paga puntual', 'cuidadoso' => 'Cuida el cuarto', 'respetuoso' => 'Buen vecino'] as $campo => $texto) {
            if ($r->where($campo, true)->count() / $r->count() >= .75) {
                $sellos[] = $texto;
            }
        }

        return ['promedio' => round($r->avg('estrellas'), 1), 'total' => $r->count(), 'sellos' => $sellos];
    }
}
