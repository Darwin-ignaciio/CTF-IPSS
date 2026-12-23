<?php
require __DIR__ . '/_ruta.php';
$pdo = db();

$resumen = $pdo->query("
  SELECT u.nombre, d.grupo, d.titulo, d.puntos,
    (SELECT MIN(e.fecha) FROM eventos e WHERE e.usuario_id = u.id AND e.desafio_id = d.id AND e.tipo = 'abrir') AS abierto,
    (SELECT MIN(s.fecha) FROM envios s WHERE s.usuario_id = u.id AND s.desafio_id = d.id AND s.correcto = 1) AS resuelto,
    (SELECT COUNT(*) FROM envios s WHERE s.usuario_id = u.id AND s.desafio_id = d.id) AS envios,
    (SELECT COUNT(*) FROM pistas_usadas pu JOIN pistas p ON p.id = pu.pista_id WHERE pu.usuario_id = u.id AND p.desafio_id = d.id) AS pistas
  FROM usuarios u CROSS JOIN desafios d
  WHERE u.rol = 'jugador' AND d.tipo = 'flag'
  HAVING abierto IS NOT NULL
  ORDER BY u.nombre, d.grupo, d.orden")->fetchAll();

foreach ($resumen as &$r) {
    $r['minutos'] = ($r['abierto'] && $r['resuelto']) ? (string) round((strtotime($r['resuelto']) - strtotime($r['abierto'])) / 60, 1) : '';
}
unset($r);

function celda_csv($v): string {
    $v = (string) $v;
    if ($v !== '' && strpbrk($v[0], "=+-@\t\r") !== false) { $v = "'" . $v; }   // evita inyección de fórmulas
    return '"' . str_replace('"', '""', $v) . '"';
}

if (isset($_GET['csv'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="actividad_ctf.csv"');
    echo "\xEF\xBB\xBF" . "alias,desafio,paso,puntos,abierto,resuelto,minutos,envios,pistas\n";
    foreach ($resumen as $r) {
        echo implode(',', array_map('celda_csv', [$r['nombre'], $r['grupo'], $r['titulo'], $r['puntos'], $r['abierto'], $r['resuelto'], $r['minutos'], $r['envios'], $r['pistas']])) . "\n";
    }
    exit;
}

$ultimos = $pdo->query("SELECT s.fecha, u.nombre, d.titulo, s.intento, s.correcto, s.puntos, s.ip
                        FROM envios s JOIN usuarios u ON u.id = s.usuario_id JOIN desafios d ON d.id = s.desafio_id
                        ORDER BY s.id DESC LIMIT 100")->fetchAll();
cabecera('Actividad', '../');
?>
<h1>Actividad</h1>
<p><a class="btn" href="actividad.php?csv=1">Exportar resumen a CSV</a></p>
<h2>Resumen por jugador y paso</h2>
<table>
  <tr><th>Alias</th><th>Desafío · paso</th><th>Abierto</th><th>Resuelto</th><th>Minutos</th><th>Envíos</th><th>Pistas</th></tr>
  <?php foreach ($resumen as $r): ?>
    <tr><td><?= e($r['nombre']) ?></td><td><?= e($r['grupo'] . ' · ' . $r['titulo']) ?></td><td><?= e($r['abierto']) ?></td>
        <td><?= e($r['resuelto'] ?: '—') ?></td><td><?= e($r['minutos']) ?></td><td><?= (int) $r['envios'] ?></td><td><?= (int) $r['pistas'] ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$resumen): ?><tr><td colspan="7">Sin actividad todavía.</td></tr><?php endif; ?>
</table>
<h2>Últimos 100 envíos</h2>
<table>
  <tr><th>Fecha</th><th>Alias</th><th>Paso</th><th>Respuesta enviada</th><th>¿Correcta?</th><th>Pts</th><th>IP</th></tr>
  <?php foreach ($ultimos as $s): ?>
    <tr><td><?= e($s['fecha']) ?></td><td><?= e($s['nombre']) ?></td><td><?= e($s['titulo']) ?></td><td><?= e($s['intento']) ?></td>
        <td><?= $s['correcto'] ? 'Sí' : 'No' ?></td><td><?= (int) $s['puntos'] ?></td><td><?= e($s['ip']) ?></td></tr>
  <?php endforeach; ?>
</table>
<?php pie();
