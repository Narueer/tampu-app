<?php

namespace App\Http\Controllers;

use App\Support\Salud;
use Illuminate\Http\Request;

// Admin → Salud del sistema: un botón que revisa que todo funcione
class SaludController extends Controller
{
    public function index(Request $request)
    {
        $resultados = $request->boolean('revisar') ? Salud::revisar() : null;

        return view('admin.salud', ['resultados' => $resultados, 'resumen' => $resultados ? Salud::resumen($resultados) : null]);
    }

    // te manda un aviso de prueba (campanita + celular + correo) para ver que llegan
    public function avisoPrueba(Request $request)
    {
        \App\Notifications\Aviso::enviar($request->user(), 'Aviso de prueba: si ves esto, los avisos funcionan 🎉', route('admin.salud'), 'bell-fill',
            'Aviso de prueba de TAMPU', ['Si te llegó este correo, el envío de correos funciona.', 'Si también te sonó el celular, las notificaciones push funcionan.'], 'Ver la salud del sistema');

        return back()->with('ok', 'Aviso de prueba enviado: revisa la campanita, tu celular y tu correo.');
    }
}
