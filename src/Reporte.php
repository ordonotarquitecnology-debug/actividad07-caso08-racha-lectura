<?php

declare(strict_types=1);

namespace App;

abstract class Reporte
{
    public function __construct(protected RepositorioPDO $repositorio)
    {
    }

    // una sola consulta para pantalla y csv, asi los totales coinciden
    public function filtrar(int $sedeId, string $desde, string $hasta): array
    {
        return $this->repositorio->resumen($sedeId, $desde, $hasta);
    }

    abstract public function renderizar(array $filas): string;

    protected function total(array $filas): int
    {
        return (int) array_sum(array_column($filas, 'puntos'));
    }
}
