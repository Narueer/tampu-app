<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// búsqueda guardada: cuando se publica un cuarto que coincide, se avisa al estudiante
class AlertaCuarto extends Model
{
    protected $table = 'alertas_cuartos';

    protected $fillable = ['filtros', 'ultimo_id', 'ultimo_aviso_at', 'avisos'];

    protected function casts(): array
    {
        return ['filtros' => 'array', 'ultimo_aviso_at' => 'datetime'];
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class);
    }

    // los mismos filtros que la página de habitaciones
    public function aplicar($consulta)
    {
        $f = $this->filtros;
        if (! empty($f['distrito'])) {
            $consulta->where('distrito', $f['distrito']);
        }
        if (! empty($f['precio_max'])) {
            $consulta->where('precio', '<=', (float) $f['precio_max']);
        }
        if (! empty($f['tipo'])) {
            $consulta->where('tipo', $f['tipo']);
        }
        if (! empty($f['cerca_de'])) {
            \App\Support\Lugares::filtrar($consulta, $f['cerca_de']);
        }

        return $consulta;
    }

    public function descripcion(): string
    {
        $f = $this->filtros;
        $partes = [];
        $partes[] = ! empty($f['tipo']) ? (Habitacion::TIPOS[$f['tipo']] ?? 'Cuartos') : 'Cuartos';
        if (! empty($f['distrito'])) {
            $partes[] = 'en ' . $f['distrito'];
        }
        if (! empty($f['cerca_de'])) {
            $partes[] = 'cerca de ' . (\App\Support\Lugares::UNIVERSIDADES[$f['cerca_de']]['nombre'] ?? $f['cerca_de']);
        }
        if (! empty($f['precio_max'])) {
            $partes[] = 'hasta S/ ' . (int) $f['precio_max'];
        }

        return implode(' ', $partes);
    }

    public function url(): string
    {
        return route('habitaciones.index', array_filter($this->filtros));
    }
}
