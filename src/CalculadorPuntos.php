<?php

declare(strict_types=1);

namespace App;

final class CalculadorPuntos
{
    public const SEMANAS = 8;
    private const PUNTOS_SEMANA = 2;
    private const PREMIO = 5;
    private const BLOQUE = 3;

    public static function calcular(array $entregas): array
    {
        if ($entregas === []) {
            throw new ErrorHttp(409, 'Se necesita al menos una reseña.');
        }

        // agrupar por semana: dos reseñas en la misma semana cuentan una vez
        $porSemana = [];
        $detalle = [];
        foreach ($entregas as $indice => $entrega) {
            $semana = (int) $entrega['semana'];
            if ($semana < 1 || $semana > self::SEMANAS) {
                throw new ErrorHttp(409, 'La semana debe estar entre 1 y ' . self::SEMANAS . '.');
            }
            $detalle[$indice] = $entrega + ['puntos' => 0];
            if ($entrega['estado'] === 'aprobada') {
                $porSemana[$semana] ??= $indice;
            }
        }

        $seguidas = 0;
        $premios = 0;

        // recorrer las ocho semanas, las vacias cortan la racha
        for ($semana = 1; $semana <= self::SEMANAS; $semana++) {
            if (!isset($porSemana[$semana])) {
                $seguidas = 0;
                continue;
            }

            $indice = $porSemana[$semana];
            $detalle[$indice]['puntos'] += self::PUNTOS_SEMANA;
            $seguidas++;

            // bloque completo: suma premio y empieza de nuevo
            if ($seguidas === self::BLOQUE) {
                $detalle[$indice]['puntos'] += self::PREMIO;
                $premios++;
                $seguidas = 0;
            }
        }

        $base = count($porSemana) * self::PUNTOS_SEMANA;
        $extra = $premios * self::PREMIO;

        return [
            'rama' => $premios > 0 ? 'con_premio' : 'sin_premio',
            'semanas_validas' => count($porSemana),
            'premios' => $premios,
            'puntos_base' => $base,
            'puntos_premio' => $extra,
            'puntos_total' => $base + $extra,
            'detalle' => array_values($detalle),
        ];
    }
}
