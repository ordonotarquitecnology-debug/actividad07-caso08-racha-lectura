-- resumen de puntos por socio, lo usan la pantalla y el csv
USE club_lectura;

DROP PROCEDURE IF EXISTS sp_resumen_puntos;

CREATE PROCEDURE sp_resumen_puntos(IN p_sede INT, IN p_desde DATE, IN p_hasta DATE)
SQL SECURITY INVOKER
READS SQL DATA
SELECT s.codigo,
       s.nombre AS socio,
       COUNT(*) AS confirmaciones,
       SUM(r.semanas_validas) AS semanas,
       SUM(r.premios) AS premios,
       SUM(r.puntos_total) AS puntos
  FROM confirmaciones c
  JOIN resultados r ON r.id = c.resultado_id
  JOIN rachas ra ON ra.id = c.racha_id
  JOIN socios s ON s.id = ra.socio_id
 WHERE ra.sede_id = p_sede
   AND c.fecha >= p_desde
   AND c.fecha < p_hasta + INTERVAL 1 DAY
 GROUP BY s.id, s.codigo, s.nombre
 ORDER BY s.codigo;
