<?php

declare(strict_types=1);

namespace App;

final class ReporteHTML extends Reporte
{
    public function renderizar(array $filas): string
    {
        $total = $this->total($filas);
        ob_start();
        require dirname(__DIR__) . '/vistas/tabla_resumen.php';

        return (string) ob_get_clean();
    }
}
