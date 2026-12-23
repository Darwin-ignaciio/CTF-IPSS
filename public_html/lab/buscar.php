<?php
// Laboratorio del desafío D-04 (inyección SQL).
// Es VULNERABLE A PROPÓSITO, pero está aislado: se conecta a la base «ctf_lab» (datos ficticios)
// con un usuario que solo tiene permiso SELECT sobre esa base. No necesita extensiones extra de PHP.
require __DIR__ . '/../_ruta.php';
requiere_login();
$u = usuario_actual();

const LAB_MAX_CONSULTAS_MIN = 20;
const LAB_MAX_LARGO = 200;

function lab_conectar(): PDO {
    $opc = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_NUM,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 3,
    ];
    if (defined('PDO::MYSQL_ATTR_MULTI_STATEMENTS')) { $opc[PDO::MYSQL_ATTR_MULTI_STATEMENTS] = false; } // sin consultas apiladas
    $dsn = 'mysql:host=' . cfg('db_host', 'localhost') . ';dbname=' . cfg('lab_nombre', 'ctf_lab') . ';charset=utf8mb4';
    $pdo = new PDO($dsn, (string) cfg('lab_usuario', 'ctf_lab_ro'), (string) cfg('lab_clave', 'lab-solo-lectura-2026'), $opc);
    // Tiempo máximo por consulta (MariaDB usa max_statement_time; MySQL, max_execution_time).
    foreach (["SET SESSION max_statement_time = 2", "SET SESSION max_execution_time = 2000"] as $s) {
        try { $pdo->exec($s); } catch (Throwable $e) { /* el otro motor */ }
    }
    return $pdo;
}

$q = (string) ($_GET['q'] ?? '');
$sql = '';
$filas = [];
$error = '';
$lab_ok = true;

if ($q !== '') {
    $st = db()->prepare("SELECT COUNT(*) FROM eventos WHERE usuario_id = ? AND tipo = 'sqli' AND fecha > NOW() - INTERVAL 1 MINUTE");
    $st->execute([(int) $u['id']]);
    if ((int) $st->fetchColumn() >= LAB_MAX_CONSULTAS_MIN) {
        $error = 'Demasiadas consultas en un minuto. Espera un momento.';
    } elseif (mb_strlen($q) > LAB_MAX_LARGO || strpos($q, "\0") !== false) {
        $error = 'La búsqueda es demasiado larga (máximo ' . LAB_MAX_LARGO . ' caracteres).';
    } elseif (preg_match('/\b(sleep|benchmark|load_file|outfile|dumpfile|get_lock|release_lock|master_pos_wait|load\s+data|handler)\b|@@|\bsys_exec\b/i', $q)) {
        $error = 'Esa función o instrucción no está permitida en el laboratorio.';
    } elseif (preg_match_all('/\b(from|join)\b/i', $q) > 3) {
        $error = 'Consulta demasiado compleja para el laboratorio.';
    } else {
        evento((int) $u['id'], 'sqli', $q);
    }
}

if ($error === '') {
    // ¡Vulnerable a propósito! El texto del usuario se concatena sin validar ni preparar.
    $sql = "SELECT id, nombre, categoria, precio FROM productos WHERE activo = 1 AND nombre LIKE '%" . $q . "%'";
    try {
        $lab = lab_conectar();
        $r = $lab->query($sql);
        while (count($filas) < 50 && ($f = $r->fetch())) { $filas[] = $f; }
    } catch (Throwable $ex) {
        if ($ex instanceof PDOException && in_array((string) $ex->getCode(), ['1045', '1044', '1049', '2002'], true)) {
            $lab_ok = false;
        } else {
            $error = 'Error de la base de datos: ' . $ex->getMessage();
        }
    }
}

cabecera('Buscador de catálogo (laboratorio)', '../');
?>
<h1>Buscador de catálogo</h1>
<div class="aviso info">Entorno de práctica aislado: datos ficticios y usuario de base de datos de solo lectura.
  Usa estas técnicas únicamente aquí, en el laboratorio autorizado.</div>
<?php if (!$lab_ok): ?>
  <div class="aviso error">El laboratorio aún no está instalado. Avisa al administrador: debe ejecutar <strong>sql/lab_sqli.sql</strong> en MySQL.</div>
<?php else: ?>
<div class="card">
  <form method="get" autocomplete="off">
    <label for="q">Buscar producto por nombre</label>
    <input type="text" id="q" name="q" maxlength="<?= LAB_MAX_LARGO ?>" value="<?= e($q) ?>">
    <p><button type="submit">Buscar</button></p>
  </form>
</div>
<?php if ($error !== ''): ?><div class="aviso error"><?= e($error) ?></div><?php endif; ?>
<?php if ($sql !== ''): ?>
  <h2>Consulta ejecutada</h2>
  <pre class="evidencia"><?= e($sql) ?></pre>
<?php endif; ?>
<?php if ($error === '' || $filas): ?>
  <h2>Resultados</h2>
  <table>
    <tr><th>ID</th><th>Nombre</th><th>Categoría</th><th>Precio</th></tr>
    <?php foreach ($filas as $f): ?>
      <tr><?php foreach ($f as $v): ?><td><?= e($v ?? '') ?></td><?php endforeach; ?></tr>
    <?php endforeach; ?>
    <?php if (!$filas): ?><tr><td colspan="4">Sin resultados.</td></tr><?php endif; ?>
  </table>
<?php endif; ?>
<?php endif; ?>
<?php pie();
