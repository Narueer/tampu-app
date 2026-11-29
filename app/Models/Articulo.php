<?php

namespace App\Models;

use App\Support\Archivos;
use Illuminate\Database\Eloquent\Model;

// algo que un estudiante vende o regala (bolsa de cosas usadas)
class Articulo extends Model
{
    protected $table = 'articulos';

    protected $fillable = ['titulo', 'categoria', 'precio', 'estado', 'distrito', 'descripcion', 'foto', 'vendido'];

    const CATEGORIAS = [
        'cama' => ['Cama y colchón', 'moon'],
        'muebles' => ['Muebles', 'lamp'],
        'cocina' => ['Cocina', 'cup-hot'],
        'electro' => ['Electrodomésticos', 'plug'],
        'tecnologia' => ['Tecnología', 'laptop'],
        'libros' => ['Libros y útiles', 'book'],
        'ropa' => ['Ropa de abrigo', 'snow'],
        'otros' => ['Otros', 'box-seam'],
    ];

    const ESTADOS = ['nuevo' => 'Como nuevo', 'bueno' => 'Buen estado', 'usado' => 'Con uso'];

    protected function casts(): array
    {
        return ['precio' => 'decimal:2', 'vendido' => 'boolean'];
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class);
    }

    public function fotoUrl(): ?string
    {
        return $this->foto ? Archivos::urlFoto($this->foto) : null;
    }

    public function gratis(): bool
    {
        return (float) $this->precio <= 0;
    }
}
