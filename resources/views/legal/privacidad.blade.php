@extends('layouts.app')

@section('titulo', 'Política de privacidad')
@section('descripcion', 'Qué datos personales guarda TAMPU, para qué los usa, quién los ve y cómo puedes ejercer tus derechos según la Ley 29733.')

@section('contenido')
    @include('partials.banner', ['titulo' => 'Política de privacidad', 'texto' => 'Tus datos son tuyos. Aquí te contamos qué guardamos y por qué.', 'imagen' => 'img/cusco/plaza.jpg'])

    <main class="contenedor legal">
        <aside class="legal-indice caja">
            <b>Contenido</b>
            <a href="#p1">1. Quién cuida tus datos</a><a href="#p2">2. Qué datos guardamos</a><a href="#p3">3. Para qué los usamos</a><a href="#p4">4. Quién los ve</a>
            <a href="#p5">5. Servicios que usamos</a><a href="#p6">6. Cuánto tiempo</a><a href="#p7">7. Tus derechos</a><a href="#p8">8. Seguridad</a>
        </aside>
        <article class="legal-texto caja">
            <p class="legal-fecha">Vigente desde el {{ config('tampu.legal_fecha') }}</p>
            <p>Tratamos tus datos personales según la <b>Ley N.° 29733, Ley de Protección de Datos Personales</b>, y su Reglamento (Decreto Supremo N.° 016-2024-JUS).</p>

            <h2 id="p1">1. Quién cuida tus datos</h2>
            <p>El responsable es <b>{{ config('tampu.responsable') }}</b>, con domicilio en Cusco, Perú. Puedes escribirnos a <a href="mailto:{{ config('tampu.correo') }}">{{ config('tampu.correo') }}</a>.</p>

            <h2 id="p2">2. Qué datos guardamos</h2>
            <ul>
                <li><b>Al registrarte:</b> nombre, DNI, correo, contraseña (cifrada, nadie puede leerla), y si quieres, celular, foto y de dónde vienes.</li>
                <li><b>Arrendadores y empresas:</b> la foto o archivo de su DNI o RUC, solo para verificar la cuenta.</li>
                <li><b>Lo que haces en TAMPU:</b> publicaciones, solicitudes de visita, postulaciones, mensajes, reseñas, recibos, tu horario de clases, actividades del planificador y tu presupuesto si decides guardarlo.</li>
                <li><b>Datos técnicos:</b> dirección IP y navegador al iniciar sesión, para proteger tu cuenta de accesos extraños.</li>
            </ul>

            <h2 id="p3">3. Para qué los usamos</h2>
            <ul>
                <li>Crear y proteger tu cuenta, y verificar a arrendadores y empresas.</li>
                <li>Mostrar tus publicaciones, conectar a estudiantes con cuartos y trabajos, y permitir el chat.</li>
                <li>Enviarte avisos (visitas, mensajes, pagos, alertas de cuartos y recordatorios). Puedes apagar los avisos por correo en "Mi perfil".</li>
                <li>Atender reportes, evitar estafas y cumplir con la ley.</li>
            </ul>
            <p>No vendemos ni alquilamos tus datos a nadie, y no los usamos para publicidad de terceros.</p>

            <h2 id="p4">4. Quién los ve</h2>
            <ul>
                <li><b>Otros usuarios</b> ven tu nombre, tu foto y lo que publicas. Tu celular no aparece en público: se comparte solo con la otra persona cuando se acepta una visita o una postulación.</li>
                <li><b>Tu DNI completo y tu documento</b> solo los ve el equipo de TAMPU para verificar cuentas. En constancias y recibos solo aparecen los últimos dígitos.</li>
                <li><b>Autoridades</b>, únicamente si la ley lo exige.</li>
            </ul>

            <h2 id="p5">5. Servicios que usamos</h2>
            <p>Para funcionar, TAMPU guarda la información en proveedores de confianza, algunos fuera del Perú: alojamiento del sitio (Render), base de datos y archivos (Supabase), envío de correos (Brevo), y si entras con tu cuenta de Google o Microsoft, esas empresas confirman tu identidad. Cada uno trata los datos solo para darnos ese servicio.</p>

            <h2 id="p6">6. Cuánto tiempo los guardamos</h2>
            <p>Mientras tengas tu cuenta. Si nos pides eliminarla, borramos tus datos y archivos; solo guardamos por un tiempo limitado lo que la ley obliga o lo necesario para atender un reporte de estafa. Las copias de seguridad se renuevan cada 14 días.</p>

            <h2 id="p7">7. Tus derechos</h2>
            <p>Puedes <b>acceder</b> a tus datos, <b>corregirlos</b>, <b>pedir que los borremos</b> u <b>oponerte</b> a algún uso. Tus datos los puedes ver y corregir tú mismo desde "Mi perfil". Para eliminar tu cuenta o cualquier otro pedido, escríbenos a <a href="mailto:{{ config('tampu.correo') }}">{{ config('tampu.correo') }}</a> y te respondemos en un plazo máximo de 10 días hábiles. Si no quedas conforme, puedes acudir a la Autoridad Nacional de Protección de Datos Personales del Ministerio de Justicia.</p>

            <h2 id="p8">8. Seguridad</h2>
            <p>Usamos conexión cifrada (https), contraseñas cifradas, verificación en dos pasos opcional, límites de intentos de inicio de sesión, registro de actividad sospechosa y copias de seguridad diarias. Si detectamos un problema que afecte tus datos, te avisaremos.</p>
            <p class="texto-suave">Lee también los <a href="{{ route('terminos') }}">Términos y condiciones</a>.</p>
        </article>
    </main>
@endsection
