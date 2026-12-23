-- ============================================================
-- Laboratorio del desafío D-04 (inyección SQL): base AISLADA con datos ficticios.
-- Ejecutar UNA VEZ como administrador de MySQL/MariaDB (en XAMPP: phpMyAdmin con el usuario root,
-- pestaña SQL). NO necesita extensiones de PHP.
-- Crea la base «ctf_lab» y un usuario «ctf_lab_ro» con permiso SOLO de lectura (SELECT) sobre ella.
-- Ese usuario no puede ver ni modificar la base real de la plataforma (usuarios, flags, etc.).
-- Si cambias la clave, indícala en privado/config.php: 'lab_clave' => '...'.
-- ============================================================
SET NAMES utf8mb4;
DROP DATABASE IF EXISTS ctf_lab;
CREATE DATABASE ctf_lab CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ctf_lab;

CREATE TABLE productos (
  id INT PRIMARY KEY, nombre VARCHAR(80), categoria VARCHAR(40), precio INT, activo TINYINT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO productos VALUES
 (1, 'Teclado mecánico K1', 'Periféricos', 24990, 1),
 (2, 'Mouse inalámbrico M3', 'Periféricos', 12990, 1),
 (3, 'Monitor 24 pulgadas FHD', 'Pantallas', 99990, 1),
 (4, 'Cable HDMI 2 m', 'Accesorios', 4990, 1),
 (5, 'Router doble banda R5', 'Redes', 45990, 1),
 (6, 'Switch 8 puertos S8', 'Redes', 29990, 1),
 (7, 'Licencia antivirus 1 año', 'Software', 15990, 1),
 (8, 'Webcam HD W2', 'Periféricos', 17990, 1),
 (9, 'Prototipo CAM-Z9 (uso interno)', 'Interno', 0, 0);

CREATE TABLE usuarios_internos (
  id INT PRIMARY KEY, usuario VARCHAR(40), clave_hash VARCHAR(64), rol VARCHAR(20)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO usuarios_internos VALUES
 (1, 'lvera',     '4c1f0e7a92d5b836c0a1e94f7b23d658', 'soporte'),
 (2, 'mrojas',    'b7e20c94a1f35d68e0c2917a4d86f3b5', 'finanzas'),
 (3, 'admin_lab', '9f2c7a41d0b86e35a1c4f7d2e8b05963', 'admin');

CREATE TABLE config_secreta (
  clave VARCHAR(40), valor VARCHAR(120)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO config_secreta VALUES
 ('api_demo', 'demo-0000'),
 ('flag_final', 'IPSS{lee_tablas_con_union_select}');

-- Usuario de solo lectura, limitado a esta base y a conexiones locales.
DROP USER IF EXISTS 'ctf_lab_ro'@'localhost';
CREATE USER 'ctf_lab_ro'@'localhost' IDENTIFIED BY 'lab-solo-lectura-2026';
GRANT SELECT ON ctf_lab.* TO 'ctf_lab_ro'@'localhost';
FLUSH PRIVILEGES;
