<?php

namespace App\Support;

// "Llegué a Cusco": lista de lo que conviene hacer los primeros días
class Llegada
{
    // sección => [icono, [clave => [título, detalle, enlace?, texto del enlace?]]]
    const PASOS = [
        'Antes de viajar' => ['bag-check', [
            'cuarto' => ['Ten un cuarto (o al menos visitas agendadas)', 'Busca desde casa y pide visitas para tus primeros días. Nunca pagues adelantos sin ver el cuarto.', 'habitaciones.index', 'Buscar cuarto'],
            'presupuesto' => ['Arma tu presupuesto del mes', 'Cuánto tienes, cuánto puedes pagar de cuarto y cuánto te queda para comida y pasajes.', 'calculadora', 'Armar presupuesto'],
            'abrigo' => ['Lleva ropa de abrigo', 'En Cusco hace frío en la noche y en la madrugada, sobre todo entre mayo y agosto. Una casaca gruesa y una frazada extra ayudan mucho.'],
            'documentos' => ['DNI y documentos de la universidad', 'Lleva tu DNI, la constancia de ingreso y copias. Guarda fotos de todo en tu celular.'],
        ]],
        'Los primeros días' => ['heart-pulse', [
            'soroche' => ['Cuídate del soroche (mal de altura)', 'Cusco está a unos 3400 m. Los primeros dos días descansa, toma mucha agua, come ligero y evita el alcohol. Si te falta mucho el aire o el dolor no pasa, ve a un centro de salud.'],
            'chip' => ['Ten saldo e internet en tu celular', 'Para mapas, el chat de TAMPU y los avisos. Activa las notificaciones de TAMPU para enterarte de tus visitas.'],
            'emergencias' => ['Guarda los números de emergencia', 'Policía 105 · Bomberos 116 · SAMU (ambulancia) 106 · Violencia familiar 100 · Salud y salud mental 113 (opción 5).'],
            'familia' => ['Avisa a tu familia dónde vives', 'Comparte la dirección de tu cuarto y el celular del arrendador con alguien de confianza.'],
        ]],
        'Tu cuarto' => ['house-check', [
            'visita' => ['Revisa el cuarto antes de pagar', 'Agua caliente, ventana, cerradura, enchufes, wifi y ruido de noche. Pregunta qué incluye el precio.', 'habitaciones.index', 'Ver cuartos'],
            'contrato' => ['Firma un contrato simple', 'Con el precio, la fecha de pago y la garantía. TAMPU te arma uno modelo cuando aceptan tu visita.'],
            'recibos' => ['Pide recibo por cada pago', 'Si tu arrendador usa TAMPU, te llega el recibo con QR a tu panel.'],
            'roomie' => ['¿Compartir? Busca roomie', 'Compartir cuarto o depa baja mucho el gasto.', 'roomies.index', 'Ver roomies'],
        ]],
        'Universidad y estudios' => ['mortarboard', [
            'carne' => ['Tramita tu carné universitario', 'Pregunta en tu universidad cómo sacarlo: con él pagas medio pasaje y tienes descuentos.'],
            'horario' => ['Registra tu horario de clases en TAMPU', 'Así solo ves trabajos que no chocan con tus clases.', 'estudiante.panel', 'Ir a mi panel'],
            'planificador' => ['Anota tus exámenes y entregas', 'Te avisamos un día antes, y cada domingo te llega el plan de tu semana.', 'calendario', 'Abrir mi planificador'],
            'seguro' => ['Averigua tu seguro de salud', 'Pregunta en tu universidad si tienes seguro de salud o cómo afiliarte al SIS. Ten a mano dónde atenderte.'],
        ]],
        'Moverte y ahorrar' => ['bus-front', [
            'bus' => ['Aprende qué bus te lleva a la universidad', 'En la página de cada cuarto ves las líneas que pasan cerca y cuántos minutos demoras.'],
            'mercado' => ['Compra en el mercado', 'Frutas, verduras y menú del día salen más baratos que en el centro histórico.'],
            'cosas' => ['Consigue cosas de segunda mano', 'Colchón, escritorio, terma o libros de estudiantes que se van.', 'bolsa.index', 'Ver la bolsa'],
            'trabajo' => ['Si necesitas, busca un trabajo compatible', 'Por horas o fines de semana, que respete tus clases.', 'trabajos.index', 'Ver trabajos'],
        ]],
    ];

    public static function total(): int
    {
        return array_sum(array_map(fn ($s) => count($s[1]), self::PASOS));
    }

    public static function claves(): array
    {
        return array_merge(...array_map(fn ($s) => array_keys($s[1]), array_values(self::PASOS)));
    }
}
