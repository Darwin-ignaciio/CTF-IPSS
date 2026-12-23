# CTF IPSS · plataforma en PHP + MySQL (formato Jeopardy)

Plataforma educativa para hosting compartido (cPanel). Sin Docker, sin máquinas virtuales:
los desafíos entregan **evidencias para analizar**, no servidores vulnerables.
Probada con PHP 8.3 y MariaDB 10.11 (requiere PHP 8.0+; ideal 8.1+).

## Estructura
```
ctf-ipss/
├── public_html/            ← lo único visible en internet
│   ├── index.php           tablero (pasos encadenados)
│   ├── registro.php · login.php · logout.php
│   ├── desafio.php         enunciado + evidencia + envío de flag + pistas
│   ├── marcador.php
│   ├── descargar.php       entrega evidencias solo a quien desbloqueó el paso
│   ├── admin/              desafíos y pistas · actividad (CSV)
│   ├── assets/css/
│   ├── _ruta.php           ÚNICO lugar que apunta a la carpeta privado/
│   └── .htaccess
├── privado/                ← fuera de public_html
│   ├── config.ejemplo.php  copiar como config.php y editar
│   ├── lib/                bootstrap.php (seguridad) y vista.php
│   └── evidencias/         archivos de cada desafío (login_fuente.html, incidente.pcap, …)
├── sql/instalacion.sql     tablas (sin desafíos)
├── sql/lab_sqli.sql        base aislada del laboratorio D-04 (ejecutar una vez como root)
└── sql/desafios_ctf.sql    los 8 desafíos D-01…D-08 (24 pasos) con flags hasheadas y pistas
```

## Prueba local (XAMPP)
1. Copia la carpeta `ctf-ipss` a `C:\xampp\htdocs\`.
2. Inicia Apache y MySQL en XAMPP. En `http://localhost/phpmyadmin` crea la base `ctf` (cotejamiento `utf8mb4_unicode_ci`) e **importa** `sql/instalacion.sql` y **después** `sql/desafios_ctf.sql`. Luego, para el laboratorio D-04, abre la pestaña **SQL** de phpMyAdmin (con el usuario root) y ejecuta el contenido de `sql/lab_sqli.sql` (crea la base `ctf_lab` y el usuario de solo lectura `ctf_lab_ro`; no requiere extensiones de PHP).
3. Copia `privado/config.ejemplo.php` como `privado/config.php`. Usa `db_nombre = ctf`, `db_usuario = root`, `db_clave = ''` y `forzar_https = false`.
4. Abre `http://localhost/ctf-ipss/public_html/`. Regístrate, luego en phpMyAdmin ejecuta
   `UPDATE usuarios SET rol='admin' WHERE correo='tu_correo';` para crear al primer administrador.

## Despliegue en el hosting
1. Verifica en cPanel: versión de PHP (8.1+), MySQL/MariaDB, phpMyAdmin, SSL y límite de subida.
2. Crea la base de datos y un usuario con todos los permisos sobre ella (cPanel › Bases de datos MySQL).
3. Importa `sql/instalacion.sql` y luego `sql/desafios_ctf.sql` desde phpMyAdmin. Después ejecuta `sql/lab_sqli.sql` como administrador de MariaDB (`sudo mariadb < sql/lab_sqli.sql`) para el laboratorio D-04. No hace falta ninguna extensión extra de PHP.
4. Por FTP/SFTP sube **`public_html/*` dentro de `public_html`** y **`privado/` al mismo nivel que `public_html`** (tu carpeta de usuario). Si tu hosting la deja en otro sitio, edita solo la línea de `public_html/_ruta.php`.
5. Crea `privado/config.php` con los datos reales del plan y deja `forzar_https = true`. Activa la redirección HTTPS en `.htaccess` cuando el SSL esté listo.
6. Regístrate y conviértete en admin (misma sentencia SQL de arriba).
7. Entra a `admin/desafios.php`, **desactiva o reemplaza** el desafío de ejemplo (sus flags están en la guía) y publica los tuyos.

## Cómo agregar un desafío
1. Sube la evidencia por FTP a `privado/evidencias/` (nombre sin espacios: letras, números, `.`, `_`, `-`).
   Los archivos de texto (`.txt .eml .log .csv .json .md .html .xml`) se muestran en pantalla; todos se pueden descargar.
2. En `Administración › Desafíos › + Nuevo paso`: elige grupo, categoría, nivel, puntos, evidencia y la flag (se guarda solo como hash).
3. Para encadenar pasos usa «Paso previo».
4. Agrega pistas con su costo (descuentan puntos al usarlas).

## Lista de seguridad de la guía → dónde está
| Punto | Implementación |
|---|---|
| Consultas preparadas PDO | `db()` con `EMULATE_PREPARES=false`; ninguna consulta concatena datos del usuario |
| `password_hash` / `password_verify` | `registro.php`, `login.php` (con rehash automático) |
| Flags como hash | `flag_hash()`; comparación con `hash_equals` en el servidor |
| Token CSRF | `csrf_campo()` / `csrf_verificar()` en todos los formularios POST |
| Límite de intentos | flags por usuario/minuto, login por correo+IP, registro por IP |
| `config.php` y evidencias fuera de public_html | `privado/` + `ruta_evidencia()` (bloquea `../`) |
| `.htaccess` sin listado, errores ocultos | `Options -Indexes`, `display_errors=0` |
| HTTPS y cookies HttpOnly/Secure | redirección 301, HSTS, cookie `HttpOnly; Secure; SameSite=Lax` |

Además: cabecera CSP, `X-Frame-Options`, escape de toda salida (`e()`), inyección de fórmulas bloqueada en el CSV exportado y registro de eventos (apertura, envíos, pistas, descargas).

## Opciones útiles en `config.php`
- `dominios_permitidos`: por ejemplo `['ipss.cl']` para aceptar solo correos institucionales.
- `codigo_registro`: código de invitación que entregas en clase (recomendado si el CTF queda en internet).
- `pepper`: si lo defines, las flags usan HMAC-SHA256 (vuelve a guardar cada flag desde el panel tras cambiarlo).

## Puntaje
Puntos del paso − costo de las pistas usadas en ese paso (mínimo 0). Los pasos con rúbrica suman `puntos × nota/100` cuando el docente los evalúa.


## Desafíos incluidos (D-01 … D-08)
Evidencias en `privado/evidencias/` (fuera de la web; se sirven con sesión y control de acceso): `login_fuente.html`, `mensajes_cifrados.txt`, `osint_fuentes.txt`, `incidente.pcap`, `auth.log`, `access.log`, `crackme_ipss` (ELF de Linux, inofensivo; solo analizar en VM aislada), `app.js`. D-04 usa el laboratorio aislado `lab/buscar.php` (base MySQL `ctf_lab` con datos ficticios y un usuario de solo lectura). Los ids 11–99 están reservados; `desafios_ctf.sql` los reemplaza. Todo es sintético y para el laboratorio autorizado. El solucionario se entrega aparte (no subir al hosting).
