<?php
require __DIR__ . '/_ruta.php';
if (usuario_actual()) { redirigir('index.php'); }

$errores = [];
$v = ['nombre' => '', 'correo' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $v['nombre'] = trim((string) ($_POST['nombre'] ?? ''));
    $v['correo'] = strtolower(trim((string) ($_POST['correo'] ?? '')));
    $clave  = (string) ($_POST['clave'] ?? '');
    $clave2 = (string) ($_POST['clave2'] ?? '');
    $codigo = (string) ($_POST['codigo'] ?? '');

    // límite por IP: 10 registros por hora
    $kreg = hash('sha256', 'reg|' . ip_cliente());
    $st = db()->prepare('SELECT COUNT(*) FROM intentos_login WHERE clave = ? AND fecha > NOW() - INTERVAL 60 MINUTE');
    $st->execute([$kreg]);
    if ((int) $st->fetchColumn() >= 10) { $errores[] = 'Demasiados registros desde tu conexión. Intenta más tarde.'; }

    if (!cfg('registro_abierto', true)) { $errores[] = 'El registro está cerrado.'; }
    if (!preg_match('/^[\p{L}\p{N} ._-]{3,40}$/u', $v['nombre'])) {
        $errores[] = 'El alias debe tener entre 3 y 40 caracteres (letras, números, espacio, . _ -).';
    }
    if (!filter_var($v['correo'], FILTER_VALIDATE_EMAIL) || strlen($v['correo']) > 190) { $errores[] = 'Correo no válido.'; }
    $dom = (array) cfg('dominios_permitidos', []);
    if ($dom && filter_var($v['correo'], FILTER_VALIDATE_EMAIL)) {
        $d = substr(strrchr($v['correo'], '@'), 1);
        if (!in_array($d, array_map('strtolower', $dom), true)) { $errores[] = 'Usa tu correo institucional.'; }
    }
    if (strlen($clave) < 10) { $errores[] = 'La contraseña debe tener al menos 10 caracteres.'; }
    if (strlen($clave) > 200) { $errores[] = 'La contraseña es demasiado larga.'; }
    if ($clave !== $clave2) { $errores[] = 'Las contraseñas no coinciden.'; }
    $cod = (string) cfg('codigo_registro', '');
    if ($cod !== '' && !hash_equals($cod, $codigo)) { $errores[] = 'Código de invitación incorrecto.'; }

    if (!$errores) {
        db()->prepare('INSERT INTO intentos_login (clave, fecha) VALUES (?, NOW())')->execute([$kreg]);
        try {
            $st = db()->prepare('INSERT INTO usuarios (nombre, correo, clave_hash, rol) VALUES (?, ?, ?, ?)');
            $st->execute([$v['nombre'], $v['correo'], password_hash($clave, PASSWORD_DEFAULT), 'jugador']);
            evento((int) db()->lastInsertId(), 'registro', '');
            flash('ok', 'Cuenta creada. Ya puedes ingresar.');
            redirigir('login.php');
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') { $errores[] = 'No se pudo registrar con esos datos (alias o correo ya en uso).'; }
            else { throw $ex; }
        }
    }
}

cabecera('Registro');
?>
<div class="centro card">
  <h1>Crear cuenta</h1>
  <?php foreach ($errores as $m): ?><div class="aviso error"><?= e($m) ?></div><?php endforeach; ?>
  <form method="post" autocomplete="off">
    <?= csrf_campo() ?>
    <label for="nombre">Alias (se verá en el marcador)</label>
    <input type="text" id="nombre" name="nombre" maxlength="40" required value="<?= e($v['nombre']) ?>">
    <label for="correo">Correo</label>
    <input type="email" id="correo" name="correo" maxlength="190" required value="<?= e($v['correo']) ?>">
    <label for="clave">Contraseña (mínimo 10 caracteres)</label>
    <input type="password" id="clave" name="clave" required autocomplete="new-password">
    <label for="clave2">Repite la contraseña</label>
    <input type="password" id="clave2" name="clave2" required autocomplete="new-password">
    <?php if ((string) cfg('codigo_registro', '') !== ''): ?>
      <label for="codigo">Código de invitación</label>
      <input type="text" id="codigo" name="codigo" required>
    <?php endif; ?>
    <p><button type="submit">Registrarme</button></p>
  </form>
</div>
<?php pie();
