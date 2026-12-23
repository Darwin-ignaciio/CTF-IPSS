-- ============================================================
-- CTF IPSS · instalacion.sql
-- Importar desde phpMyAdmin (base de datos ya creada y seleccionada).
-- Compatible con MySQL 5.7+ / MariaDB 10.3+ (utf8mb4).
-- ============================================================
SET NAMES utf8mb4;

CREATE TABLE usuarios (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre      VARCHAR(40)  NOT NULL,
  correo      VARCHAR(190) NOT NULL,
  clave_hash  VARCHAR(255) NOT NULL,
  rol         ENUM('jugador','admin') NOT NULL DEFAULT 'jugador',
  creado      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_correo (correo),
  UNIQUE KEY uq_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE desafios (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  titulo            VARCHAR(120) NOT NULL,
  grupo             VARCHAR(120) NOT NULL,           -- nombre del desafío que agrupa los pasos
  orden             INT NOT NULL DEFAULT 1,
  categoria         VARCHAR(60)  NOT NULL,
  nivel             ENUM('basico','medio','avanzado') NOT NULL DEFAULT 'basico',
  tipo              ENUM('flag') NOT NULL DEFAULT 'flag',
  puntos            INT UNSIGNED NOT NULL DEFAULT 0,
  flag_hash         CHAR(64) NULL,                   -- nunca la flag en texto plano
  desafio_padre_id  INT UNSIGNED NULL,               -- paso que lo desbloquea
  descripcion       TEXT NOT NULL,
  evidencia_archivo VARCHAR(120) NULL,               -- archivo en privado/evidencias
  activo            TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  KEY idx_padre (desafio_padre_id),
  CONSTRAINT fk_desafio_padre FOREIGN KEY (desafio_padre_id) REFERENCES desafios (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pistas (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  desafio_id  INT UNSIGNED NOT NULL,
  texto       TEXT NOT NULL,
  costo       INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_pista_desafio (desafio_id),
  CONSTRAINT fk_pista_desafio FOREIGN KEY (desafio_id) REFERENCES desafios (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pistas_usadas (
  usuario_id INT UNSIGNED NOT NULL,
  pista_id   INT UNSIGNED NOT NULL,
  fecha      DATETIME NOT NULL,
  PRIMARY KEY (usuario_id, pista_id),
  CONSTRAINT fk_pu_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE,
  CONSTRAINT fk_pu_pista   FOREIGN KEY (pista_id)   REFERENCES pistas (id)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE envios (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario_id     INT UNSIGNED NOT NULL,
  desafio_id     INT UNSIGNED NOT NULL,
  intento        VARCHAR(200) NOT NULL DEFAULT '',
  correcto       TINYINT(1) NOT NULL DEFAULT 0,
  puntos         INT UNSIGNED NOT NULL DEFAULT 0,
  resuelto_unico TINYINT NULL,                       -- 1 solo si es correcto: impide puntuar dos veces
  fecha          DATETIME NOT NULL,
  ip             VARCHAR(45) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_resuelto (usuario_id, desafio_id, resuelto_unico),
  KEY idx_envio_fecha (usuario_id, fecha),
  CONSTRAINT fk_env_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE,
  CONSTRAINT fk_env_desafio FOREIGN KEY (desafio_id) REFERENCES desafios (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE eventos (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario_id  INT UNSIGNED NULL,
  desafio_id  INT UNSIGNED NULL,
  tipo        VARCHAR(30)  NOT NULL,
  detalle     VARCHAR(255) NOT NULL DEFAULT '',
  fecha       DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_ev (usuario_id, desafio_id, tipo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE intentos_login (
  id     BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  clave  CHAR(64) NOT NULL,
  fecha  DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_il (clave, fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Los desafíos D-01 a D-08 se cargan con sql/desafios_ctf.sql (ejecútalo después de este archivo).

-- Para crear al primer administrador: regístrate en la plataforma y luego, en phpMyAdmin, ejecuta:
--   UPDATE usuarios SET rol = 'admin' WHERE correo = 'tu_correo@ejemplo.cl';
