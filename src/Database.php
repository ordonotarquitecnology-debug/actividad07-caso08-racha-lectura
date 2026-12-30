<?php

declare(strict_types=1);

namespace App;

use PDO;

final class Database
{
    public static function conectar(array $config): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['host'],
            $config['puerto'],
            $config['base'],
            $config['charset']
        );

        // errores como excepciones y preparadas reales
        $pdo = new PDO($dsn, $config['usuario'], $config['clave'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        // misma hora en php y mysql para filtrar bien por fechas
        $pdo->exec("SET time_zone = '-05:00'");

        return $pdo;
    }
}
