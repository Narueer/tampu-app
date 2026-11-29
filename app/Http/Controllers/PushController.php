<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

// notificaciones en el celular: guardar/quitar la suscripción y decirle al service worker qué mostrar
class PushController extends Controller
{
    public function suscribir(Request $request)
    {
        $datos = $request->validate([
            'endpoint' => ['required', 'url', 'max:600', 'starts_with:https://'],
            'keys.p256dh' => ['nullable', 'string', 'max:200'],
            'keys.auth' => ['nullable', 'string', 'max:100'],
        ]);
        $yo = $request->user();
        // un mismo celular puede cambiar de cuenta: la suscripción pasa a la cuenta actual
        \App\Models\SuscripcionPush::where('endpoint', $datos['endpoint'])->where('usuario_id', '!=', $yo->id)->delete();
        $yo->suscripcionesPush()->updateOrCreate(['endpoint' => $datos['endpoint']], [
            'clave_p256dh' => $datos['keys']['p256dh'] ?? null,
            'clave_auth' => $datos['keys']['auth'] ?? null,
        ]);

        return response()->json(['ok' => true]);
    }

    public function quitar(Request $request)
    {
        $request->user()->suscripcionesPush()->where('endpoint', (string) $request->input('endpoint'))->delete();

        return response()->json(['ok' => true]);
    }

    // el service worker pregunta qué decir cuando llega el "toque"
    public function ultimo(Request $request)
    {
        $aviso = $request->user()?->unreadNotifications()->latest()->first();
        if (! $aviso) {
            return response()->json(['titulo' => 'TAMPU', 'texto' => 'Tienes novedades en TAMPU.', 'url' => url('/')]);
        }

        return response()->json([
            'titulo' => 'TAMPU',
            'texto' => $aviso->data['texto'] ?? 'Tienes un aviso nuevo.',
            'url' => $aviso->data['url'] ?? url('/'),
            'etiqueta' => $aviso->id,
        ]);
    }
}
