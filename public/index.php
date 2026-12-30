<?php

declare(strict_types=1);

use App\Controlador;
use App\Database;
use App\ErrorHttp;
use App\RepositorioPDO;
use App\ServicioRacha;

$raiz = dirname(__DIR__);
require $raiz . '/vendor/autoload.php';

date_default_timezone_set('America/Lima');

// cookie de sesion protegida
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);

$controlador = null;

try {
    $config = require $raiz . '/config/config.php';
    $repositorio = new RepositorioPDO(Database::conectar($config));
    $controlador = new Controlador($repositorio, new ServicioRacha($repositorio));

    // get lee, post modifica
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $accion = $_POST['accion'] ?? '';
        $controlador->escribir(is_string($accion) ? $accion : '');
    } else {
        $ruta = $_GET['ruta'] ?? 'inicio';
        $controlador->leer(is_string($ruta) ? $ruta : '');
    }
} catch (ErrorHttp $error) {
    http_response_code($error->estado);
    $controlador->vista('error', ['codigo' => $error->estado, 'mensaje' => $error->getMessage()]);
} catch (Throwable $error) {
    // el detalle queda en el log, no se muestra al usuario
    error_log((string) $error);
    http_response_code(500);
    echo '<!doctype html><meta charset="utf-8"><h1>Error 500</h1><p>No se guardó ningún cambio. Inténtalo otra vez.</p>';
}
