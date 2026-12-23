<?php
// Plantilla HTML compartida. Todo lo que se imprime pasa por e().

function cabecera(string $titulo, string $base = ''): void {
    $u = usuario_actual();
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8">'
       . '<meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<title>' . e($titulo) . ' · ' . e(cfg('app_nombre', 'CTF IPSS')) . '</title>'
       . '<link rel="stylesheet" href="' . e($base) . 'assets/css/estilo.css"></head><body>';
    echo '<header class="top"><div class="wrap"><a class="marca" href="' . e($base) . 'index.php">'
       . e(cfg('app_nombre', 'CTF IPSS')) . '</a><nav>';
    if ($u) {
        echo '<a href="' . e($base) . 'index.php">Desafíos</a>'
           . '<a href="' . e($base) . 'marcador.php">Marcador</a>';
        if ($u['rol'] === 'admin') { echo '<a href="' . e($base) . 'admin/index.php">Administración</a>'; }
        echo '<form method="post" action="' . e($base) . 'logout.php" class="inline">' . csrf_campo()
           . '<button class="link" type="submit">Salir (' . e($u['nombre']) . ')</button></form>';
    } else {
        echo '<a href="' . e($base) . 'login.php">Ingresar</a><a href="' . e($base) . 'registro.php">Registrarse</a>';
    }
    echo '</nav></div></header><main class="wrap">';
    foreach (($_SESSION['flash'] ?? []) as [$tipo, $msg]) {
        echo '<div class="aviso ' . e($tipo) . '">' . e($msg) . '</div>';
    }
    unset($_SESSION['flash']);
}

function pie(): void {
    echo '</main><footer class="wrap pie">Plataforma educativa de práctica en ciberseguridad. '
       . 'Los desafíos usan datos y dominios ficticios.</footer></body></html>';
}
