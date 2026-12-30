<?php

declare(strict_types=1);

// consulta de solo lectura con mysqli
// uso: php pruebas/consulta_mysqli.php L1
$config = require dirname(__DIR__) . '/config/config.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conexion = new mysqli($config['host'], $config['usuario'], $config['clave'], $config['base'], $config['puerto']);
$conexion->set_charset($config['charset']);

// la transaccion no permite modificar nada
$conexion->begin_transaction(MYSQLI_TRANS_START_READ_ONLY);

$codigo = $argv[1] ?? 'L1';
$sentencia = $conexion->prepare(
    'SELECT s.codigo, r.estado, r.version,
            COUNT(e.id) AS resenas,
            COUNT(DISTINCT CASE WHEN e.estado = "aprobada" THEN e.semana END) AS semanas,
            x.puntos_total
       FROM socios s
       JOIN rachas r ON r.socio_id = s.id
       LEFT JOIN entregas e ON e.racha_id = r.id
       LEFT JOIN resultados x ON x.racha_id = r.id
      WHERE s.codigo = ?
      GROUP BY s.codigo, r.estado, r.version, x.puntos_total'
);
$sentencia->bind_param('s', $codigo);
$sentencia->execute();

$fila = $sentencia->get_result()->fetch_assoc();
$conexion->commit();

if ($fila === null) {
    echo "Sin expediente para {$codigo}" . PHP_EOL;
    exit(1);
}

foreach ($fila as $campo => $valor) {
    echo str_pad($campo, 14) . ($valor ?? '-') . PHP_EOL;
}
