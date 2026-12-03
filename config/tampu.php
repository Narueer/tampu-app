<?php

return [
    // datos de contacto que se muestran en la pagina
    'correo' => env('CONTACTO_CORREO', 'contacto@tampu.pe'),
    'whatsapp' => env('CONTACTO_WHATSAPP'),

    // texto opcional al pie de la página (por ejemplo "Hecho en Cusco"). Vacío = "Cusco, Perú"
    'credito' => env('TAMPU_CREDITO', ''),
    // clave para que cron-job.org dispare los recordatorios y las copias de seguridad (/tareas/CLAVE)
    'tareas_clave' => env('TAREAS_CLAVE', ''),
    // notificaciones en el celular (php artisan tampu:vapid las genera)
    'vapid_publica' => env('VAPID_PUBLICA'),
    'vapid_privada' => env('VAPID_PRIVADA'),
    // datos de ejemplo (cuartos, trabajos y usuarios ficticios): en producción solo si TAMPU_DEMO=true
    'demo' => (bool) env('TAMPU_DEMO', false),
    // páginas legales: quién es el responsable de los datos y desde cuándo rigen
    'responsable' => env('TAMPU_RESPONSABLE', 'TAMPU'),
    'legal_fecha' => env('TAMPU_LEGAL_FECHA', '3 de diciembre de 2026'),
    // redes sociales (aparecen en el pie si tienen enlace)
    'redes' => array_filter([
        'instagram' => env('TAMPU_INSTAGRAM'),
        'facebook' => env('TAMPU_FACEBOOK'),
        'tiktok' => env('TAMPU_TIKTOK'),
        'whatsapp' => env('CONTACTO_WHATSAPP') ? 'https://wa.me/51' . preg_replace('/\D/', '', env('CONTACTO_WHATSAPP')) : null,
    ]),
    'pie_documentos' => env('TAMPU_PIE_DOCUMENTOS', 'TAMPU · Cuartos y trabajos para estudiantes en Cusco'),

    // correos de universidad: cualquiera que termine en este dominio (edu.pe = todas las universidades del Perú)
    'dominio_institucional' => env('INSTITUCION_DOMINIO', 'edu.pe'),

    // pedir el codigo al correo solo si de verdad se pueden mandar correos (o en local, donde se muestra en pantalla)
    'verificar_correo' => env('VERIFICAR_CORREO', env('MAIL_MAILER', 'log') !== 'log' || env('APP_ENV') === 'local'),

    // entrar con Google o Microsoft. Si no hay client id, el boton no aparece
    'oauth' => [
        'google' => [
            'nombre' => 'Google',
            'id' => env('GOOGLE_CLIENT_ID'),
            'secreto' => env('GOOGLE_CLIENT_SECRET'),
            'autorizar' => env('GOOGLE_AUTH_URL', 'https://accounts.google.com/o/oauth2/v2/auth'),
            'token' => env('GOOGLE_TOKEN_URL', 'https://oauth2.googleapis.com/token'),
            'usuario' => env('GOOGLE_USERINFO_URL', 'https://openidconnect.googleapis.com/v1/userinfo'),
        ],
        // el tenant es el de la universidad, asi solo entran sus cuentas y nadie puede
        // crear otra organizacion en Microsoft con un correo falso de la universidad
        'microsoft' => [
            'nombre' => 'Microsoft',
            'id' => env('MICROSOFT_CLIENT_ID'),
            'secreto' => env('MICROSOFT_CLIENT_SECRET'),
            'autorizar' => env('MICROSOFT_AUTH_URL', 'https://login.microsoftonline.com/' . env('MICROSOFT_TENANT', 'organizations') . '/oauth2/v2.0/authorize'),
            'token' => env('MICROSOFT_TOKEN_URL', 'https://login.microsoftonline.com/' . env('MICROSOFT_TENANT', 'organizations') . '/oauth2/v2.0/token'),
            'usuario' => env('MICROSOFT_USERINFO_URL', 'https://graph.microsoft.com/oidc/userinfo'),
        ],
    ],
];
