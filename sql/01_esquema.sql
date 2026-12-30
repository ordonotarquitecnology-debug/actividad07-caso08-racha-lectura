-- base de datos del club de lectura
CREATE DATABASE IF NOT EXISTS club_lectura CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE club_lectura;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS confirmaciones, detalle_racha, resultados, versiones, entregas, rachas, socios, cuentas, sedes;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE sedes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(40) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE cuentas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(30) NOT NULL UNIQUE,
    clave_hash VARCHAR(255) NOT NULL,
    nombre VARCHAR(80) NOT NULL,
    rol ENUM('operador','supervisor','auditor') NOT NULL,
    sede_id INT NOT NULL,
    FOREIGN KEY (sede_id) REFERENCES sedes(id)
) ENGINE=InnoDB;

CREATE TABLE socios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(10) NOT NULL UNIQUE,
    nombre VARCHAR(80) NOT NULL,
    sede_id INT NOT NULL,
    FOREIGN KEY (sede_id) REFERENCES sedes(id)
) ENGINE=InnoDB;

-- expediente: una sola campaña de ocho semanas por socio
CREATE TABLE rachas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    socio_id INT NOT NULL,
    sede_id INT NOT NULL,
    autor_id INT NOT NULL,
    estado ENUM('borrador','en_revision','devuelta','confirmada') NOT NULL DEFAULT 'borrador',
    version INT NOT NULL DEFAULT 1,
    motivo VARCHAR(255) NULL,
    creada_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_campania_socio (socio_id),
    KEY idx_sede_estado (sede_id, estado),
    FOREIGN KEY (socio_id) REFERENCES socios(id),
    FOREIGN KEY (sede_id) REFERENCES sedes(id),
    FOREIGN KEY (autor_id) REFERENCES cuentas(id)
) ENGINE=InnoDB;

-- reseñas: datos de origen
CREATE TABLE entregas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    racha_id INT NOT NULL,
    codigo VARCHAR(20) NOT NULL UNIQUE,
    semana TINYINT NOT NULL,
    estado ENUM('aprobada','pendiente') NOT NULL,
    CONSTRAINT chk_semana CHECK (semana BETWEEN 1 AND 8),
    FOREIGN KEY (racha_id) REFERENCES rachas(id)
) ENGINE=InnoDB;

-- historial de versiones con la copia de lo que se envio
CREATE TABLE versiones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    racha_id INT NOT NULL,
    version INT NOT NULL,
    accion ENUM('enviada','devuelta','confirmada') NOT NULL,
    cuenta_id INT NOT NULL,
    motivo VARCHAR(255) NULL,
    contenido LONGTEXT NOT NULL,
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_version_accion (racha_id, version, accion),
    FOREIGN KEY (racha_id) REFERENCES rachas(id),
    FOREIGN KEY (cuenta_id) REFERENCES cuentas(id)
) ENGINE=InnoDB;

CREATE TABLE resultados (
    id INT AUTO_INCREMENT PRIMARY KEY,
    racha_id INT NOT NULL,
    rama ENUM('sin_premio','con_premio') NOT NULL,
    semanas_validas TINYINT NOT NULL,
    premios TINYINT NOT NULL,
    puntos_base INT NOT NULL,
    puntos_premio INT NOT NULL,
    puntos_total INT NOT NULL,
    UNIQUE KEY uq_resultado_racha (racha_id),
    FOREIGN KEY (racha_id) REFERENCES rachas(id)
) ENGINE=InnoDB;

-- valores usados al confirmar, no cambian si el origen se edita
CREATE TABLE detalle_racha (
    id INT AUTO_INCREMENT PRIMARY KEY,
    resultado_id INT NOT NULL,
    origen_id INT NOT NULL,
    codigo VARCHAR(20) NOT NULL,
    semana TINYINT NOT NULL,
    estado ENUM('aprobada','pendiente') NOT NULL,
    puntos INT NOT NULL,
    UNIQUE KEY uq_detalle_origen (resultado_id, origen_id),
    FOREIGN KEY (resultado_id) REFERENCES resultados(id),
    FOREIGN KEY (origen_id) REFERENCES entregas(id)
) ENGINE=InnoDB;

-- uq_confirmacion_racha impide confirmar dos veces aunque entren dos conexiones
CREATE TABLE confirmaciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    clave CHAR(32) NOT NULL,
    huella CHAR(64) NOT NULL,
    cuenta_id INT NOT NULL,
    racha_id INT NOT NULL,
    resultado_id INT NOT NULL,
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_confirmacion_clave (clave),
    UNIQUE KEY uq_confirmacion_racha (racha_id),
    UNIQUE KEY uq_confirmacion_resultado (resultado_id),
    KEY idx_confirmacion_fecha (fecha),
    FOREIGN KEY (cuenta_id) REFERENCES cuentas(id),
    FOREIGN KEY (racha_id) REFERENCES rachas(id),
    FOREIGN KEY (resultado_id) REFERENCES resultados(id)
) ENGINE=InnoDB;
