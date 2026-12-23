<?php
require __DIR__ . '/_ruta.php';
requiere_login();
$filas = ranking();
cabecera('Marcador');
?>
<h1>Marcador</h1>
<table>
  <tr><th>#</th><th>Alias</th><th>Pasos resueltos</th><th>Puntos</th></tr>
  <?php foreach ($filas as $i => $f): ?>
    <tr><td><?= $i + 1 ?></td><td><?= e($f['nombre']) ?></td><td><?= (int) $f['resueltos'] ?></td><td><strong><?= (int) $f['total'] ?></strong></td></tr>
  <?php endforeach; ?>
  <?php if (!$filas): ?><tr><td colspan="4">Aún no hay participantes.</td></tr><?php endif; ?>
</table>
<?php pie();
