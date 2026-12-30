<?php

declare(strict_types=1);

namespace App;

final class ServicioRacha
{
    public function __construct(private Repositorio $repositorio)
    {
    }

    // permisos: rol, sede y autor
    public function validarAlcance(array $cuenta, array $racha, string $accion): void
    {
        $rol = Rol::from($cuenta['rol']);
        $mismaSede = (int) $cuenta['sede_id'] === (int) $racha['sede_id'];
        $esAutor = (int) $cuenta['id'] === (int) $racha['autor_id'];

        $permitido = $mismaSede && match ($accion) {
            'ver' => $rol === Rol::Operador || $rol === Rol::Supervisor,
            'preparar' => $rol === Rol::Operador && $esAutor,
            'revisar' => $rol === Rol::Supervisor && !$esAutor,
            default => false,
        };

        if (!$permitido) {
            throw new ErrorHttp(403, 'Tu cuenta no tiene permiso sobre este expediente.');
        }
    }

    public function ver(array $cuenta, int $id): array
    {
        $racha = $this->repositorio->buscar($id) ?? throw new ErrorHttp(404, 'El expediente no existe.');
        $this->validarAlcance($cuenta, $racha, 'ver');

        return $racha;
    }

    // huella de las reseñas que el usuario tiene en pantalla
    public function firmaDatos(array $entregas): string
    {
        $lineas = array_map(
            fn (array $e): string => $e['id'] . ':' . $e['codigo'] . ':' . $e['semana'] . ':' . $e['estado'],
            $entregas
        );

        return hash('sha256', implode('|', $lineas));
    }

    public function resolverRama(array $entregas): array
    {
        return CalculadorPuntos::calcular($entregas);
    }

    public function crear(array $cuenta, int $socioId): int
    {
        if (Rol::from($cuenta['rol']) !== Rol::Operador) {
            throw new ErrorHttp(403, 'Solo el operador prepara solicitudes.');
        }

        return $this->repositorio->transaccion(function () use ($cuenta, $socioId): int {
            if (!$this->repositorio->socioSinRacha($socioId, (int) $cuenta['sede_id'])) {
                throw new ErrorHttp(409, 'El socio no está disponible para una nueva campaña.');
            }

            return $this->repositorio->crearRacha($socioId, (int) $cuenta['sede_id'], (int) $cuenta['id']);
        });
    }

    public function agregar(array $cuenta, int $id, int $version, string $codigo, int $semana, string $estado): void
    {
        $this->operar($cuenta, $id, 'preparar', function (array $racha) use ($version, $codigo, $semana, $estado): void {
            $this->exigirEditable($racha, $version);
            $this->validarEntrega($semana, $estado);

            if (preg_match('/^[A-Z0-9-]{3,20}$/', $codigo) !== 1) {
                throw new ErrorHttp(409, 'El código usa de 3 a 20 letras, números o guiones.');
            }

            $this->repositorio->agregarEntrega((int) $racha['id'], $codigo, $semana, $estado);
        });
    }

    public function actualizar(array $cuenta, int $id, int $version, int $entregaId, int $semana, string $estado): void
    {
        $this->operar($cuenta, $id, 'preparar', function (array $racha) use ($version, $entregaId, $semana, $estado): void {
            $this->exigirEditable($racha, $version);
            $this->validarEntrega($semana, $estado);
            $this->repositorio->actualizarEntrega((int) $racha['id'], $entregaId, $semana, $estado);
        });
    }

    public function quitar(array $cuenta, int $id, int $version, int $entregaId): void
    {
        $this->operar($cuenta, $id, 'preparar', function (array $racha) use ($version, $entregaId): void {
            $this->exigirEditable($racha, $version);
            $this->repositorio->quitarEntrega((int) $racha['id'], $entregaId);
        });
    }

    public function enviar(array $cuenta, int $id, int $version): void
    {
        $this->operar($cuenta, $id, 'preparar', function (array $racha) use ($cuenta, $version): void {
            $this->exigirEditable($racha, $version);
            $entregas = $this->repositorio->entregas((int) $racha['id'], true);
            $this->resolverRama($entregas);

            // tras una devolucion el reenvio es una version nueva
            $nueva = Estado::from($racha['estado']) === Estado::Devuelta ? $version + 1 : $version;

            $this->repositorio->cambiarEstado((int) $racha['id'], Estado::EnRevision, $nueva, null);
            $this->anotar($racha, $nueva, 'enviada', $cuenta, null, $entregas);
        });
    }

    public function devolver(array $cuenta, int $id, int $version, string $motivo): void
    {
        $motivo = trim($motivo);
        if (preg_match('/^.{1,255}$/su', $motivo) !== 1) {
            throw new ErrorHttp(409, 'Escribe un motivo de hasta 255 caracteres.');
        }

        $this->operar($cuenta, $id, 'revisar', function (array $racha) use ($cuenta, $version, $motivo): void {
            $this->exigirEnRevision($racha, $version);
            $entregas = $this->repositorio->entregas((int) $racha['id'], true);

            $this->repositorio->cambiarEstado((int) $racha['id'], Estado::Devuelta, $version, $motivo);
            $this->anotar($racha, $version, 'devuelta', $cuenta, $motivo, $entregas);
        });
    }

    public function confirmar(
        array $cuenta,
        int $id,
        int $version,
        string $clave,
        string $datos,
        string $observacion
    ): void {
        if (preg_match('/^[a-f0-9]{32}$/', $clave) !== 1) {
            throw new ErrorHttp(409, 'La clave de envío no es válida.');
        }

        $observacion = trim($observacion);
        if (preg_match('/^.{0,255}$/su', $observacion) !== 1) {
            throw new ErrorHttp(409, 'La observación admite hasta 255 caracteres.');
        }

        // mismo contenido del envio, misma huella
        $huella = hash('sha256', json_encode([$id, $version, $datos, $observacion]));

        $this->operar($cuenta, $id, 'revisar', function (array $racha) use ($cuenta, $version, $clave, $datos, $observacion, $huella): void {
            // primero la clave: un reenvio identico no vuelve a guardar
            $previa = $this->repositorio->buscarClave($clave);
            if ($previa !== null) {
                $identica = (int) $previa['cuenta_id'] === (int) $cuenta['id']
                    && (int) $previa['racha_id'] === (int) $racha['id']
                    && hash_equals($previa['huella'], $huella);

                if (!$identica) {
                    throw new ErrorHttp(409, 'La clave ya se usó con otro contenido.');
                }

                return;
            }

            $this->exigirEnRevision($racha, $version);

            $entregas = $this->repositorio->entregas((int) $racha['id'], true);
            if (!hash_equals($this->firmaDatos($entregas), $datos)) {
                throw new ErrorHttp(409, 'Las reseñas cambiaron. Vuelve a revisar el expediente.');
            }

            $resultado = $this->resolverRama($entregas) + [
                'racha_id' => (int) $racha['id'],
                'cuenta_id' => (int) $cuenta['id'],
                'clave' => $clave,
                'huella' => $huella,
            ];

            $this->repositorio->guardar($resultado);
            $this->repositorio->cambiarEstado((int) $racha['id'], Estado::Confirmada, $version + 1, null);
            $this->anotar($racha, $version + 1, 'confirmada', $cuenta, $observacion ?: null, $entregas);
        });
    }

    // valida antes, abre la transaccion, bloquea y vuelve a validar
    private function operar(array $cuenta, int $id, string $accion, callable $operacion): void
    {
        $actual = $this->repositorio->buscar($id) ?? throw new ErrorHttp(404, 'El expediente no existe.');
        $this->validarAlcance($cuenta, $actual, $accion);

        $this->repositorio->transaccion(function () use ($cuenta, $id, $accion, $operacion): void {
            $racha = $this->repositorio->bloquear($id) ?? throw new ErrorHttp(404, 'El expediente no existe.');
            $vigente = $this->repositorio->cuenta((int) $cuenta['id'], true)
                ?? throw new ErrorHttp(403, 'La cuenta ya no existe.');
            $this->validarAlcance($vigente, $racha, $accion);
            $operacion($racha);
        });
    }

    private function exigirEditable(array $racha, int $version): void
    {
        if (!Estado::from($racha['estado'])->editable() || (int) $racha['version'] !== $version) {
            throw new ErrorHttp(409, 'El expediente cambió de estado o versión.');
        }
    }

    private function exigirEnRevision(array $racha, int $version): void
    {
        if (Estado::from($racha['estado']) !== Estado::EnRevision || (int) $racha['version'] !== $version) {
            throw new ErrorHttp(409, 'El expediente ya no está en revisión con esa versión.');
        }
    }

    private function validarEntrega(int $semana, string $estado): void
    {
        if ($semana < 1 || $semana > CalculadorPuntos::SEMANAS) {
            throw new ErrorHttp(409, 'La semana debe estar entre 1 y 8.');
        }
        if (!in_array($estado, ['aprobada', 'pendiente'], true)) {
            throw new ErrorHttp(409, 'Estado de reseña no válido.');
        }
    }

    // historial con cuenta, fecha y copia del detalle
    private function anotar(array $racha, int $version, string $accion, array $cuenta, ?string $motivo, array $entregas): void
    {
        $copia = array_map(
            fn (array $e): array => ['codigo' => $e['codigo'], 'semana' => (int) $e['semana'], 'estado' => $e['estado']],
            $entregas
        );

        $this->repositorio->registrarVersion([
            'racha_id' => (int) $racha['id'],
            'version' => $version,
            'accion' => $accion,
            'cuenta_id' => (int) $cuenta['id'],
            'motivo' => $motivo,
            'contenido' => json_encode(['socio' => $racha['codigo'], 'entregas' => $copia]),
        ]);
    }
}
