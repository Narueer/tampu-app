<?php

namespace App\Console\Commands;

use App\Support\Salud;
use Illuminate\Console\Command;

class RevisarComando extends Command
{
    protected $signature = 'tampu:revisar {--sin-paginas : no abre las páginas (útil si el servidor no está prendido)}';

    protected $description = 'Revisa que TAMPU funcione: base de datos, correo, archivos, tareas, respaldos y páginas';

    public function handle(): int
    {
        $r = Salud::revisar(! $this->option('sin-paginas'));
        $icono = ['ok' => '<fg=green>✔</>', 'aviso' => '<fg=yellow>!</>', 'falla' => '<fg=red>✘</>'];
        $grupo = null;
        foreach ($r as $f) {
            if ($f['grupo'] !== $grupo) {
                $this->newLine();
                $this->line('<options=bold>' . ($grupo = $f['grupo']) . '</>');
            }
            $this->line('  ' . $icono[$f['estado']] . ' ' . $f['nombre'] . str_repeat(' ', max(1, 32 - mb_strlen($f['nombre']))) . ' ' . $f['detalle']);
        }
        $s = Salud::resumen($r);
        $this->newLine();
        $this->line("Resultado: {$s['ok']} bien, {$s['aviso']} avisos, {$s['falla']} fallas");

        return $s['falla'] ? self::FAILURE : self::SUCCESS;
    }
}
