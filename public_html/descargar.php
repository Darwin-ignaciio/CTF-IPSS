<?php
// Entrega evidencias guardadas fuera de public_html, solo a quien ya desbloqueó el paso.
require __DIR__ . '/_ruta.php';
requiere_login();
$uid = (int) usuario_actual()['id'];
$id = (int) ($_GET['id'] ?? 0);

$st = db()->prepare('SELECT * FROM desafios WHERE id = ? AND activo = 1');
$st->execute([$id]);
$d = $st->fetch();
if (!$d || !desbloqueado($d, resueltos($uid))) { http_response_code(403); exit('Acceso denegado.'); }

$ruta = ruta_evidencia($d['evidencia_archivo']);
if ($ruta === null) { http_response_code(404); exit('Evidencia no disponible.'); }

evento($uid, 'descarga', '', $id);
$nombre = basename($ruta);
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . str_replace(['"', '\\'], '', $nombre) . '"');
header('Content-Length: ' . filesize($ruta));
header('Cache-Control: private, no-store');
readfile($ruta);
