-- datos de partida; se puede volver a importar para restaurar las pruebas
USE club_lectura;
SET time_zone = '-05:00';

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE confirmaciones;
TRUNCATE TABLE detalle_racha;
TRUNCATE TABLE resultados;
TRUNCATE TABLE versiones;
TRUNCATE TABLE entregas;
TRUNCATE TABLE rachas;
TRUNCATE TABLE socios;
TRUNCATE TABLE cuentas;
TRUNCATE TABLE sedes;
SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO sedes (id, nombre) VALUES (1, 'Centro'), (2, 'Sur');

-- clave de todas las cuentas de prueba: club123
INSERT INTO cuentas (id, usuario, clave_hash, nombre, rol, sede_id) VALUES
(1, 'op.centro',  '$2y$10$yNhGz/CrdGzT96eOvVB6sOuZmDIBoPG7IZ0gXFmQC8T3bf.ajS.36', 'Operador Centro',   'operador',   1),
(2, 'sup.centro', '$2y$10$yNhGz/CrdGzT96eOvVB6sOuZmDIBoPG7IZ0gXFmQC8T3bf.ajS.36', 'Supervisor Centro', 'supervisor', 1),
(3, 'aud.centro', '$2y$10$yNhGz/CrdGzT96eOvVB6sOuZmDIBoPG7IZ0gXFmQC8T3bf.ajS.36', 'Auditoría Centro',  'auditor',    1),
(4, 'op.sur',     '$2y$10$yNhGz/CrdGzT96eOvVB6sOuZmDIBoPG7IZ0gXFmQC8T3bf.ajS.36', 'Operador Sur',      'operador',   2),
(5, 'sup.sur',    '$2y$10$yNhGz/CrdGzT96eOvVB6sOuZmDIBoPG7IZ0gXFmQC8T3bf.ajS.36', 'Supervisor Sur',    'supervisor', 2),
(6, 'aud.sur',    '$2y$10$yNhGz/CrdGzT96eOvVB6sOuZmDIBoPG7IZ0gXFmQC8T3bf.ajS.36', 'Auditoría Sur',     'auditor',    2);

INSERT INTO socios (id, codigo, nombre, sede_id) VALUES
(1, 'L1', 'Socia Lucía', 1),
(2, 'L2', 'Socio Mateo', 1),
(3, 'S1', 'Socia Rosa', 2),
(4, 'S2', 'Socio Iván', 2);

INSERT INTO rachas (id, socio_id, sede_id, autor_id, estado, version) VALUES
(1, 1, 1, 1, 'en_revision', 1),
(2, 3, 2, 4, 'confirmada', 2);

-- socia L1: aprobadas en semanas 1, 2, 2, 3, 5 y una pendiente en la 4
INSERT INTO entregas (id, racha_id, codigo, semana, estado) VALUES
(1, 1, 'R-L1-01', 1, 'aprobada'),
(2, 1, 'R-L1-02', 2, 'aprobada'),
(3, 1, 'R-L1-03', 2, 'aprobada'),
(4, 1, 'R-L1-04', 3, 'aprobada'),
(5, 1, 'R-L1-05', 4, 'pendiente'),
(6, 1, 'R-L1-06', 5, 'aprobada'),
(7, 2, 'R-S1-01', 1, 'aprobada'),
(8, 2, 'R-S1-02', 2, 'aprobada');

INSERT INTO versiones (racha_id, version, accion, cuenta_id, contenido) VALUES
(1, 1, 'enviada', 1, '{"socio":"L1","entregas":[{"codigo":"R-L1-01","semana":1,"estado":"aprobada"},{"codigo":"R-L1-02","semana":2,"estado":"aprobada"},{"codigo":"R-L1-03","semana":2,"estado":"aprobada"},{"codigo":"R-L1-04","semana":3,"estado":"aprobada"},{"codigo":"R-L1-05","semana":4,"estado":"pendiente"},{"codigo":"R-L1-06","semana":5,"estado":"aprobada"}]}'),
(2, 1, 'enviada', 4, '{"socio":"S1","entregas":[{"codigo":"R-S1-01","semana":1,"estado":"aprobada"},{"codigo":"R-S1-02","semana":2,"estado":"aprobada"}]}'),
(2, 2, 'confirmada', 5, '{"socio":"S1","entregas":[{"codigo":"R-S1-01","semana":1,"estado":"aprobada"},{"codigo":"R-S1-02","semana":2,"estado":"aprobada"}]}');

INSERT INTO resultados (id, racha_id, rama, semanas_validas, premios, puntos_base, puntos_premio, puntos_total)
VALUES (1, 2, 'sin_premio', 2, 0, 4, 0, 4);

INSERT INTO detalle_racha (resultado_id, origen_id, codigo, semana, estado, puntos) VALUES
(1, 7, 'R-S1-01', 1, 'aprobada', 2),
(1, 8, 'R-S1-02', 2, 'aprobada', 2);

INSERT INTO confirmaciones (clave, huella, cuenta_id, racha_id, resultado_id)
VALUES ('00000000000000000000000000000001', SHA2('dato-inicial-sur', 256), 5, 2, 1);
