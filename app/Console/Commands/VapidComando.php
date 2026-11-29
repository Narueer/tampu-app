<?php

namespace App\Console\Commands;

use App\Support\Push;
use Illuminate\Console\Command;

// php artisan tampu:vapid  -> claves para las notificaciones en el celular (se pegan en Render)
class VapidComando extends Command
{
    protected $signature = 'tampu:vapid';

    protected $description = 'Genera las claves VAPID para las notificaciones push';

    public function handle(): int
    {
        $c = Push::generarClaves();
        $this->info('Pega estas dos variables en Render (Environment) y en tu .env. No las compartas:');
        $this->line('VAPID_PUBLICA=' . $c['publica']);
        $this->line('VAPID_PRIVADA=' . $c['privada']);

        return self::SUCCESS;
    }
}
