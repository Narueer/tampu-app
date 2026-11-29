<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Solicitud extends Model
{
    protected $table = 'solicitudes';

    protected $fillable = ['habitacion_id', 'usuario_id', 'fecha_visita', 'mensaje', 'estado', 'confirmacion', 'confirmado_at', 'dia_pago', 'renta'];

    protected function casts(): array
    {
        return ['fecha_visita' => 'date', 'confirmado_at' => 'datetime'];
    }

    // ya pasó la visita aceptada y el estudiante todavía no dijo si el cuarto coincide
    public function puedeConfirmar(): bool
    {
        return $this->estado === 'aceptada' && ! $this->confirmacion
            && ($this->fecha_visita->isPast() || $this->fecha_visita->isToday());
    }

    public function habitacion()
    {
        return $this->belongsTo(Habitacion::class);
    }

    public function estudiante()
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function resenaInquilino()
    {
        return $this->hasOne(ResenaInquilino::class);
    }

    // ¿ya hay recibo de este mes? (para saber quién está al día)
    public function pagoDelMes()
    {
        return Recibo::where('solicitud_id', $this->id)->whereNull('anulado_at')
            ->whereBetween('pagado_el', [now('America/Lima')->startOfMonth()->toDateString(), now('America/Lima')->endOfMonth()->toDateString()])->first();
    }
}
