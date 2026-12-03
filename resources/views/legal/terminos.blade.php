@extends('layouts.app')

@section('titulo', 'Términos y condiciones')
@section('descripcion', 'Reglas de uso de TAMPU: qué hace la plataforma, qué responde cada usuario y cómo publicar cuartos, trabajos y artículos en Cusco.')

@section('contenido')
    @include('partials.banner', ['titulo' => 'Términos y condiciones', 'texto' => 'Las reglas para que TAMPU sea un lugar seguro para todos.', 'imagen' => 'img/cusco/catedral.jpg'])

    <main class="contenedor legal">
        <aside class="legal-indice caja">
            <b>Contenido</b>
            <a href="#t1">1. Qué es TAMPU</a><a href="#t2">2. Tu cuenta</a><a href="#t3">3. Publicaciones</a><a href="#t4">4. Visitas y pagos</a>
            <a href="#t5">5. Lo que no está permitido</a><a href="#t6">6. Reportes y suspensiones</a><a href="#t7">7. Responsabilidad</a><a href="#t8">8. Cambios y contacto</a>
        </aside>
        <article class="legal-texto caja">
            <p class="legal-fecha">Vigentes desde el {{ config('tampu.legal_fecha') }}</p>
            <p>Al crear una cuenta o usar <b>TAMPU</b> aceptas estas condiciones. Léelas con calma: son cortas y están escritas para que se entiendan.</p>

            <h2 id="t1">1. Qué es TAMPU</h2>
            <p>TAMPU es una plataforma gratuita que conecta a estudiantes que viven o llegan a Cusco con personas que alquilan habitaciones y con negocios que ofrecen trabajos compatibles con los estudios. También ofrece herramientas como el planificador, la calculadora "¿Me alcanza?", la bolsa de cosas usadas y la búsqueda de roomies.</p>
            <p>TAMPU <b>no es dueño</b> de los cuartos ni empleador de nadie: no cobra alquileres, no recibe dinero entre usuarios ni es parte de los contratos que ellos firmen.</p>

            <h2 id="t2">2. Tu cuenta</h2>
            <ul>
                <li>Debes tener al menos 16 años. Si eres menor de edad, usa TAMPU con permiso de tu madre, padre o apoderado.</li>
                <li>Los datos que registras (nombre, DNI, correo) deben ser reales y tuyos. Una cuenta es personal: no la prestes.</li>
                <li>Cuida tu contraseña. Puedes activar la verificación en dos pasos desde "Mi perfil".</li>
                <li>Los arrendadores y empresas pasan por una verificación con su DNI o RUC antes de publicar. Verificar no significa que TAMPU garantice a esa persona; significa que revisamos que exista.</li>
            </ul>

            <h2 id="t3">3. Publicaciones</h2>
            <ul>
                <li>Publica solo cuartos, trabajos o artículos que existen y que tienes derecho a ofrecer, con fotos reales, precio final y condiciones claras (garantía, servicios incluidos, reglas de la casa, horario y pago del trabajo).</li>
                <li>Las ofertas de trabajo deben respetar la ley laboral peruana. No se permiten trabajos sin pago, "a prueba" sin remuneración ni que pidan dinero al postulante.</li>
                <li>Eres responsable de lo que publicas. Al subir fotos y textos nos permites mostrarlos en TAMPU mientras tu publicación esté activa.</li>
                <li>Podemos editar el formato, ocultar o borrar publicaciones que no cumplan estas reglas.</li>
            </ul>

            <h2 id="t4">4. Visitas y pagos</h2>
            <ul>
                <li><b>Visita antes de pagar.</b> Nunca deposites un adelanto o garantía por un cuarto que no viste en persona.</li>
                <li>Los pagos se acuerdan directamente entre arrendador y estudiante. Los recibos y el contrato modelo que genera TAMPU son una ayuda para dejar constancia; no reemplazan la asesoría de un abogado.</li>
                <li>Las reseñas deben contar experiencias reales y respetuosas.</li>
            </ul>

            <h2 id="t5">5. Lo que no está permitido</h2>
            <ul>
                <li>Estafas, publicaciones falsas, pedir adelantos sin visita o suplantar a otra persona.</li>
                <li>Discriminar por origen, sexo, religión, discapacidad, orientación sexual o cualquier otra condición.</li>
                <li>Acosar, insultar o enviar contenido sexual, violento o ilegal por el chat.</li>
                <li>Usar TAMPU para enviar publicidad masiva, copiar datos de otros usuarios o intentar vulnerar la seguridad del sitio.</li>
            </ul>

            <h2 id="t6">6. Reportes y suspensiones</h2>
            <p>Cada publicación y conversación tiene un botón para <b>reportar</b>. Revisamos cada reporte y podemos advertir, ocultar publicaciones o suspender cuentas que incumplan estas reglas. Si crees que te suspendimos por error, escríbenos desde <a href="{{ route('contacto') }}">Contacto</a>.</p>

            <h2 id="t7">7. Responsabilidad</h2>
            <p>Hacemos lo posible para que TAMPU sea seguro (verificación de cuentas, reportes, avisos de estafa), pero no podemos revisar en persona cada cuarto ni cada trabajo. Los acuerdos, pagos y la convivencia son responsabilidad de los usuarios que los realizan. TAMPU se ofrece "tal como está" y puede tener pausas por mantenimiento.</p>

            <h2 id="t8">8. Cambios y contacto</h2>
            <p>Si cambiamos estas condiciones, lo avisaremos en la página antes de que rijan. Para cualquier duda escríbenos a <a href="mailto:{{ config('tampu.correo') }}">{{ config('tampu.correo') }}</a>. Estas condiciones se rigen por las leyes del Perú.</p>
            <p class="texto-suave">Lee también nuestra <a href="{{ route('privacidad') }}">Política de privacidad</a>.</p>
        </article>
    </main>
@endsection
