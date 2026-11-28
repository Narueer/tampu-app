<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// recibo de pago del alquiler, emitido por el arrendador desde TAMPU
class Recibo extends Model
{
    protected $table = 'recibos';

    protected $fillable = ['solicitud_id', 'habitacion_id', 'arrendador_id', 'estudiante_id', 'numero', 'monto', 'concepto', 'metodo', 'pagado_el', 'nota', 'anulado_at'];

    const METODOS = ['efectivo' => 'Efectivo', 'yape' => 'Yape', 'plin' => 'Plin', 'transferencia' => 'Transferencia bancaria'];

    protected function casts(): array
    {
        return ['monto' => 'decimal:2', 'pagado_el' => 'date', 'anulado_at' => 'datetime'];
    }

    public function solicitud()
    {
        return $this->belongsTo(Solicitud::class);
    }

    public function habitacion()
    {
        return $this->belongsTo(Habitacion::class);
    }

    public function arrendador()
    {
        return $this->belongsTo(Usuario::class, 'arrendador_id');
    }

    public function estudiante()
    {
        return $this->belongsTo(Usuario::class, 'estudiante_id');
    }

    public function serie(): string
    {
        return 'R' . str_pad((string) $this->arrendador_id, 3, '0', STR_PAD_LEFT) . '-' . str_pad((string) $this->numero, 5, '0', STR_PAD_LEFT);
    }

    // "trescientos treinta con 00/100 soles", como en los recibos de papel
    public static function enLetras(float $monto): string
    {
        $entero = (int) floor($monto);
        $centimos = (int) round(($monto - $entero) * 100);

        return ucfirst(trim(self::numeroALetras($entero))) . ' con ' . str_pad((string) $centimos, 2, '0', STR_PAD_LEFT) . '/100 soles';
    }

    private static function numeroALetras(int $n): string
    {
        $unidades = ['', 'uno', 'dos', 'tres', 'cuatro', 'cinco', 'seis', 'siete', 'ocho', 'nueve', 'diez', 'once', 'doce', 'trece', 'catorce', 'quince',
            'dieciséis', 'diecisiete', 'dieciocho', 'diecinueve', 'veinte', 'veintiuno', 'veintidós', 'veintitrés', 'veinticuatro', 'veinticinco',
            'veintiséis', 'veintisiete', 'veintiocho', 'veintinueve'];
        $decenas = ['', '', '', 'treinta', 'cuarenta', 'cincuenta', 'sesenta', 'setenta', 'ochenta', 'noventa'];
        $centenas = ['', 'ciento', 'doscientos', 'trescientos', 'cuatrocientos', 'quinientos', 'seiscientos', 'setecientos', 'ochocientos', 'novecientos'];

        if ($n === 0) {
            return 'cero';
        }
        if ($n >= 1000000) {
            $m = intdiv($n, 1000000);

            return ($m === 1 ? 'un millón' : self::numeroALetras($m) . ' millones') . ($n % 1000000 ? ' ' . self::numeroALetras($n % 1000000) : '');
        }
        if ($n >= 1000) {
            $m = intdiv($n, 1000);

            return ($m === 1 ? 'mil' : self::numeroALetras($m) . ' mil') . ($n % 1000 ? ' ' . self::numeroALetras($n % 1000) : '');
        }
        if ($n >= 100) {
            return $n === 100 ? 'cien' : $centenas[intdiv($n, 100)] . ($n % 100 ? ' ' . self::numeroALetras($n % 100) : '');
        }
        if ($n < 30) {
            return $unidades[$n];
        }

        return $decenas[intdiv($n, 10)] . ($n % 10 ? ' y ' . $unidades[$n % 10] : '');
    }
}
