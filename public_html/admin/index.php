<?php
require __DIR__ . '/_ruta.php';
$q = fn(string $sql) => (int) db()->query($sql)->fetchColumn();
$n_jug = $q("SELECT COUNT(*) FROM usuarios WHERE rol='jugador'");
$n_env = $q("SELECT COUNT(*) FROM envios");
$n_ok  = $q("SELECT COUNT(*) FROM envios WHERE correcto=1");
$n_pis = $q("SELECT COUNT(*) FROM pistas_usadas");
cabecera('Administración', '../');
?>
<h1>Panel de administración</h1>
<div class="card">
  <p>Jugadores: <strong><?= $n_jug ?></strong> · Envíos: <strong><?= $n_env ?></strong> (correctos: <?= $n_ok ?>) ·
     Pistas usadas: <strong><?= $n_pis ?></strong></p>
  <div class="acciones">
    <a class="btn" href="desafios.php">Desafíos y pistas</a>
    <a class="btn" href="actividad.php">Actividad (intentos, pistas, tiempos)</a>
  </div>
</div>
<?php pie();
