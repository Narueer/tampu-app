<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // recibos de pago del alquiler que emite el arrendador
        Schema::create('recibos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('solicitud_id')->constrained('solicitudes')->cascadeOnDelete();
            $table->foreignId('habitacion_id')->constrained('habitaciones')->cascadeOnDelete();
            $table->foreignId('arrendador_id')->constrained('usuarios')->cascadeOnDelete();
            $table->foreignId('estudiante_id')->constrained('usuarios')->cascadeOnDelete();
            $table->unsignedInteger('numero');                 // correlativo por arrendador: 1, 2, 3…
            $table->decimal('monto', 8, 2);
            $table->string('concepto', 120);                    // "Alquiler de diciembre 2026"
            $table->string('metodo', 20);                       // efectivo, yape, plin, transferencia
            $table->date('pagado_el');
            $table->string('nota', 200)->nullable();
            $table->timestamp('anulado_at')->nullable();
            $table->timestamps();
            $table->index(['arrendador_id', 'numero']);
        });

        // "avísame de cuartos nuevos": búsquedas guardadas por el estudiante
        Schema::create('alertas_cuartos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $table->json('filtros');
            $table->unsignedBigInteger('ultimo_id')->default(0);   // el último cuarto que ya se le avisó
            $table->timestamp('ultimo_aviso_at')->nullable();
            $table->unsignedInteger('avisos')->default(0);
            $table->timestamps();
        });

        // perfiles para buscar compañero de cuarto
        Schema::create('perfiles_roomie', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->unique()->constrained('usuarios')->cascadeOnDelete();
            $table->boolean('activo')->default(true);
            $table->string('universidad', 40)->nullable();
            $table->unsignedSmallInteger('presupuesto');        // lo máximo que pagaría por su parte
            $table->json('distritos');
            $table->date('desde')->nullable();                  // desde cuándo busca
            $table->string('busco', 20)->default('companero');  // companero (tengo/busco cuarto juntos), cuarto (tengo cuarto y busco quien comparta)
            $table->json('estilo')->nullable();                 // tranquilo, no fumo, mascotas…
            $table->string('sobre_mi', 300)->nullable();
            $table->timestamps();
        });

        // cuántas veces se vio cada cuarto por día (estadísticas del arrendador)
        Schema::create('habitacion_vistas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('habitacion_id')->constrained('habitaciones')->cascadeOnDelete();
            $table->date('fecha');
            $table->unsignedInteger('vistas')->default(0);
            $table->unique(['habitacion_id', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('habitacion_vistas');
        Schema::dropIfExists('perfiles_roomie');
        Schema::dropIfExists('alertas_cuartos');
        Schema::dropIfExists('recibos');
    }
};
