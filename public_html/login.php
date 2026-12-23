<?php
require __DIR__ . '/_ruta.php';
if (usuario_actual()) { redirigir('index.php'); }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $correo = strtolower(trim((string) ($_POST['correo'] ?? '')));
    $clave  = (string) ($_POST['clave'] ?? '');
    $k = hash('sha256', 'login|' . $correo . '|' . ip_cliente());
    $ventana = max(1, (int) cfg('ventana_login_min', 15));

    $st = db()->prepare('SELECT COUNT(*) FROM intentos_login WHERE clave = ? AND fecha > NOW() - INTERVAL ' . $ventana . ' MINUTE');
    $st->execute([$k]);
    if ((int) $st->fetchColumn() >= (int) cfg('max_login_intentos', 8)) {
        $error = 'Demasiados intentos fallidos. Espera unos minutos e inténtalo de nuevo.';
    } else {
        $st = db()->prepare('SELECT id, clave_hash FROM usuarios WHERE correo = ?');
        $st->execute([$correo]);
        $u = $st->fetch();
        // hash falso para que el tiempo de respuesta no delate si el correo existe
        $hash = $u['clave_hash'] ?? '$2y$10$usesomesillystringforsaltuQ0oV5Jz9mQe6bF7m2pB1u0h5kQnYy1Vq';
        $ok = password_verify($clave, $hash) && $u;
        if ($ok) {
            db()->prepare('DELETE FROM intentos_login WHERE clave = ?')->execute([$k]);
            if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
                db()->prepare('UPDATE usuarios SET clave_hash = ? WHERE id = ?')
                    ->execute([password_hash($clave, PASSWORD_DEFAULT), $u['id']]);
            }
            session_regenerate_id(true);
            $_SESSION['uid'] = (int) $u['id'];
            unset($_SESSION['csrf']);
            evento((int) $u['id'], 'login', '');
            redirigir('index.php');
        }
        db()->prepare('INSERT INTO intentos_login (clave, fecha) VALUES (?, NOW())')->execute([$k]);
        $error = 'Correo o contraseña incorrectos.';
    }
}
cabecera('Ingresar');
?>
<div class="centro card">
  <h1>Ingresar</h1>
  <?php if ($error): ?><div class="aviso error"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_campo() ?>
    <label for="correo">Correo</label>
    <input type="email" id="correo" name="correo" required>
    <label for="clave">Contraseña</label>
    <input type="password" id="clave" name="clave" required autocomplete="current-password">
    <p><button type="submit">Entrar</button></p>
  </form>
</div>
<?php pie();
