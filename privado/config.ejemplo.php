<?php
// Copia este archivo como privado/config.php y completa los datos del hosting.
// config.php NO debe subirse a GitHub ni quedar dentro de public_html.
return [
    // --- Base de datos (cPanel > Bases de datos MySQL) ---
    'db_host'    => 'localhost',
    'db_nombre'  => 'CAMBIAR_nombre_bd',
    'db_usuario' => 'CAMBIAR_usuario_bd',
    'db_clave'   => 'CAMBIAR_clave_bd',

    // --- Aplicación ---
    'app_nombre'   => 'CTF IPSS',
    'zona_horaria' => 'America/Santiago',
    'sesion_nombre'=> 'CTFSESS',
    'forzar_https' => true,          // pon false SOLO en XAMPP/localhost
    'ruta_evidencias' => __DIR__ . '/evidencias',

    // --- Registro ---
    'registro_abierto'   => true,
    'dominios_permitidos'=> [],      // p. ej. ['ipss.cl'] para aceptar solo esos correos; [] = cualquiera
    'codigo_registro'    => '',      // código de invitación que entregas en clase; '' = sin código

    // --- Límites anti fuerza bruta ---
    'max_envios_minuto'  => 6,       // flags por usuario y minuto
    'max_login_intentos' => 8,       // intentos fallidos por correo+IP...
    'ventana_login_min'  => 15,      // ...en esta cantidad de minutos
    'sesion_inactividad_min' => 120,

    // --- Flags ---
    // Si defines un valor, las flags se guardan con HMAC-SHA256 y este "pepper".
    // Vacío = SHA-256 simple (compatible con sql/instalacion.sql de ejemplo).
    // Si lo cambias, vuelve a guardar cada flag desde el panel de administración.
    'pepper' => '',
];
