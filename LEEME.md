# Racha: puntos por entregas de un club de lectura

Actividad 07 / Caso 08 · Curso de Taller de Programación Web


## Requisitos necesarios

- PHP 8.1 o superior con las extensiones 
`pdo_mysql` y `mysqli` (`curl` solo para las pruebas)
- MySQL 8 o MariaDB 10.4 en adelante (sirve el de XAMPP)
- Composer 2

## Instalación:

1. Abrir una terminal dentro de la carpeta del proyecto.
2. Generar el autoload:

       "composer install"

3. Importar la base en este orden (phpMyAdmin → Importar, o por consola):

       mysql -u root -p < sql/01_esquema.sql
       mysql -u root -p < sql/02_datos.sql
       mysql -u root -p < sql/03_procedimiento.sql

   En PowerShell no funciona `<`; se sugiere usar `cmd` o phpMyAdmin.

4. Copiar `config/ejemplo.php` como `config/config.php` y poner usuario y clave de MySQL.
5. Levantar el servidor:

       php -S localhost:8000 -t public

6. Entrar a http://localhost:8000

## Cuentas de prueba (clave ` club123 `)

USUARIO               ROL          SEDE           PUEDE
op.centro / op.sur    operador     Centro / Sur   crear, corregir y enviar sus solicitudes
sup.centro / sup.sur  supervisor   Centro / Sur   confirmar o devolver solicitudes de otro autor
aud.centro / aud.sur  auditor      Centro / Sur   resumen por fechas y CSV

## Estructura

Ruta                      Contenido
public/                   index.php (entrada) y styles.css
src/Controlador.php       sesión, CSRF, rutas GET y acciones POST
src/ServicioRacha.php     permisos, estados, versiones y confirmación
src/CalculadorPuntos.php  regla de puntos
src/RepositorioPDO.php    consultas preparadas y transacción
src/Reporte*.php          una consulta, salida HTML o CSV
vistas/                   pantallas
sql/                      esquema, datos y procedimiento sp_resumen_puntos
pruebas/                  pruebas automáticas, consultas SQL, consulta MySQLi y capturas
diagramas/                casos de uso, secuencia y clases (.puml y .png)

## Regla de puntos

1. Las reseñas aprobadas se agrupan por semana: varias en la misma semana valen 2 puntos una sola vez.
2. Se recorren las semanas 1 a 8. Una semana vacía o solo con pendientes corta la racha.
3. Cada bloque de 3 semanas seguidas suma 5 y el contador vuelve a cero.

## Versiones

La solicitud nace en versión 1. Enviarla conserva el número, reenviarla después de una devolución
suma 1 y confirmarla suma 1. Cada envío, devolución y confirmación guarda una copia de las reseñas.

## Dónde se bloquea el recurso

En `RepositorioPDO::bloquear()` se ejecuta `SELECT ... FOR UPDATE` sobre la fila de `rachas`,
dentro de la transacción que abre `ServicioRacha::operar()`. Después se bloquean la cuenta
(lectura compartida) y las reseñas. La segunda conexión espera y, al entrar, ya encuentra la
solicitud confirmada: responde 409.

## Lo que evita una confirmación duplicada

`UNIQUE (racha_id)` en `confirmaciones` (`uq_confirmacion_racha`). Aunque dos conexiones pasaran
las validaciones de PHP, MySQL solo acepta una fila por expediente. `UNIQUE (clave)` impide
además reutilizar la misma clave de envío.

## Control por sede

La sesión guarda el `id` de la cuenta, y en cada petición se lee su `sede_id` y su `rol` de la base
y se comparan con `rachas.sede_id` (la sede real del expediente) y `rachas.autor_id`. Por eso una
cuenta de Sur recibe 403 al abrir una dirección de Centro, y el autor no puede confirmar lo suyo
aunque después tenga rol de supervisor.

## Pruebas

Con el servidor levantado, en otra terminal:

    php pruebas/pruebas.php http://localhost:8000

OJO las pruebas borran los datos y vuelven a cargar `sql/02_datos.sql`.

Consulta de solo lectura con MySQLi:

    php pruebas/consulta_mysqli.php L1

Para restaurar los datos a mano puedes importar de nuevo `sql/02_datos.sql`.
