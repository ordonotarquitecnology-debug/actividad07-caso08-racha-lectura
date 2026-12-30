<?php

declare(strict_types=1);

namespace App;

use PDO;
use PDOException;
use PDOStatement;
use Throwable;

final class RepositorioPDO implements Repositorio
{
    public function __construct(private PDO $conexion)
    {
    }

    // todo o nada: si algo falla se revierte
    public function transaccion(callable $operacion): mixed
    {
        $this->conexion->beginTransaction();

        try {
            $respuesta = $operacion();
            $this->conexion->commit();

            return $respuesta;
        } catch (Throwable $error) {
            $this->conexion->rollBack();

            // una restriccion unica que salta se informa como conflicto
            if ($error instanceof PDOException && ($error->errorInfo[1] ?? 0) === 1062) {
                throw new ErrorHttp(409, 'El dato ya fue registrado por otra operación.');
            }

            throw $error;
        }
    }

    private function consulta(string $sql, array $parametros = []): PDOStatement
    {
        $sentencia = $this->conexion->prepare($sql);
        $sentencia->execute($parametros);

        return $sentencia;
    }

    private function fila(string $sql, array $parametros): ?array
    {
        return $this->consulta($sql, $parametros)->fetch() ?: null;
    }

    // datos de la cuenta, siempre leidos de la base
    public function cuentaPorUsuario(string $usuario): ?array
    {
        return $this->fila('SELECT * FROM cuentas WHERE usuario = ?', [$usuario]);
    }

    public function cuenta(int $id, bool $bloquear = false): ?array
    {
        $sql = 'SELECT c.*, s.nombre AS sede FROM cuentas c JOIN sedes s ON s.id = c.sede_id WHERE c.id = ?';

        return $this->fila($sql . ($bloquear ? ' LOCK IN SHARE MODE' : ''), [$id]);
    }

    // el listado sale filtrado por la sede de la cuenta
    public function listar(int $sedeId): array
    {
        return $this->consulta(
            'SELECT r.id, r.estado, r.version, s.codigo, s.nombre AS socio, c.nombre AS autor
               FROM rachas r
               JOIN socios s ON s.id = r.socio_id
               JOIN cuentas c ON c.id = r.autor_id
              WHERE r.sede_id = ?
              ORDER BY r.id',
            [$sedeId]
        )->fetchAll();
    }

    public function sociosLibres(int $sedeId): array
    {
        return $this->consulta(
            'SELECT s.id, s.codigo, s.nombre FROM socios s
              WHERE s.sede_id = ? AND NOT EXISTS (SELECT 1 FROM rachas r WHERE r.socio_id = s.id)
              ORDER BY s.codigo',
            [$sedeId]
        )->fetchAll();
    }

    public function socioSinRacha(int $socioId, int $sedeId): bool
    {
        // bloquea al socio para que no se abran dos campañas a la vez
        $socio = $this->fila('SELECT id FROM socios WHERE id = ? AND sede_id = ? FOR UPDATE', [$socioId, $sedeId]);

        return $socio !== null && $this->fila('SELECT id FROM rachas WHERE socio_id = ?', [$socioId]) === null;
    }

    public function crearRacha(int $socioId, int $sedeId, int $autorId): int
    {
        $this->consulta('INSERT INTO rachas (socio_id, sede_id, autor_id) VALUES (?, ?, ?)', [$socioId, $sedeId, $autorId]);

        return (int) $this->conexion->lastInsertId();
    }

    public function buscar(int $id): ?array
    {
        return $this->fila(
            'SELECT r.*, s.codigo, s.nombre AS socio, c.nombre AS autor, se.nombre AS sede
               FROM rachas r
               JOIN socios s ON s.id = r.socio_id
               JOIN cuentas c ON c.id = r.autor_id
               JOIN sedes se ON se.id = r.sede_id
              WHERE r.id = ?',
            [$id]
        );
    }

    // aqui se bloquea el expediente hasta el commit o rollback
    public function bloquear(int $id): ?array
    {
        return $this->fila(
            'SELECT r.*, s.codigo FROM rachas r JOIN socios s ON s.id = r.socio_id WHERE r.id = ? FOR UPDATE',
            [$id]
        );
    }

    public function entregas(int $rachaId, bool $bloquear = false): array
    {
        $sql = 'SELECT id, codigo, semana, estado FROM entregas WHERE racha_id = ? ORDER BY semana, id';

        return $this->consulta($sql . ($bloquear ? ' FOR UPDATE' : ''), [$rachaId])->fetchAll();
    }

    public function agregarEntrega(int $rachaId, string $codigo, int $semana, string $estado): void
    {
        $this->consulta(
            'INSERT INTO entregas (racha_id, codigo, semana, estado) VALUES (?, ?, ?, ?)',
            [$rachaId, $codigo, $semana, $estado]
        );
    }

    public function actualizarEntrega(int $rachaId, int $entregaId, int $semana, string $estado): void
    {
        $this->consulta(
            'UPDATE entregas SET semana = ?, estado = ? WHERE id = ? AND racha_id = ?',
            [$semana, $estado, $entregaId, $rachaId]
        );
    }

    public function quitarEntrega(int $rachaId, int $entregaId): void
    {
        $this->consulta('DELETE FROM entregas WHERE id = ? AND racha_id = ?', [$entregaId, $rachaId]);
    }

    public function cambiarEstado(int $rachaId, Estado $estado, int $version, ?string $motivo): void
    {
        $this->consulta(
            'UPDATE rachas SET estado = ?, version = ?, motivo = ? WHERE id = ?',
            [$estado->value, $version, $motivo, $rachaId]
        );
    }

    public function registrarVersion(array $version): void
    {
        $this->consulta(
            'INSERT INTO versiones (racha_id, version, accion, cuenta_id, motivo, contenido) VALUES (?, ?, ?, ?, ?, ?)',
            [
                $version['racha_id'],
                $version['version'],
                $version['accion'],
                $version['cuenta_id'],
                $version['motivo'],
                $version['contenido'],
            ]
        );
    }

    public function historial(int $rachaId): array
    {
        return $this->consulta(
            'SELECT v.version, v.accion, v.motivo, v.contenido, v.fecha, c.nombre AS cuenta
               FROM versiones v JOIN cuentas c ON c.id = v.cuenta_id
              WHERE v.racha_id = ? ORDER BY v.id',
            [$rachaId]
        )->fetchAll();
    }

    public function buscarClave(string $clave): ?array
    {
        return $this->fila('SELECT * FROM confirmaciones WHERE clave = ?', [$clave]);
    }

    // resultado, detalle y clave de envio
    public function guardar(array $resultado): void
    {
        $this->consulta(
            'INSERT INTO resultados (racha_id, rama, semanas_validas, premios, puntos_base, puntos_premio, puntos_total)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                $resultado['racha_id'],
                $resultado['rama'],
                $resultado['semanas_validas'],
                $resultado['premios'],
                $resultado['puntos_base'],
                $resultado['puntos_premio'],
                $resultado['puntos_total'],
            ]
        );
        $resultadoId = (int) $this->conexion->lastInsertId();

        foreach ($resultado['detalle'] as $linea) {
            $this->consulta(
                'INSERT INTO detalle_racha (resultado_id, origen_id, codigo, semana, estado, puntos) VALUES (?, ?, ?, ?, ?, ?)',
                [$resultadoId, $linea['id'], $linea['codigo'], $linea['semana'], $linea['estado'], $linea['puntos']]
            );
        }

        $this->consulta(
            'INSERT INTO confirmaciones (clave, huella, cuenta_id, racha_id, resultado_id) VALUES (?, ?, ?, ?, ?)',
            [$resultado['clave'], $resultado['huella'], $resultado['cuenta_id'], $resultado['racha_id'], $resultadoId]
        );
    }

    public function comprobante(int $rachaId): ?array
    {
        $comprobante = $this->fila(
            'SELECT c.id AS numero, c.fecha, c.clave, cu.nombre AS cuenta, r.*
               FROM confirmaciones c
               JOIN resultados r ON r.id = c.resultado_id
               JOIN cuentas cu ON cu.id = c.cuenta_id
              WHERE c.racha_id = ?',
            [$rachaId]
        );

        if ($comprobante !== null) {
            $comprobante['detalle'] = $this->consulta(
                'SELECT codigo, semana, estado, puntos FROM detalle_racha WHERE resultado_id = ? ORDER BY semana, id',
                [$comprobante['id']]
            )->fetchAll();
        }

        return $comprobante;
    }

    public function resumen(int $sedeId, string $desde, string $hasta): array
    {
        $sentencia = $this->consulta('CALL sp_resumen_puntos(?, ?, ?)', [$sedeId, $desde, $hasta]);
        $filas = $sentencia->fetchAll();
        $sentencia->closeCursor();

        return $filas;
    }
}
