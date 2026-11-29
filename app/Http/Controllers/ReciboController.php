<?php

namespace App\Http\Controllers;

use App\Models\Documento;
use App\Models\Recibo;
use App\Models\Solicitud;
use App\Notifications\Aviso;
use App\Support\Qr;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// recibos de pago del alquiler y contrato modelo, entre arrendador y estudiante
class ReciboController extends Controller
{
    // arrendador: sus inquilinos (visitas aceptadas) y los recibos que emitió
    public function index(Request $request)
    {
        $yo = $request->user();
        $inquilinos = Solicitud::with(['habitacion', 'estudiante'])
            ->where('estado', 'aceptada')
            ->whereHas('habitacion', fn ($q) => $q->where('usuario_id', $yo->id))
            ->with('resenaInquilino')->latest('updated_at')->get()
            ->each(fn ($s) => $s->pagado = $s->pagoDelMes());
        $recibos = Recibo::with(['estudiante', 'habitacion'])->where('arrendador_id', $yo->id)->latest('pagado_el')->latest('id')->paginate(20);
        $esteMes = Recibo::where('arrendador_id', $yo->id)->whereNull('anulado_at')
            ->whereBetween('pagado_el', [now()->startOfMonth(), now()->endOfMonth()])->sum('monto');

        return view('arrendador.recibos', compact('inquilinos', 'recibos', 'esteMes'));
    }

    public function guardar(Request $request, Solicitud $solicitud)
    {
        $yo = $request->user();
        abort_unless($solicitud->estado === 'aceptada' && $solicitud->habitacion->usuario_id === $yo->id, 403);
        $datos = $request->validate([
            'monto' => ['required', 'numeric', 'min:1', 'max:20000'],
            'concepto' => ['required', 'string', 'max:120'],
            'metodo' => ['required', Rule::in(array_keys(Recibo::METODOS))],
            'pagado_el' => ['required', 'date', 'before_or_equal:today', 'after:2020-01-01'],
            'nota' => ['nullable', 'string', 'max:200'],
        ]);

        $recibo = Recibo::create($datos + [
            'solicitud_id' => $solicitud->id,
            'habitacion_id' => $solicitud->habitacion_id,
            'arrendador_id' => $yo->id,
            'estudiante_id' => $solicitud->usuario_id,
            'numero' => (int) Recibo::where('arrendador_id', $yo->id)->max('numero') + 1,
        ]);
        $this->documentoDe($recibo);

        // en el planificador del estudiante, el pago de esa fecha queda como hecho
        $solicitud->estudiante->actividades()->where('tipo', 'pago')->where('repetir', 'no')->where('hecha', false)
            ->whereBetween('fecha', [$recibo->pagado_el->copy()->subDays(10), $recibo->pagado_el->copy()->addDays(10)])
            ->update(['hecha' => true]);

        Aviso::enviar($solicitud->estudiante,
            $yo->nombre . ' registró tu pago de S/ ' . number_format((float) $recibo->monto, 2) . ': ya tienes tu recibo',
            route('recibos.pdf', $recibo), 'receipt', 'Tu recibo de pago está listo',
            ['Concepto: ' . $recibo->concepto, 'Monto: S/ ' . number_format((float) $recibo->monto, 2) . ' (' . Recibo::METODOS[$recibo->metodo] . ')', 'Lo puedes descargar cuando quieras desde tu panel. Tiene un QR para comprobar que es auténtico.'],
            'Descargar mi recibo');

        return back()->with('ok', 'Recibo ' . $recibo->serie() . ' emitido. El estudiante ya lo tiene en su panel.');
    }

    public function anular(Request $request, Recibo $recibo)
    {
        abort_unless($recibo->arrendador_id === $request->user()->id, 403);
        $recibo->update(['anulado_at' => now()]);
        Documento::where('tipo', 'recibo')->where('referencia_id', $recibo->id)->update(['revocado_at' => now(), 'motivo_revocacion' => 'el arrendador lo anuló']);

        return back()->with('ok', 'Recibo ' . $recibo->serie() . ' anulado. Su QR ahora dice que no es válido.');
    }

    public function pdf(Request $request, Recibo $recibo)
    {
        $yo = $request->user();
        abort_unless(in_array($yo->id, [$recibo->arrendador_id, $recibo->estudiante_id]) || $yo->rol === 'admin', 403);
        $recibo->load('habitacion', 'arrendador', 'estudiante');
        $documento = $this->documentoDe($recibo);
        $documento->increment('descargas');

        return Pdf::setOption(['isFontSubsettingEnabled' => true])->loadView('pdf.recibo', [
            'recibo' => $recibo,
            'codigo' => $documento->codigo,
            'verificar' => $documento->url(),
            'qr' => Qr::dataUri($documento->url()),
        ])->download('recibo-' . $recibo->serie() . '.pdf');
    }

    // día de pago y renta de un inquilino (para el recordatorio mensual)
    public function cobro(Request $request, Solicitud $solicitud)
    {
        abort_unless($solicitud->estado === 'aceptada' && $solicitud->habitacion->usuario_id === $request->user()->id, 403);
        $datos = $request->validate([
            'dia_pago' => ['nullable', 'integer', 'min:1', 'max:28'],
            'renta' => ['nullable', 'numeric', 'min:1', 'max:20000'],
        ]);
        $solicitud->update($datos);

        return back()->with('ok', $datos['dia_pago'] ?? null
            ? 'Listo: un día antes del ' . $datos['dia_pago'] . ' de cada mes le recordaremos el pago a ' . explode(' ', $solicitud->estudiante->nombre)[0] . '.'
            : 'Recordatorio de pago desactivado.');
    }

    // el arrendador califica al estudiante como inquilino
    public function calificar(Request $request, Solicitud $solicitud)
    {
        $yo = $request->user();
        abort_unless($solicitud->estado === 'aceptada' && $solicitud->habitacion->usuario_id === $yo->id, 403);
        $datos = $request->validate([
            'estrellas' => ['required', 'integer', 'min:1', 'max:5'],
            'comentario' => ['nullable', 'string', 'max:300'],
        ]);
        \App\Models\ResenaInquilino::updateOrCreate(['solicitud_id' => $solicitud->id], $datos + [
            'arrendador_id' => $yo->id,
            'estudiante_id' => $solicitud->usuario_id,
            'puntual' => $request->boolean('puntual'),
            'cuidadoso' => $request->boolean('cuidadoso'),
            'respetuoso' => $request->boolean('respetuoso'),
        ]);
        $solicitud->estudiante->notify(new Aviso($yo->nombre . ' dejó una reseña sobre ti como inquilino (' . $datos['estrellas'] . ' ★). Suma a tu reputación para tu próximo cuarto.', route('perfil'), 'star'));

        return back()->with('ok', '¡Gracias! Tu reseña ayuda a otros arrendadores y premia a los buenos inquilinos.');
    }

    // ---------------------------------------------------------------- contrato modelo
    public function contrato(Request $request, Solicitud $solicitud)
    {
        $this->puedeContrato($request, $solicitud);
        $h = $solicitud->habitacion;
        $previo = Documento::where('tipo', 'contrato')->where('referencia_id', $solicitud->id)->first();

        return view('contrato', [
            'solicitud' => $solicitud,
            'h' => $h,
            'previo' => $previo?->datos['condiciones'] ?? null,
        ]);
    }

    public function contratoPdf(Request $request, Solicitud $solicitud)
    {
        $this->puedeContrato($request, $solicitud);
        $h = $solicitud->habitacion->load('arrendador');
        $c = $request->validate([
            'inicio' => ['required', 'date'],
            'meses' => ['required', 'integer', 'min:1', 'max:24'],
            'renta' => ['required', 'numeric', 'min:1', 'max:20000'],
            'dia_pago' => ['required', 'integer', 'min:1', 'max:28'],
            'garantia' => ['nullable', 'numeric', 'min:0', 'max:20000'],
            'incluye' => ['nullable', 'array'],
            'incluye.*' => ['string', 'max:40'],
            'reglas' => ['nullable', 'array'],
            'reglas.*' => ['string', 'max:80'],
            'aviso_dias' => ['required', 'integer', 'in:15,30,60'],
            'extra' => ['nullable', 'string', 'max:600'],
        ]);
        $c['fin'] = \Illuminate\Support\Carbon::parse($c['inicio'])->addMonthsNoOverflow((int) $c['meses'])->subDay()->toDateString();
        // lo acordado en el contrato sirve para recordar el pago cada mes
        $solicitud->update(['dia_pago' => (int) $c['dia_pago'], 'renta' => (float) $c['renta']]);

        $documento = Documento::firstOrCreate(
            ['tipo' => 'contrato', 'referencia_id' => $solicitud->id],
            ['codigo' => Documento::nuevoCodigo('contrato'), 'usuario_id' => $solicitud->usuario_id, 'datos' => []]
        );
        $documento->update([
            'revocado_at' => null,
            'datos' => [
                'estudiante' => $solicitud->estudiante->nombre, 'dni' => $solicitud->estudiante->dni,
                'contraparte' => $h->arrendador->nombre, 'que' => $h->titulo, 'donde' => $h->distrito,
                'aceptada' => now()->toIso8601String(),
                'extra' => 'Del ' . \Illuminate\Support\Carbon::parse($c['inicio'])->format('d/m/Y') . ' al ' . \Illuminate\Support\Carbon::parse($c['fin'])->format('d/m/Y') . ' · S/ ' . number_format((float) $c['renta'], 2) . ' al mes',
                'condiciones' => $c,
            ],
        ]);
        $documento->increment('descargas');

        return Pdf::setOption(['isFontSubsettingEnabled' => true])->loadView('pdf.contrato', [
            'solicitud' => $solicitud, 'h' => $h, 'c' => $c,
            'arrendador' => $h->arrendador, 'estudiante' => $solicitud->estudiante,
            'codigo' => $documento->codigo, 'verificar' => $documento->url(), 'qr' => Qr::dataUri($documento->url()),
        ])->download('contrato-alquiler-' . $solicitud->id . '.pdf');
    }

    private function puedeContrato(Request $request, Solicitud $solicitud): void
    {
        abort_unless($solicitud->estado === 'aceptada', 404);
        abort_unless(in_array($request->user()->id, [$solicitud->usuario_id, $solicitud->habitacion->usuario_id]), 403);
    }

    private function documentoDe(Recibo $recibo): Documento
    {
        $documento = Documento::firstOrCreate(
            ['tipo' => 'recibo', 'referencia_id' => $recibo->id],
            ['codigo' => Documento::nuevoCodigo('recibo'), 'usuario_id' => $recibo->estudiante_id, 'datos' => [
                'estudiante' => $recibo->estudiante->nombre, 'dni' => $recibo->estudiante->dni,
                'contraparte' => $recibo->arrendador->nombre, 'que' => $recibo->habitacion->titulo, 'donde' => $recibo->habitacion->distrito,
                'aceptada' => $recibo->pagado_el->toIso8601String(),
                'extra' => $recibo->serie() . ' · ' . $recibo->concepto . ' · S/ ' . number_format((float) $recibo->monto, 2) . ' (' . Recibo::METODOS[$recibo->metodo] . ')',
            ]]
        );
        if ($recibo->anulado_at && ! $documento->revocado_at) {
            $documento->update(['revocado_at' => $recibo->anulado_at, 'motivo_revocacion' => 'el arrendador lo anuló']);
        }

        return $documento;
    }
}
