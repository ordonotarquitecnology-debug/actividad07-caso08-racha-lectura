-- consultas para comprobar cada prueba
USE club_lectura;
SET time_zone = '-05:00';

-- p01: semanas distintas aprobadas (4, no 5 reseñas)
SELECT COUNT(DISTINCT semana) AS semanas, COUNT(*) AS resenas
  FROM entregas WHERE racha_id = 1 AND estado = 'aprobada';

-- p01, p02, p04: resultado y version
SELECT r.estado, r.version, x.semanas_validas, x.premios, x.puntos_total
  FROM rachas r LEFT JOIN resultados x ON x.racha_id = r.id WHERE r.id = 1;

-- p03: ninguna reseña fuera de rango
SELECT COUNT(*) AS resenas, MAX(semana) AS semana_mayor FROM entregas WHERE racha_id = 1;

-- p05: confirmaciones por sede
SELECT ra.sede_id, s.codigo, x.puntos_total
  FROM confirmaciones c
  JOIN rachas ra ON ra.id = c.racha_id
  JOIN socios s ON s.id = ra.socio_id
  JOIN resultados x ON x.id = c.resultado_id;

-- p06, p07, p08: cuantos movimientos hay del expediente 1
SELECT (SELECT COUNT(*) FROM resultados WHERE racha_id = 1) AS resultados,
       (SELECT COUNT(*) FROM confirmaciones WHERE racha_id = 1) AS confirmaciones,
       (SELECT COUNT(*) FROM versiones WHERE racha_id = 1 AND accion = 'confirmada') AS historial;

-- resumen con el procedimiento almacenado
CALL sp_resumen_puntos(1, DATE_FORMAT(CURDATE(), '%Y-%m-01'), CURDATE());
