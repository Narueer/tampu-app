<?php

namespace App\Support;

use App\Models\Usuario;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * "Empezar de cero": deja TAMPU vacío para lanzarlo de verdad.
 * Antes guarda una copia de seguridad completa (se puede volver atrás desde Admin → Seguridad).
 * Borra todos los usuarios, cuartos, trabajos, mensajes, fotos y documentos, y crea la cuenta del nuevo administrador.
 */
class Reinicio
{
    // carpetas de archivos que no se tocan
    const CONSERVAR = ['respaldos'];

    public static function vaciar(string $nombre, string $email, string $dni, string $clave): array
    {
        $respaldo = Respaldo::crear('antes de empezar de cero');

        $tablas = array_values(array_diff(
            array_unique(Schema::getTableListing(Schema::getCurrentSchemaName(), false)),
            ['migrations']
        ));

        // si algo falla a mitad de camino, se vuelve a la copia: nunca queda TAMPU sin administrador
        try {
            if (DB::connection()->getDriverName() === 'pgsql') {
                DB::statement('TRUNCATE TABLE ' . implode(', ', array_map(fn ($t) => '"' . $t . '"', $tablas)) . ' RESTART IDENTITY CASCADE');
            } else {
                Schema::disableForeignKeyConstraints();
                foreach ($tablas as $t) {
                    DB::table($t)->truncate();
                }
                Schema::enableForeignKeyConstraints();
            }
            Cache::flush();

            $admin = Usuario::create([
                'nombre' => $nombre,
                'email' => strtolower($email),
                'dni' => $dni,
                'password' => $clave,
                'rol' => 'admin',
                'verificacion' => 'verificado',
                'email_verificado_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Schema::enableForeignKeyConstraints();
            Respaldo::restaurar($respaldo);
            throw $e;
        }

        // fotos subidas (cuartos, trabajos, perfiles, bolsa) y documentos (DNI, constancias, recibos)
        $archivos = 0;
        foreach (['fotos', 'documentos'] as $disco) {
            try {
                $d = Storage::disk($disco);
                foreach ($d->directories() as $carpeta) {
                    if (! in_array($carpeta, self::CONSERVAR, true)) {
                        $archivos += count($d->allFiles($carpeta));
                        $d->deleteDirectory($carpeta);
                    }
                }
                foreach ($d->files() as $f) {
                    if (! str_starts_with($f, '.')) {
                        $d->delete($f);
                        $archivos++;
                    }
                }
            } catch (\Throwable $e) {
                report($e);   // si un archivo no se puede borrar, los datos igual quedan vacíos
            }
        }

        return ['admin' => $admin, 'respaldo' => basename($respaldo), 'tablas' => count($tablas), 'archivos' => $archivos];
    }
}
