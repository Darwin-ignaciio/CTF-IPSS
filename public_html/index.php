<?php
require __DIR__ . '/_ruta.php';
requiere_login();
$u = usuario_actual();
$res = resueltos((int) $u['id']);
$ds = db()->query("SELECT * FROM desafios WHERE activo = 1 ORDER BY grupo, orden, id")->fetchAll();

$por_grupo = [];
foreach ($ds as $d) { $por_grupo[$d['grupo']][] = $d; }
$total = puntaje_usuario((int) $u['id']);

cabecera('Desafíos');
?>
<h1>Tablero de desafíos</h1>
<p class="meta">Tu puntaje actual: <strong><?= (int) $total ?></strong> puntos. Los pasos se desbloquean en orden.</p>
<?php if (!$ds): ?><div class="card">Aún no hay desafíos publicados.</div><?php endif; ?>
<?php foreach ($por_grupo as $grupo => $pasos): $pts = array_sum(array_column($pasos, 'puntos')); ?>
  <div class="card">
    <h3><?= e($grupo) ?></h3>
    <div class="meta"><span class="badge"><?= e($pasos[0]['categoria']) ?></span><span class="badge"><?= e($pasos[0]['nivel']) ?></span><?= count($pasos) ?> pasos · hasta <?= (int) $pts ?> pts</div>
    <?php foreach ($pasos as $p):
        $hecho = isset($res[(int) $p['id']]);
        $abierto = desbloqueado($p, $res); ?>
      <div class="paso">
        <div>
          <?php if ($hecho): ?><span class="ok">✔</span>
          <?php elseif (!$abierto): ?><span class="bloq">🔒</span><?php endif; ?>
          <?php if ($abierto): ?><a href="desafio.php?id=<?= (int) $p['id'] ?>"><?= e($p['titulo']) ?></a>
          <?php else: ?><span class="bloq"><?= e($p['titulo']) ?></span><?php endif; ?>
        </div>
        <div class="meta"><?= (int) $p['puntos'] . ' pts' ?></div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endforeach; ?>
<?php pie();
