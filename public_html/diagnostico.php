<?php
// diagnostico.php — SOLO PARA PRUEBAS LOCALES. BÓRRALO cuando termines.
header('Content-Type: text/plain; charset=utf-8');
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('Solo desde el mismo equipo.'); }

$todo_ok = true;
function linea(bool $ok, string $txt, string $ayuda = ''): void {
    global $todo_ok;
    if (!$ok) { $todo_ok = false; }
    echo ($ok ? '[ OK ]    ' : '[ FALLA ] ') . $txt . "\n";
    if (!$ok && $ayuda !== '') { echo '          → ' . $ayuda . "\n"; }
}

echo "DIAGNÓSTICO DEL CTF\n===================\n\n";

// 1. PHP
linea(version_compare(PHP_VERSION, '8.0.0', '>='), 'Versión de PHP: ' . PHP_VERSION,
      'Se necesita PHP 8.0 o superior. Actualiza XAMPP a una versión reciente.');
linea(extension_loaded('pdo_mysql'), 'Extensión pdo_mysql cargada',
      'En C:\xampp\php\php.ini quita el ";" de la línea extension=pdo_mysql y reinicia Apache.');

// 2. Archivo de configuración
$cfgPath = __DIR__ . '/../privado/config.php';
$existe = is_file($cfgPath);
linea($existe, 'Existe privado/config.php',
      is_file(__DIR__ . '/../privado/config.php.txt')
        ? 'Tienes "config.php.txt": quítale el ".txt" (activa Ver › Extensiones de nombre de archivo).'
        : 'Copia config.ejemplo.php como config.php dentro de la carpeta privado.');
if (!$existe) { echo "\nCorrige lo anterior y recarga esta página.\n"; exit; }

try {
    $cfg = require $cfgPath;
    linea(is_array($cfg), 'config.php se lee sin errores y devuelve una lista',
          'Revisa que empiece con <?php y termine con "];" y que las comillas sean simples rectas.');
} catch (Throwable $t) {
    linea(false, 'config.php tiene un error de escritura', $t->getMessage());
    exit;
}
if (!is_array($cfg)) { exit; }
echo "          db_nombre=" . ($cfg['db_nombre'] ?? '(falta)') . "  db_usuario=" . ($cfg['db_usuario'] ?? '(falta)')
   . "  db_host=" . ($cfg['db_host'] ?? '(falta)') . "  forzar_https=" . var_export($cfg['forzar_https'] ?? null, true) . "\n";
linea(($cfg['forzar_https'] ?? true) === false || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
      'forzar_https compatible con este entorno',
      "En XAMPP local pon 'forzar_https' => false (sin comillas en false).");

// 3. Base de datos
$pdo = null;
try {
    $dsn = 'mysql:host=' . ($cfg['db_host'] ?? 'localhost') . ';dbname=' . ($cfg['db_nombre'] ?? '') . ';charset=utf8mb4';
    $pdo = new PDO($dsn, (string) ($cfg['db_usuario'] ?? ''), (string) ($cfg['db_clave'] ?? ''), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    linea(true, 'Conexión a la base de datos');
} catch (Throwable $t) {
    $m = $t->getMessage();
    $ayuda = 'Revisa db_host, db_nombre, db_usuario y db_clave.';
    if (stripos($m, 'Unknown database') !== false) { $ayuda = 'La base no existe: créala en phpMyAdmin con ese nombre exacto (paso 2).'; }
    if (stripos($m, 'Access denied') !== false)    { $ayuda = 'Usuario o clave incorrectos. En XAMPP: usuario root y clave vacía.'; }
    if (stripos($m, 'actively refused') !== false || stripos($m, 'Connection refused') !== false || stripos($m, 'No such file') !== false) {
        $ayuda = 'MySQL está apagado: enciéndelo en el panel de XAMPP (debe decir Running).';
    }
    linea(false, 'No se pudo conectar a la base de datos', $ayuda . "\n          Mensaje técnico: " . $m);
}

// 4. Tablas
if ($pdo) {
    $esperadas = ['usuarios', 'desafios', 'pistas', 'pistas_usadas', 'envios', 'eventos', 'intentos_login'];
    $hay = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    $faltan = array_diff($esperadas, $hay);
    linea(!$faltan, 'Tablas de la plataforma presentes',
          'Faltan: ' . implode(', ', $faltan) . '. Importa sql/instalacion.sql en phpMyAdmin con la base "' . ($cfg['db_nombre'] ?? '') . '" seleccionada.');
    if (!$faltan) {
        echo '          usuarios registrados: ' . (int) $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn()
           . ' · pasos de desafío: ' . (int) $pdo->query('SELECT COUNT(*) FROM desafios')->fetchColumn() . "\n";
    }
}

// 4b. Laboratorio del desafío D-04 (base ctf_lab con usuario de solo lectura)
if ($pdo) {
    try {
        $lab = new PDO('mysql:host=' . ($cfg['db_host'] ?? 'localhost') . ';dbname=' . ($cfg['lab_nombre'] ?? 'ctf_lab') . ';charset=utf8mb4',
                       (string) ($cfg['lab_usuario'] ?? 'ctf_lab_ro'), (string) ($cfg['lab_clave'] ?? 'lab-solo-lectura-2026'),
                       [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $n = (int) $lab->query('SELECT COUNT(*) FROM productos')->fetchColumn();
        linea($n > 0, 'Laboratorio D-04 (ctf_lab) disponible · productos: ' . $n, 'La base existe pero está vacía: vuelve a ejecutar sql/lab_sqli.sql.');
    } catch (Throwable $t) {
        linea(false, 'Laboratorio D-04 (ctf_lab) no disponible', 'Ejecuta sql/lab_sqli.sql en phpMyAdmin con el usuario root (pestaña SQL). Mensaje técnico: ' . $t->getMessage());
    }
}

// 5. Sesiones (necesarias para registrarse e ingresar)
$ruta = session_save_path() ?: sys_get_temp_dir();
linea(is_dir($ruta) && is_writable($ruta), 'Carpeta de sesiones escribible: ' . $ruta,
      'Reinicia Apache; si persiste, crea la carpeta C:\xampp\tmp y dale permisos de escritura.');

// 6. Carga real de la plataforma
try {
    define('PRIVADO', __DIR__ . '/../privado');
    require PRIVADO . '/lib/bootstrap.php';
    linea(true, 'La plataforma carga completa (bootstrap)');
} catch (Throwable $t) {
    linea(false, 'La plataforma falla al cargar', $t->getMessage() . ' (' . basename($t->getFile()) . ':' . $t->getLine() . ')');
}

echo "\n" . ($todo_ok ? "Todo en orden. Prueba http://localhost/ctf-ipss/public_html/registro.php\n" : "Corrige las líneas [ FALLA ] de arriba, de la primera a la última, y recarga esta página.\n");
echo "\nIMPORTANTE: borra este archivo (diagnostico.php) cuando termines.\n";
