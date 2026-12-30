<?php

declare(strict_types=1);

namespace App;

interface Repositorio
{
    public function transaccion(callable $operacion): mixed;

    public function buscar(int $id): ?array;

    public function bloquear(int $id): ?array;

    public function cuenta(int $id, bool $bloquear = false): ?array;

    public function entregas(int $rachaId, bool $bloquear = false): array;

    public function buscarClave(string $clave): ?array;

    public function guardar(array $resultado): void;

    public function crearRacha(int $socioId, int $sedeId, int $autorId): int;

    public function socioSinRacha(int $socioId, int $sedeId): bool;

    public function agregarEntrega(int $rachaId, string $codigo, int $semana, string $estado): void;

    public function actualizarEntrega(int $rachaId, int $entregaId, int $semana, string $estado): void;

    public function quitarEntrega(int $rachaId, int $entregaId): void;

    public function cambiarEstado(int $rachaId, Estado $estado, int $version, ?string $motivo): void;

    public function registrarVersion(array $version): void;
}
