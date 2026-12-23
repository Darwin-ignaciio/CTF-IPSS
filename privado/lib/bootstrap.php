<?php
declare(strict_types=1);

if (!defined('PRIVADO')) { http_response_code(403); exit; }

$GLOBALS['CFG'] = require PRIVADO . '/config.php';
function cfg(string $k, $def = null) { return $GLOBALS['CFG'][$k] ?? $def; }

error_reporting(E_ALL);
ini_set('display_errors', '0');   // los errores NO se muestran al público
ini_set('log_errors', '1');
date_default_timezone_set((string) cfg('zona_horaria', 'America/Santiago'));

function es_https(): bool {
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

// --- HTTPS obligatorio (punto de la lista de seguridad) ---
if (cfg('forzar_https', true) && !es_https() && PHP_SAPI !== 'cli-server') {
    $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
    if (preg_match('/^[A-Za-z0-9.-]+(:\d+)?$/', $host)) {
        header('Location: https://' . $host . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301);
    } else {
        http_response_code(400);
    }
    exit;
}

// --- Cabeceras de seguridad ---
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; "
     . "frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
if (es_https()) { header('Strict-Transport-Security: max-age=31536000'); }

// --- Sesión: HttpOnly + Secure + SameSite ---
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name((string) cfg('sesion_nombre', 'CTFSESS'));
session_set_cookie_params([
    'lifetime' => 0, 'path' => '/', 'secure' => es_https(),
    'httponly' => true, 'samesite' => 'Lax',
]);
session_start();

$inact = ((int) cfg('sesion_inactividad_min', 120)) * 60;
if (isset($_SESSION['ultimo']) && time() - (int) $_SESSION['ultimo'] > $inact) {
    $_SESSION = [];
    session_regenerate_id(true);
}
$_SESSION['ultimo'] = time();

set_exception_handler(function (Throwable $t): void {
    error_log('[CTF] ' . $t->getMessage() . ' @ ' . $t->getFile() . ':' . $t->getLine());
    if (!headers_sent()) { http_response_code(500); header('Content-Type: text/html; charset=utf-8'); }
    echo '<!DOCTYPE html><meta charset="utf-8"><title>Error</title>'
       . '<p style="font-family:sans-serif">Ocurrió un error interno. Avísale al equipo del CTF.</p>';
});

require __DIR__ . '/vista.php';


// Algunos hostings no traen la extensión mbstring: respaldo mínimo para no depender de ella.
if (!function_exists('mb_strlen')) {
    function mb_strlen(string $s, ?string $enc = null): int { return (int) preg_match_all('/./us', $s); }
}
if (!function_exists('mb_substr')) {
    function mb_substr(string $s, int $start, ?int $len = null, ?string $enc = null): string {
        preg_match_all('/./us', $s, $m);
        return implode('', array_slice($m[0], $start, $len));
    }
}

// ===================== Utilidades =====================
function e($s): string { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . cfg('db_host', 'localhost') . ';dbname=' . cfg('db_nombre') . ';charset=utf8mb4';
        $pdo = new PDO($dsn, (string) cfg('db_usuario'), (string) cfg('db_clave'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,   // consultas preparadas reales
        ]);
    }
    return $pdo;
}

function ip_cliente(): string { return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45); }

function redirigir(string $url): never { header('Location: ' . $url); exit; }

function flash(string $tipo, string $msg): void { $_SESSION['flash'][] = [$tipo, $msg]; }

// --- CSRF ---
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf'];
}
function csrf_campo(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_verificar(): void {
    $t = $_POST['csrf'] ?? '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(400);
        exit('Solicitud inválida (token CSRF). Vuelve atrás y recarga la página.');
    }
}

// --- Usuarios ---
function usuario_actual(): ?array {
    static $cache = false;
    if ($cache === false) {
        $cache = null;
        if (!empty($_SESSION['uid'])) {
            $st = db()->prepare('SELECT id, nombre, correo, rol FROM usuarios WHERE id = ?');
            $st->execute([(int) $_SESSION['uid']]);
            $cache = $st->fetch() ?: null;
        }
    }
    return $cache;
}
function requiere_login(): void {
    if (!usuario_actual()) {
        $sn = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
        $base = (strpos($sn, '/admin/') !== false || strpos($sn, '/lab/') !== false) ? '../' : '';
        redirigir($base . 'login.php');
    }
}
function requiere_admin(): void {
    requiere_login();
    if ((usuario_actual()['rol'] ?? '') !== 'admin') { http_response_code(403); exit('Acceso restringido.'); }
}

// --- Flags: se guardan solo como hash ---
function flag_hash(string $flag): string {
    $pepper = (string) cfg('pepper', '');
    return $pepper === '' ? hash('sha256', $flag) : hash_hmac('sha256', $flag, $pepper);
}

// --- Registro de eventos para el panel de administración ---
function evento(?int $uid, string $tipo, string $detalle = '', ?int $desafioId = null): void {
    $st = db()->prepare('INSERT INTO eventos (usuario_id, desafio_id, tipo, detalle, fecha) VALUES (?, ?, ?, ?, NOW())');
    $st->execute([$uid, $desafioId, substr($tipo, 0, 30), substr($detalle, 0, 255)]);
}

// --- Progreso ---
function resueltos(int $uid): array {
    $r = [];
    $st = db()->prepare('SELECT desafio_id FROM envios WHERE usuario_id = ? AND correcto = 1');
    $st->execute([$uid]);
    foreach ($st->fetchAll() as $f) { $r[(int) $f['desafio_id']] = true; }
    return $r;
}
function desbloqueado(array $d, array $res): bool {
    return $d['desafio_padre_id'] === null || isset($res[(int) $d['desafio_padre_id']]);
}

// --- Evidencias (siempre fuera de public_html) ---
function ruta_evidencia(?string $nombre): ?string {
    if ($nombre === null || !preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,118}$/', $nombre)) { return null; }
    $dir = realpath((string) cfg('ruta_evidencias', PRIVADO . '/evidencias'));
    if ($dir === false) { return null; }
    $p = realpath($dir . DIRECTORY_SEPARATOR . $nombre);
    if ($p === false || strpos($p, $dir . DIRECTORY_SEPARATOR) !== 0 || !is_file($p)) { return null; }
    return $p;
}
function leer_evidencia_texto(?string $nombre): ?string {
    $p = ruta_evidencia($nombre);
    if ($p === null) { return null; }
    $ext = strtolower(pathinfo($p, PATHINFO_EXTENSION));
    if (!in_array($ext, ['txt', 'eml', 'log', 'csv', 'json', 'md', 'html', 'xml', 'js', 'py', 'php', 'c', 'sql', 'conf', 'yml', 'yaml'], true)) { return null; }
    if (filesize($p) > 200 * 1024) { return null; }
    $t = file_get_contents($p);
    return $t === false ? null : $t;
}

// --- Marcador ---
function ranking(): array {
    $sql = "SELECT u.id, u.nombre,
                   COALESCE(a.pts, 0) AS total,
                   COALESCE(a.n, 0) AS resueltos,
                   a.ultimo
            FROM usuarios u
            LEFT JOIN (SELECT usuario_id, SUM(puntos) pts, COUNT(*) n, MAX(fecha) ultimo
                       FROM envios WHERE correcto = 1 GROUP BY usuario_id) a ON a.usuario_id = u.id
            WHERE u.rol = 'jugador'
            ORDER BY total DESC, a.ultimo ASC, u.nombre ASC";
    return db()->query($sql)->fetchAll();
}
function puntaje_usuario(int $uid): int {
    foreach (ranking() as $f) { if ((int) $f['id'] === $uid) { return (int) $f['total']; } }
    return 0;
}
