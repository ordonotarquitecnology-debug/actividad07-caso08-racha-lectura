-- solo base de prueba: hace fallar la segunda escritura de la confirmacion
USE club_lectura;
CREATE TRIGGER tr_fallo_detalle BEFORE INSERT ON detalle_racha
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'fallo simulado';

-- al terminar:
-- DROP TRIGGER tr_fallo_detalle;
