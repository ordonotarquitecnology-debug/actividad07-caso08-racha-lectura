Evidencias de pruebas

Entorno: PHP 8.4.25 o superior, MariaDB 10.11, servidor integrado de PHP.
Salida completa de la ejecución: pruebas/resultados.txt

Antes de cada prueba se restauran los datos con el "sql/02_datos.sql"
Las pruebas se ejecutan con:
php pruebas/pruebas.php http://localhost:8000

Esa ejecución envía las peticiones HTTP y consulta la base de datos.

1. P01. Cuatro semanas y un premio

Cuenta: sup.centro
Pasos: abrir el expediente L1 y pulsar Confirmar.
Datos: aprobadas en semanas 1, 2, 2, 3 y 5; pendiente en la semana 4.
Esperado: 303, 4 semanas, 1 premio, 13 puntos, versión 2.
Real: 303; 4, 1, 13; confirmada, 2.
Commit: da54eb0

SQL de comprobación:
SELECT COUNT(DISTINCT semana) AS semanas, COUNT(*) AS resenas
  FROM entregas WHERE racha_id = 1 AND estado = 'aprobada';
SELECT r.estado, r.version, x.semanas_validas, x.premios, x.puntos_total
  FROM rachas r LEFT JOIN resultados x ON x.racha_id = r.id WHERE r.id = 1;

Capturas:
"pruebas/capturas/03_p01_expediente.png"
"pruebas/capturas/04_p01_comprobante.png"

2. P02. Semana 3 pendiente

Cuenta: sup.centro
Pasos: dejar pendiente la reseña de la semana 3 y confirmar.
Datos: UPDATE entregas SET estado = 'pendiente' WHERE id = 4;
Esperado: 303 y 6 puntos.
Real: 303; 3, 0, 6.
Commit: da54eb0

SQL de comprobación:
SELECT r.estado, r.version, x.semanas_validas, x.premios, x.puntos_total
  FROM rachas r LEFT JOIN resultados x ON x.racha_id = r.id WHERE r.id = 1;

3. P03. Reseña de semana 9

Cuenta: sup.centro y op.centro
Pasos: el supervisor devuelve la solicitud; el operador intenta agregar R-L1-09 en la semana 9 mediante POST directo.
Datos: semana = 9.
Esperado: 409 y ningún cambio.
Real: 409; siguen 6 reseñas y la semana mayor es 5.
Commit: da54eb0

SQL de comprobación:
SELECT COUNT(*) AS resenas, MAX(semana) AS semana_mayor
  FROM entregas WHERE racha_id = 1;

4. P04. Dos premios

Cuenta: sup.centro
Pasos: aprobar la semana 4, añadir una aprobada en la semana 6 y confirmar.
Datos: UPDATE entregas SET estado = 'aprobada' WHERE id = 5;
       INSERT de R-L1-07 en semana 6.
Esperado: 303 y 22 puntos.
Real: 303; 6, 2, 22.
Commit: da54eb0

SQL de comprobación:
SELECT r.estado, r.version, x.semanas_validas, x.premios, x.puntos_total
  FROM rachas r LEFT JOIN resultados x ON x.racha_id = r.id WHERE r.id = 1;

5. P05. Cuenta de otra sede

Cuenta: sup.sur y aud.sur
Pasos: abrir index.php?ruta=expediente&id=1, enviar el POST de confirmación y descargar el CSV, también con sede=1.
Datos: expediente 1 de la sede Centro.
Esperado: 403 en detalle y POST; CSV de Sur sin datos de Centro.
Real: 403 y 403; 0, 0, 0 movimientos; CSV con S1 y sin L1; sede=1 devuelve 403.
Commit: da54eb0

SQL de comprobación:
"SELECT ra.sede_id, s.codigo, x.puntos_total
  FROM confirmaciones c
  JOIN rachas ra ON ra.id = c.racha_id
  JOIN socios s ON s.id = ra.socio_id
  JOIN resultados x ON x.id = c.resultado_id;"

Captura:
"pruebas/capturas/05_p05_403.png"

6. P06. Fallo después de la primera escritura

Cuenta: sup.centro
Pasos: crear el disparador de pruebas/p06_fallo.sql, confirmar, borrar el disparador y reenviar la misma petición.
Datos: el disparador falla al insertar el detalle cuando resultados ya se escribió.
Esperado: 500 sin cambios; el reintento con la misma clave funciona.
Real: 500; 0, 0, 0 y en_revision, 1; reintento 303 y 1, 1, 1.
Commit: da54eb0

SQL de comprobación:
SELECT (SELECT COUNT(*) FROM resultados WHERE racha_id = 1) AS resultados,
       (SELECT COUNT(*) FROM confirmaciones WHERE racha_id = 1) AS confirmaciones,
       (SELECT COUNT(*) FROM versiones WHERE racha_id = 1 AND accion = 'confirmada') AS historial;

7. P07. Petición repetida

Cuenta: sup.centro
Pasos: confirmar, repetir el mismo POST y luego enviarlo con otra observación.
Datos: misma clave.
Esperado: mismo comprobante; con datos cambiados devuelve 409 sin otro movimiento.
Real: 303 con el mismo comprobante; 409; 1, 1, 1.
Commit: da54eb0

SQL de comprobación:
SELECT id, clave, huella, fecha FROM confirmaciones WHERE racha_id = 1;
SELECT (SELECT COUNT(*) FROM resultados WHERE racha_id = 1) AS resultados,
       (SELECT COUNT(*) FROM confirmaciones WHERE racha_id = 1) AS confirmaciones,
       (SELECT COUNT(*) FROM versiones WHERE racha_id = 1 AND accion = 'confirmada') AS historial;

8. P08. Dos sesiones a la vez

Cuenta: sup.centro en dos sesiones y aud.centro
Pasos: abrir el formulario en dos sesiones, retener la fila con FOR UPDATE, enviar ambos POST y liberar.
Datos: versión 1, claves distintas.
Esperado: un 303 y un 409; versión 2; resumen y CSV con 13 puntos.
Real: 303, 409; confirmada, 2; 1, 1, 1; total 13 en pantalla y CSV.
Commit: da54eb0

SQL de comprobación:
SELECT r.estado, r.version, x.semanas_validas, x.premios, x.puntos_total
  FROM rachas r LEFT JOIN resultados x ON x.racha_id = r.id WHERE r.id = 1;
CALL sp_resumen_puntos(1, DATE_FORMAT(CURDATE(), '%Y-%m-01'), CURDATE());

Captura:
"pruebas/capturas/06_resumen.png"

9. E01. Solicitud propia con rol supervisor

Cuenta: op.centro con rol cambiado
Pasos: cambiar su rol a supervisor y enviar el POST de confirmación de su propio expediente.
Datos: UPDATE cuentas SET rol = 'supervisor' WHERE id = 1;
Esperado: 403; lo impide rachas.autor_id.
Real: 403; 0, 0, 0.
Commit: da54eb0

SQL de comprobación:
SELECT r.autor_id, c.rol
  FROM rachas r JOIN cuentas c ON c.id = r.autor_id
 WHERE r.id = 1;

10. E02. Devolver, corregir y reenviar

Cuenta: sup.centro y op.centro
Pasos: devolver sin motivo, devolver con motivo, corregir, reenviar, confirmar con la versión antigua y con la nueva.
Datos: aprobar la semana 4.
Esperado: 409, 303, versión 2 en revisión, 409 y versión 3 confirmada con historial.
Real: igual a lo esperado; 4 registros en el historial.
Commit: da54eb0

SQL de comprobación:
SELECT version, accion, cuenta_id, motivo, fecha
  FROM versiones WHERE racha_id = 1 ORDER BY id;

Captura:
"pruebas/capturas/07_movil_operador.png"

11. E03. POST sin token CSRF

Cuenta: sup.centro
Pasos: enviar la confirmación con el token vacío.
Datos: token = ''.
Esperado: 403.
Real: 403.
Commit: da54eb0

SQL de comprobación:
SELECT (SELECT COUNT(*) FROM resultados WHERE racha_id = 1) AS resultados,
       (SELECT COUNT(*) FROM confirmaciones WHERE racha_id = 1) AS confirmaciones,
       (SELECT COUNT(*) FROM versiones WHERE racha_id = 1 AND accion = 'confirmada') AS historial;

12. Variación individual

Dos series de cinco semanas válidas para el socio L2.

Serie A: semanas 1, 2, 3, 4, 5.
Predicción: 10 base + 5 de premio = 15.
Resultado en MySQL: 5 semanas, 1 premio, 15 puntos.

Serie B: semanas 1, 2, 4, 5, 7.
Predicción: 10 base + 0 premios = 10.
Resultado en MySQL: 5 semanas, 0 premios, 10 puntos.

Explicación:
Las dos series tienen 5 semanas válidas, por lo que suman 10 puntos base.
En la serie A, las semanas 1, 2 y 3 forman un bloque completo de tres consecutivas y suman el premio de 5. Las semanas 4 y 5 inician otra racha que no llega a tres.
En la serie B, los huecos de las semanas 3 y 6 cortan la secuencia antes de completar tres semanas seguidas, por eso no hay premio.

SQL de comprobación:
SELECT r.socio_id, x.semanas_validas, x.premios, x.puntos_total
  FROM resultados x JOIN rachas r ON r.id = x.racha_id
 WHERE r.socio_id = 2;

13. Reproducción desde el navegador para P01

1. Importar sql/02_datos.sql.
2. Entrar con sup.centro y clave club123.
3. Abrir el expediente de L1 y pulsar Confirmar.
4. Aparece el comprobante con 13 puntos.

14. Dónde se bloquea el recurso

El recurso se bloquea en RepositorioPDO::bloquear() con:
SELECT ... FOR UPDATE sobre la fila de rachas.

Ese bloqueo se ejecuta dentro de la transacción que abre ServicioRacha::operar().
Luego se bloquean la cuenta en lectura compartida y las reseñas.
La segunda conexión espera; cuando entra, ya encuentra la solicitud confirmada y responde 409.

15. Restricción MySQL contra confirmación duplicada

Además del bloqueo FOR UPDATE sobre rachas, la tabla confirmaciones tiene la restricción:
UNIQUE (racha_id), llamada uq_confirmacion_racha.

Esa restricción impide que se inserten dos confirmaciones para el mismo expediente, incluso si dos conexiones superaran las validaciones de PHP al mismo tiempo. También existe UNIQUE (clave) para impedir reutilizar una misma clave de envío.

16. Respuestas a las notas de ayuda

Sede:
Se contrasta cuenta.sede_id, obtenido de la sesión y de la base de datos, contra rachas.sede_id, que es la sede real del expediente leído en MySQL. En P05, sup.sur intenta abrir el expediente 1 de Centro y recibe 403.

Autoría:
Se contrasta cuenta.id contra rachas.autor_id. En E01, aunque el autor tenga rol de supervisor, no puede confirmar su propia solicitud porque rachas.autor_id coincide con su cuenta.

Doble confirmación:
La restricción UNIQUE (racha_id) en confirmaciones impide dos confirmaciones del mismo expediente aunque existan dos conexiones simultáneas.

17. Consulta MySQLi de solo lectura y procedimiento almacenado

Consulta MySQLi:
Se ejecutó php pruebas/consulta_mysqli.php L1.
Usa una transacción de solo lectura con MYSQLI_TRANS_START_READ_ONLY y consulta parametrizada.
Devuelve código, estado, versión, reseñas, semanas y puntos sin modificar datos.

Procedimiento almacenado:
Se comprobó con "CALL sp_resumen_puntos(1, DATE_FORMAT(CURDATE(), '%Y-%m-01'), CURDATE())"
El resumen en pantalla y el CSV usan los mismos totales.

18. uso de inteligencia Artificial

Se usó un asistente/herramienta de IA:  ChatGpt, como apoyo para diagramas y documentación.

Sugerencias:
Además de bloquear con FOR UPDATE, agregar UNIQUE (racha_id) en confirmaciones para evitar duplicados a nivel de base de datos.

Verificación:
Prueba P08 con dos peticiones simultáneas: una responde 303 y la otra 409; queda una sola confirmación y la versión pasa a 2.
