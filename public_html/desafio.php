<?php
require __DIR__ . '/_ruta.php';
requiere_login();
$u = usuario_actual();
$uid = (int) $u['id'];
$id = (int) ($_GET['id'] ?? 0);

$st = db()->prepare('SELECT * FROM desafios WHERE id = ? AND activo = 1');
$st->execute([$id]);
$d = $st->fetch();
if (!$d) { http_response_code(404); exit('Desafío no encontrado.'); }

$res = resueltos($uid);
if (!desbloqueado($d, $res)) {
    flash('error', 'Primero resuelve el paso anterior.');
    redirigir('index.php');
}

// Registro de la primera apertura (sirve para medir tiempos)
$st = db()->prepare("SELECT 1 FROM eventos WHERE usuario_id = ? AND desafio_id = ? AND tipo = 'abrir' LIMIT 1");
$st->execute([$uid, $id]);
if (!$st->fetchColumn()) { evento($uid, 'abrir', '', $id); }

$self = 'desafio.php?id=' . $id;
$resuelto = isset($res[$id]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $accion = (string) ($_POST['accion'] ?? '');

    if ($accion === 'flag' && $d['tipo'] === 'flag') {
        if ($resuelto) { flash('info', 'Ya resolviste este paso.'); redirigir($self); }
        $intento = trim((string) ($_POST['flag'] ?? ''));
        if ($intento === '' || mb_strlen($intento) > 200) { flash('error', 'Escribe tu respuesta (máx. 200 caracteres).'); redirigir($self); }

        // límite de intentos por usuario y minuto
        $st = db()->prepare('SELECT COUNT(*) FROM envios WHERE usuario_id = ? AND fecha > NOW() - INTERVAL 1 MINUTE');
        $st->execute([$uid]);
        if ((int) $st->fetchColumn() >= (int) cfg('max_envios_minuto', 6)) {
            flash('error', 'Demasiados intentos. Espera un minuto antes de volver a enviar.');
            redirigir($self);
        }

        $correcto = $d['flag_hash'] !== null && hash_equals((string) $d['flag_hash'], flag_hash($intento));
        $puntos = 0;
        if ($correcto) {
            $st = db()->prepare('SELECT COALESCE(SUM(p.costo), 0) FROM pistas_usadas pu
                                 JOIN pistas p ON p.id = pu.pista_id
                                 WHERE pu.usuario_id = ? AND p.desafio_id = ?');
            $st->execute([$uid, $id]);
            $puntos = max(0, (int) $d['puntos'] - (int) $st->fetchColumn());
        }
        try {
            $st = db()->prepare('INSERT INTO envios (usuario_id, desafio_id, intento, correcto, puntos, resuelto_unico, fecha, ip)
                                 VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)');
            $st->execute([$uid, $id, mb_substr($intento, 0, 200), (int) $correcto, $puntos, $correcto ? 1 : null, ip_cliente()]);
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') { flash('info', 'Ya resolviste este paso.'); redirigir($self); }
            throw $ex;
        }
        evento($uid, $correcto ? 'flag_ok' : 'flag_mal', '', $id);
        flash($correcto ? 'ok' : 'error', $correcto ? '¡Correcto! Sumaste ' . $puntos . ' puntos.' : 'Respuesta incorrecta. Revisa la evidencia y el formato de la flag.');
        redirigir($correcto ? 'index.php' : $self);
    }

    if ($accion === 'pista' && !$resuelto) {
        $pid = (int) ($_POST['pista_id'] ?? 0);
        $st = db()->prepare('SELECT id FROM pistas WHERE id = ? AND desafio_id = ?');
        $st->execute([$pid, $id]);
        if ($st->fetchColumn()) {
            $ins = db()->prepare('INSERT IGNORE INTO pistas_usadas (usuario_id, pista_id, fecha) VALUES (?, ?, NOW())');
            $ins->execute([$uid, $pid]);
            if ($ins->rowCount() > 0) { evento($uid, 'pista', 'pista ' . $pid, $id); }
        }
        redirigir($self . '#pistas');
    }

    redirigir($self);
}

// ---- datos para mostrar ----
$st = db()->prepare('SELECT p.id, p.texto, p.costo, (pu.pista_id IS NOT NULL) AS usada
                     FROM pistas p LEFT JOIN pistas_usadas pu ON pu.pista_id = p.id AND pu.usuario_id = ?
                     WHERE p.desafio_id = ? ORDER BY p.id');
$st->execute([$uid, $id]);
$pistas = $st->fetchAll();

$desc_txt = (string) $d['descripcion'];
$lab = null;
if (preg_match('/^LAB:\s*([a-z0-9_-]{1,40})\s*$/mi', $desc_txt, $mm) && is_file(__DIR__ . '/lab/' . strtolower($mm[1]) . '.php')) {
    $lab = strtolower($mm[1]);
    $desc_txt = trim(preg_replace('/^LAB:.*$/mi', '', $desc_txt, 1));
}
$evid_texto = leer_evidencia_texto($d['evidencia_archivo']);
$evid_existe = ruta_evidencia($d['evidencia_archivo']) !== null;

cabecera($d['titulo']);
?>
<p><a href="index.php">← Volver al tablero</a></p>
<div class="card">
  <h1><?= e($d['titulo']) ?></h1>
  <div class="meta">
    <span class="badge"><?= e($d['categoria']) ?></span><span class="badge"><?= e($d['nivel']) ?></span>
    <?= (int) $d['puntos'] ?> pts
    <?php if ($resuelto): ?> · <span class="ok">✔ Completado</span><?php endif; ?>
  </div>
  <p><?= nl2br(e($desc_txt)) ?></p>
  <?php if ($lab): ?><p><a class="btn" href="lab/<?= e($lab) ?>.php">Abrir laboratorio</a></p><?php endif; ?>

  <?php if ($evid_existe): ?>
    <h2>Evidencia</h2>
    <?php if ($evid_texto !== null): ?>
      <pre class="evidencia"><?= e($evid_texto) ?></pre>
    <?php endif; ?>
    <p><a class="btn sec" href="descargar.php?id=<?= (int) $id ?>">Descargar archivo</a></p>
  <?php endif; ?>
</div>

  <div class="card">
    <?php if ($resuelto): ?>
      <p class="ok">✔ Ya resolviste este paso.</p>
    <?php else: ?>
      <form method="post" autocomplete="off">
        <?= csrf_campo() ?><input type="hidden" name="accion" value="flag">
        <label for="flag">Tu respuesta (formato IPSS{respuesta})</label>
        <input type="text" id="flag" name="flag" maxlength="200" required>
        <p><button type="submit">Enviar</button></p>
      </form>
    <?php endif; ?>
  </div>

<?php if ($pistas): ?>
  <div class="card" id="pistas">
    <h3>Pistas</h3>
    <?php foreach ($pistas as $p): ?>
      <?php if ($p['usada']): ?>
        <div class="pista"><?= nl2br(e($p['texto'])) ?></div>
      <?php elseif (!$resuelto): ?>
        <form method="post" class="acciones">
          <?= csrf_campo() ?><input type="hidden" name="accion" value="pista">
          <input type="hidden" name="pista_id" value="<?= (int) $p['id'] ?>">
          <button class="sec" type="submit">Pedir pista (−<?= (int) $p['costo'] ?> pts)</button>
        </form>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php pie();
