<?php

declare(strict_types=1);

namespace App;

final class ReporteCSV extends Reporte
{
    public function renderizar(array $filas): string
    {
        $archivo = fopen('php://temp', 'r+');
        $this->linea($archivo, ['codigo', 'socio', 'confirmaciones', 'semanas', 'premios', 'puntos']);

        foreach ($filas as $fila) {
            $this->linea($archivo, [
                $fila['codigo'],
                $fila['socio'],
                $fila['confirmaciones'],
                $fila['semanas'],
                $fila['premios'],
                $fila['puntos'],
            ]);
        }

        $this->linea($archivo, ['TOTAL', '', '', '', '', $this->total($filas)]);
        rewind($archivo);

        // marca utf-8 para que excel muestre bien las tildes
        return "\xEF\xBB\xBF" . stream_get_contents($archivo);
    }

    private function linea($archivo, array $celdas): void
    {
        // evita que excel ejecute un texto como formula
        $seguras = array_map(
            fn ($celda): string => preg_match('/^[=+\-@]/', (string) $celda) === 1 ? "'" . $celda : (string) $celda,
            $celdas
        );
        fputcsv($archivo, $seguras, ',', '"', '');
    }
}
