<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // lista de "llegué a Cusco": qué pasos ya marcó el estudiante
        Schema::table('usuarios', function (Blueprint $table) {
            $table->json('llegada')->nullable();
        });

        // bolsa de cosas usadas entre estudiantes
        Schema::create('articulos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $table->string('titulo', 80);
            $table->string('categoria', 20);
            $table->decimal('precio', 8, 2)->default(0);     // 0 = lo regala
            $table->string('estado', 20);                     // como nuevo, buen estado, usado
            $table->string('distrito', 40);
            $table->string('descripcion', 500)->nullable();
            $table->string('foto')->nullable();
            $table->boolean('vendido')->default(false);
            $table->timestamps();
            $table->index(['vendido', 'categoria']);
        });

        // el arrendador califica al estudiante que vivió en su cuarto
        Schema::create('resenas_inquilino', function (Blueprint $table) {
            $table->id();
            $table->foreignId('solicitud_id')->unique()->constrained('solicitudes')->cascadeOnDelete();
            $table->foreignId('arrendador_id')->constrained('usuarios')->cascadeOnDelete();
            $table->foreignId('estudiante_id')->constrained('usuarios')->cascadeOnDelete();
            $table->unsignedTinyInteger('estrellas');
            $table->boolean('puntual')->default(true);
            $table->boolean('cuidadoso')->default(true);
            $table->boolean('respetuoso')->default(true);
            $table->string('comentario', 300)->nullable();
            $table->timestamps();
        });

        // cobro mensual del alquiler (para recordar el pago)
        Schema::table('solicitudes', function (Blueprint $table) {
            $table->unsignedTinyInteger('dia_pago')->nullable();
            $table->decimal('renta', 8, 2)->nullable();
        });

        // desde cuándo está libre un cuarto, y si está destacado
        Schema::table('habitaciones', function (Blueprint $table) {
            $table->date('disponible_desde')->nullable();
            $table->timestamp('destacado_hasta')->nullable();
        });

        // celulares y navegadores que aceptaron notificaciones
        Schema::create('suscripciones_push', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $table->string('endpoint', 600);
            $table->string('clave_p256dh', 200)->nullable();
            $table->string('clave_auth', 100)->nullable();
            $table->timestamps();
            $table->unique('endpoint');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('suscripciones_push');
        Schema::table('habitaciones', fn (Blueprint $t) => $t->dropColumn(['disponible_desde', 'destacado_hasta']));
        Schema::table('solicitudes', fn (Blueprint $t) => $t->dropColumn(['dia_pago', 'renta']));
        Schema::dropIfExists('resenas_inquilino');
        Schema::dropIfExists('articulos');
        Schema::table('usuarios', fn (Blueprint $t) => $t->dropColumn('llegada'));
    }
};
