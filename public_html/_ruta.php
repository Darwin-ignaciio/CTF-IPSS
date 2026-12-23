<?php
// Único punto donde se indica dónde está la carpeta "privado".
// Debe quedar FUERA de public_html (al mismo nivel que ella). Si en tu hosting
// queda en otra ubicación, cambia solo la ruta de la línea siguiente.
define('PRIVADO', __DIR__ . '/../privado');
require PRIVADO . '/lib/bootstrap.php';
