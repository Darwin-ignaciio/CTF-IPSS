<?php
require __DIR__ . '/_ruta.php';
$pdo = db();
$err = [];

function archivos_evidencia(): array {
    $dir = realpath((string) cfg('ruta_evidencias', PRIVADO . '/evidencias'));
    $r = [];
    if ($dir) { foreach (scandir($dir) as $f) { if ($f !== '.htaccess' && $f[0] !== '.' && is_file($dir . '/' . $f)) { $r[] = $f; } } }
    return $r;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $accion = (string) ($_POST['accion'] ?? '');

    if ($accion === 'guardar') {
        $id = (int) ($_POST['id'] ?? 0);
        $titulo = trim((string) ($_POST['titulo'] ?? ''));
        $grupo = trim((string) ($_POST['grupo'] ?? ''));
        $cat = trim((string) ($_POST['categoria'] ?? ''));
        $nivel = (string) ($_POST['nivel'] ?? 'basico');
        $tipo = (string) ($_POST['tipo'] ?? 'flag');
        $puntos = max(0, min(10000, (int) ($_POST['puntos'] ?? 0)));
        $orden = max(1, min(1000, (int) ($_POST['orden'] ?? 1)));
        $padre = (int) ($_POST['padre'] ?? 0) ?: null;
        $desc = trim((string) ($_POST['descripcion'] ?? ''));
        $arch = trim((string) ($_POST['evidencia'] ?? '')) ?: null;
        $activo = isset($_POST['activo']) ? 1 : 0;
        $flag = trim((string) ($_POST['flag'] ?? ''));

        if ($titulo === '' || $grupo === '' || $cat === '' || $desc === '') { $err[] = 'Título, grupo, categoría y descripción son obligatorios.'; }
        if (!in_array($nivel, ['basico', 'medio', 'avanzado'], true)) { $err[] = 'Nivel no válido.'; }
        if ($tipo !== 'flag') { $err[] = 'Tipo no válido.'; }
        if ($arch !== null && ruta_evidencia($arch) === null) { $err[] = 'La evidencia no existe en privado/evidencias.'; }
        if ($padre !== null) {
            $s = $pdo->prepare('SELECT 1 FROM desafios WHERE id = ?'); $s->execute([$padre]);
            if (!$s->fetchColumn()) { $err[] = 'El paso previo no existe.'; }
            // evitar ciclos
            $cur = $padre; $n = 0;
            while ($id && $cur && $n++ < 50) {
                if ($cur === $id) { $err[] = 'El paso previo crearía un ciclo.'; break; }
                $s = $pdo->prepare('SELECT desafio_padre_id FROM desafios WHERE id = ?'); $s->execute([$cur]);
                $cur = (int) $s->fetchColumn();
            }
        }
        if ($tipo === 'flag' && !$id && $flag === '') { $err[] = 'Un desafío nuevo de tipo flag necesita su flag.'; }

        if (!$err) {
            if ($id) {
                $pdo->prepare('UPDATE desafios SET titulo=?, grupo=?, orden=?, categoria=?, nivel=?, tipo=?, puntos=?, desafio_padre_id=?, descripcion=?, evidencia_archivo=?, activo=? WHERE id=?')
                    ->execute([$titulo, $grupo, $orden, $cat, $nivel, $tipo, $puntos, $padre, $desc, $arch, $activo, $id]);
            } else {
                $pdo->prepare('INSERT INTO desafios (titulo, grupo, orden, categoria, nivel, tipo, puntos, desafio_padre_id, descripcion, evidencia_archivo, activo) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
                    ->execute([$titulo, $grupo, $orden, $cat, $nivel, $tipo, $puntos, $padre, $desc, $arch, $activo]);
                $id = (int) $pdo->lastInsertId();
            }
            if ($tipo === 'flag' && $flag !== '') {
                $pdo->prepare('UPDATE desafios SET flag_hash = ? WHERE id = ?')->execute([flag_hash($flag), $id]);
            }
            flash('ok', 'Desafío guardado.');
            redirigir('desafios.php?editar=' . $id);
        }
        $_GET['editar'] = $id ?: 0;
        $_GET['nuevo'] = $id ? null : 1;
    }

    if ($accion === 'pista_nueva') {
        $id = (int) ($_POST['id'] ?? 0);
        $txt = trim((string) ($_POST['texto'] ?? ''));
        $costo = max(0, min(10000, (int) ($_POST['costo'] ?? 0)));
        if ($id && $txt !== '') {
            $pdo->prepare('INSERT INTO pistas (desafio_id, texto, costo) VALUES (?, ?, ?)')->execute([$id, $txt, $costo]);
            flash('ok', 'Pista agregada.');
        }
        redirigir('desafios.php?editar=' . $id);
    }
    if ($accion === 'pista_borrar') {
        $id = (int) ($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM pistas WHERE id = ? AND desafio_id = ?')->execute([(int) ($_POST['pista_id'] ?? 0), $id]);
        flash('ok', 'Pista eliminada.');
        redirigir('desafios.php?editar=' . $id);
    }
}

$editar = (int) ($_GET['editar'] ?? 0);
$nuevo = !empty($_GET['nuevo']);
cabecera('Desafíos', '../');

if ($editar || $nuevo):
    $d = ['id' => 0, 'titulo' => '', 'grupo' => '', 'orden' => 1, 'categoria' => '', 'nivel' => 'basico', 'tipo' => 'flag',
          'puntos' => 100, 'desafio_padre_id' => null, 'descripcion' => '', 'evidencia_archivo' => null, 'activo' => 1];
    if ($editar) {
        $s = $pdo->prepare('SELECT * FROM desafios WHERE id = ?'); $s->execute([$editar]);
        $d = $s->fetch() ?: $d;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $err) {   // conservar lo escrito
        foreach (['titulo', 'grupo', 'categoria', 'nivel', 'tipo', 'puntos', 'orden', 'descripcion'] as $k) { $d[$k] = $_POST[$k] ?? $d[$k]; }
    }
    $todos = $pdo->query('SELECT id, grupo, titulo FROM desafios ORDER BY grupo, orden')->fetchAll();
    $pistas = $d['id'] ? $pdo->query('SELECT * FROM pistas WHERE desafio_id = ' . (int) $d['id'] . ' ORDER BY id')->fetchAll() : [];
?>
<p><a href="desafios.php">← Volver a la lista</a></p>
<h1><?= $d['id'] ? 'Editar paso #' . (int) $d['id'] : 'Nuevo paso de desafío' ?></h1>
<?php foreach ($err as $m): ?><div class="aviso error"><?= e($m) ?></div><?php endforeach; ?>
<div class="card">
<form method="post">
  <?= csrf_campo() ?><input type="hidden" name="accion" value="guardar"><input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
  <label>Título del paso</label><input type="text" name="titulo" maxlength="120" required value="<?= e($d['titulo']) ?>">
  <label>Grupo (nombre del desafío que agrupa los pasos)</label><input type="text" name="grupo" maxlength="120" required value="<?= e($d['grupo']) ?>">
  <label>Categoría</label><input type="text" name="categoria" maxlength="60" required value="<?= e($d['categoria']) ?>">
  <label>Nivel</label>
  <select name="nivel"><?php foreach (['basico' => 'Básico', 'medio' => 'Medio', 'avanzado' => 'Avanzado'] as $k => $t): ?>
    <option value="<?= $k ?>" <?= $d['nivel'] === $k ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select>
  <input type="hidden" name="tipo" value="flag">
  <label>Puntos</label><input type="number" name="puntos" min="0" max="10000" value="<?= (int) $d['puntos'] ?>">
  <label>Orden dentro del grupo</label><input type="number" name="orden" min="1" max="1000" value="<?= (int) $d['orden'] ?>">
  <label>Paso previo que lo desbloquea</label>
  <select name="padre"><option value="0">— ninguno —</option>
    <?php foreach ($todos as $t): if ((int) $t['id'] === (int) $d['id']) { continue; } ?>
      <option value="<?= (int) $t['id'] ?>" <?= (int) $d['desafio_padre_id'] === (int) $t['id'] ? 'selected' : '' ?>><?= e($t['grupo'] . ' · ' . $t['titulo']) ?></option>
    <?php endforeach; ?></select>
  <label>Enunciado</label><textarea name="descripcion" required><?= e($d['descripcion']) ?></textarea>
  <label>Evidencia (archivo ya subido a privado/evidencias)</label>
  <select name="evidencia"><option value="">— ninguna —</option>
    <?php foreach (archivos_evidencia() as $f): ?><option <?= $d['evidencia_archivo'] === $f ? 'selected' : '' ?>><?= e($f) ?></option><?php endforeach; ?></select>
  <label>Flag <?= $d['id'] ? '(déjala vacía para conservar la actual)' : '' ?> — se guarda solo como hash</label>
  <input type="text" name="flag" autocomplete="off" placeholder="IPSS{...}">
  <label><input type="checkbox" name="activo" value="1" <?= $d['activo'] ? 'checked' : '' ?>> Activo (visible para los jugadores)</label>
  <p><button type="submit">Guardar</button></p>
</form>
</div>

<?php if ($d['id'] && $d['tipo'] === 'flag'): ?>
<div class="card"><h3>Pistas (cada una descuenta puntos al usarla)</h3>
  <?php foreach ($pistas as $p): ?>
    <form method="post" class="pista acciones">
      <?= csrf_campo() ?><input type="hidden" name="accion" value="pista_borrar"><input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
      <input type="hidden" name="pista_id" value="<?= (int) $p['id'] ?>">
      <span><?= e($p['texto']) ?> <strong>(−<?= (int) $p['costo'] ?>)</strong></span><button class="sec" type="submit">Eliminar</button>
    </form>
  <?php endforeach; ?>
  <form method="post">
    <?= csrf_campo() ?><input type="hidden" name="accion" value="pista_nueva"><input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
    <label>Texto de la pista</label><input type="text" name="texto" maxlength="500" required>
    <label>Costo en puntos</label><input type="number" name="costo" min="0" value="25">
    <p><button type="submit">Agregar pista</button></p>
  </form>
</div>
<?php endif; ?>

<?php else:
    $lista = $pdo->query('SELECT d.*, (SELECT COUNT(*) FROM pistas p WHERE p.desafio_id = d.id) npistas FROM desafios d ORDER BY categoria, grupo, orden, id')->fetchAll();
?>
<h1>Desafíos</h1>
<p><a class="btn" href="desafios.php?nuevo=1">+ Nuevo paso</a></p>
<table>
  <tr><th>ID</th><th>Grupo · paso</th><th>Categoría</th><th>Nivel</th><th>Tipo</th><th>Pts</th><th>Previo</th><th>Pistas</th><th>Activo</th><th></th></tr>
  <?php foreach ($lista as $d): ?>
    <tr><td><?= (int) $d['id'] ?></td><td><?= e($d['grupo']) ?> · <?= e($d['titulo']) ?></td><td><?= e($d['categoria']) ?></td>
        <td><?= e($d['nivel']) ?></td><td><?= e($d['tipo']) ?></td><td><?= (int) $d['puntos'] ?></td>
        <td><?= $d['desafio_padre_id'] ? (int) $d['desafio_padre_id'] : '—' ?></td><td><?= (int) $d['npistas'] ?></td>
        <td><?= $d['activo'] ? 'Sí' : 'No' ?></td><td><a href="desafios.php?editar=<?= (int) $d['id'] ?>">Editar</a></td></tr>
  <?php endforeach; ?>
</table>
<?php endif; pie();
