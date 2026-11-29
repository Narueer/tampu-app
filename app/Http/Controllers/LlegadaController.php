<?php

namespace App\Http\Controllers;

use App\Support\Llegada;
use Illuminate\Http\Request;

// "Llegué a Cusco": lista de los primeros días (cualquiera la ve; con cuenta se guarda lo marcado)
class LlegadaController extends Controller
{
    public function index(Request $request)
    {
        $hechos = $request->user()?->llegada ?? [];

        return view('llegada', ['pasos' => Llegada::PASOS, 'hechos' => $hechos, 'total' => Llegada::total()]);
    }

    public function marcar(Request $request)
    {
        $clave = $request->validate(['clave' => ['required', 'in:' . implode(',', Llegada::claves())]])['clave'];
        $yo = $request->user();
        $hechos = $yo->llegada ?? [];
        $hechos = in_array($clave, $hechos) ? array_values(array_diff($hechos, [$clave])) : array_merge($hechos, [$clave]);
        $yo->forceFill(['llegada' => $hechos])->save();

        return response()->json(['ok' => true, 'hechos' => count($hechos), 'total' => Llegada::total()]);
    }
}
