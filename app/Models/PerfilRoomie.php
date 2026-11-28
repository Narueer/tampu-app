<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// perfil para buscar compañero de cuarto
class PerfilRoomie extends Model
{
    protected $table = 'perfiles_roomie';

    protected $fillable = ['activo', 'universidad', 'presupuesto', 'distritos', 'desde', 'busco', 'estilo', 'sobre_mi'];

    // cómo es para convivir: clave => [texto, icono]
    const ESTILOS = [
        'tranquilo' => ['Tranquilo/a', 'moon-stars'],
        'madrugador' => ['Madrugador/a', 'sunrise'],
        'nocturno' => ['Estudio de noche', 'lamp'],
        'ordenado' => ['Ordenado/a', 'stars'],
        'no_fuma' => ['No fumo', 'slash-circle'],
        'mascotas' => ['Me gustan las mascotas', 'heart'],
        'cocina' => ['Cocino en casa', 'cup-hot'],
        'deporte' => ['Hago deporte', 'bicycle'],
        'musica' => ['Toco o escucho música', 'music-note-beamed'],
        'visitas' => ['Pocas visitas', 'door-closed'],
    ];

    const BUSCO = [
        'companero' => 'Busco con quién buscar un cuarto o depa',
        'cuarto' => 'Ya tengo cuarto o depa y busco con quién compartir',
    ];

    protected function casts(): array
    {
        return ['activo' => 'boolean', 'distritos' => 'array', 'estilo' => 'array', 'desde' => 'date'];
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class);
    }

    // qué tanto coincide con otro perfil (0 a 100), para ordenar la lista
    public function afinidad(?self $otro): int
    {
        if (! $otro) {
            return 0;
        }
        $puntos = 0;
        if ($this->universidad && $this->universidad === $otro->universidad) {
            $puntos += 30;
        }
        $comunes = array_intersect($this->distritos ?? [], $otro->distritos ?? []);
        $puntos += min(30, count($comunes) * 15);
        $dif = abs($this->presupuesto - $otro->presupuesto);
        $puntos += $dif <= 50 ? 20 : ($dif <= 120 ? 10 : 0);
        $puntos += min(20, count(array_intersect($this->estilo ?? [], $otro->estilo ?? [])) * 5);

        return min(100, $puntos);
    }
}
