<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// un navegador o celular que aceptó recibir notificaciones de TAMPU
class SuscripcionPush extends Model
{
    protected $table = 'suscripciones_push';

    protected $fillable = ['endpoint', 'clave_p256dh', 'clave_auth'];
}
