<?php
/* Configuración del panel de Kuky.
   Copie este archivo como /home/SU_USUARIO/kuky-config.php (FUERA de public_html) y complete los datos.
   Nunca suba este archivo con contraseñas a GitHub. */
return [
    'sitio' => 'https://somoskuky.com',
    'zona_horaria' => 'America/Bogota',

    // Base de datos MySQL creada en cPanel → Bases de datos MySQL (en BanaHosting llevan el prefijo del usuario)
    'db' => [
        'host' => 'localhost',
        'nombre' => 'USUARIO_kuky',
        'usuario' => 'USUARIO_kukyweb',
        'clave' => 'CAMBIE-ESTA-CLAVE',
    ],

    // Frase que se pide una sola vez en /admin/instalar.php para crear el primer administrador
    'clave_instalacion' => 'CAMBIE-ESTA-FRASE-LARGA',

    // Aviso por correo de cada reseña (paso 6 de la guía). Use un buzón creado en cPanel → Cuentas de correo.
    'correo' => [
        'activo' => false,                       // póngalo en true cuando llene los datos del buzón
        'host' => 'hd-XXXX.banahosting.com',      // servidor que muestra «Connect Devices» del buzón
        'puerto' => 465,
        'seguridad' => 'ssl',
        'usuario' => 'notificaciones@somoskuky.com',
        'clave' => 'CLAVE-DEL-BUZON',
        'de_nombre' => 'Página web Kuky',
        'para' => ['info@somoskuky.com', 'marianamezanaranjo@gmail.com'],
    ],

    // Google Analytics 4 y Search Console (pasos 7 y 8 de la guía). La página ya mide con la etiqueta G-1LQ9440MGT.
    'ga4' => [
        'medicion' => 'G-1LQ9440MGT',
        'property_id' => '572000825',          // ID NUMÉRICO de la propiedad (Administrar → Detalles de la propiedad)
        'credenciales' => '/home/SU_USUARIO/ga4-kuky.json',   // llave JSON de la cuenta de servicio
        'search_console' => 'sc-domain:somoskuky.com',
    ],
];
