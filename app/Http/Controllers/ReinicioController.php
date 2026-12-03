<?php

namespace App\Http\Controllers;

use App\Support\Reinicio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

// Admin → Seguridad → Empezar de cero
class ReinicioController extends Controller
{
    public function vaciar(Request $request)
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:120'],
            'dni' => ['required', 'digits:8'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'clave_actual' => ['required', 'string'],
            'confirmar' => ['required', 'in:EMPEZAR DE CERO'],
        ], [
            'confirmar.in' => 'Escribe exactamente EMPEZAR DE CERO.',
            'password.confirmed' => 'Las dos contraseñas nuevas no coinciden.',
        ]);
        if (! Hash::check($datos['clave_actual'], $request->user()->password)) {
            return back()->withErrors(['clave_actual' => 'Tu contraseña actual no es correcta.'])->withInput($request->except('password', 'password_confirmation', 'clave_actual'));
        }

        @set_time_limit(300);
        $r = Reinicio::vaciar($datos['nombre'], $datos['email'], $datos['dni'], $datos['password']);

        Auth::login($r['admin']);
        $request->session()->regenerate();

        return redirect()->route('admin.panel')->with('ok', '¡Listo! TAMPU quedó vacío y ya entraste con tu nueva cuenta de administrador. Se guardó una copia de lo anterior (' . $r['respaldo'] . ') por si la necesitas.');
    }
}
