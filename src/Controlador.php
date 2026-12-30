<?php

declare(strict_types=1);

namespace App;

final class Controlador
{
    public function __construct(
        private RepositorioPDO $repositorio,
        private ServicioRacha $servicio
    ) {
    }

    // peticiones get: solo lectura
    public function leer(string $ruta): void
    {
        if ($ruta === 'login') {
            $this->vista('login');

            return;
        }

        $cuenta = $this->cuentaActual();

        match ($ruta) {
            'inicio' => $this->inicio($cuenta),
            'expediente' => $this->expediente($cuenta),
            'resultado' => $this->verResultado($cuenta),
            'resumen' => $this->resumen($cuenta),
            'csv' => $this->csv($cuenta),
            default => throw new ErrorHttp(404, 'La página no existe.'),
        };
    }

    // peticiones post: modifican y redirigen
    public function escribir(string $accion): void
    {
        $this->validarToken();

        if ($accion === 'ingresar') {
            $this->ingresar();
        }

        $cuenta = $this->cuentaActual();
        $id = $this->entero('id');
        $version = $this->entero('version');

        switch ($accion) {
            case 'salir':
                $_SESSION = [];
                session_destroy();
                $this->redirigir(['ruta' => 'login']);
                // no continua

            case 'crear':
                $id = $this->servicio->crear($cuenta, $this->entero('socio_id'));
                $this->volver($id, 'Solicitud creada.');

            case 'agregar':
                $codigo = strtoupper(trim($this->texto('codigo')));
                $this->servicio->agregar($cuenta, $id, $version, $codigo, $this->entero('semana'), $this->texto('estado'));
                $this->volver($id, 'Reseña agregada.');

            case 'actualizar':
                $this->servicio->actualizar($cuenta, $id, $version, $this->entero('entrega_id'), $this->entero('semana'), $this->texto('estado'));
                $this->volver($id, 'Reseña actualizada.');

            case 'quitar':
                $this->servicio->quitar($cuenta, $id, $version, $this->entero('entrega_id'));
                $this->volver($id, 'Reseña quitada.');

            case 'enviar':
                $this->enviar($cuenta, $id, $version);

            case 'devolver':
                $this->servicio->devolver($cuenta, $id, $version, $this->texto('motivo'));
                $this->volver($id, 'Solicitud devuelta al autor.');

            case 'confirmar':
                $this->confirmar($cuenta, $id, $version);

            default:
                throw new ErrorHttp(404, 'La acción no existe.');
        }
    }

    private function enviar(array $cuenta, int $id, int $version): never
    {
        $this->servicio->enviar($cuenta, $id, $version);
        $this->volver($id, 'Solicitud enviada a revisión.');
    }

    private function confirmar(array $cuenta, int $id, int $version): never
    {
        $this->servicio->confirmar(
            $cuenta,
            $id,
            $version,
            $this->texto('clave'),
            $this->texto('datos'),
            $this->texto('observacion')
        );
        $this->redirigir(['ruta' => 'resultado', 'id' => $id]);
    }

    private function ingresar(): never
    {
        $cuenta = $this->repositorio->cuentaPorUsuario(trim($this->texto('usuario')));

        if ($cuenta === null || !password_verify($this->texto('clave'), $cuenta['clave_hash'])) {
            $_SESSION['aviso'] = ['error', 'Usuario o clave incorrectos.'];
            $this->redirigir(['ruta' => 'login']);
        }

        // nueva sesion al entrar; solo se guarda el id de la cuenta
        session_regenerate_id(true);
        $_SESSION['cuenta_id'] = (int) $cuenta['id'];
        unset($_SESSION['token']);
        $this->redirigir(['ruta' => 'inicio']);
    }

    // rol y sede se releen de la base en cada peticion
    private function cuentaActual(): array
    {
        $cuenta = isset($_SESSION['cuenta_id']) ? $this->repositorio->cuenta($_SESSION['cuenta_id']) : null;

        if ($cuenta === null) {
            $this->redirigir(['ruta' => 'login']);
        }

        return $cuenta;
    }

    private function inicio(array $cuenta): void
    {
        $rol = Rol::from($cuenta['rol']);
        if ($rol === Rol::Auditor) {
            $this->redirigir(['ruta' => 'resumen']);
        }

        $sede = (int) $cuenta['sede_id'];
        $this->vista('listado', [
            'cuenta' => $cuenta,
            'rachas' => $this->repositorio->listar($sede),
            'socios' => $rol === Rol::Operador ? $this->repositorio->sociosLibres($sede) : [],
        ]);
    }

    private function expediente(array $cuenta): void
    {
        $racha = $this->servicio->ver($cuenta, $this->entero('id'));
        $entregas = $this->repositorio->entregas((int) $racha['id']);
        $estado = Estado::from($racha['estado']);
        $rol = Rol::from($cuenta['rol']);
        $esAutor = (int) $cuenta['id'] === (int) $racha['autor_id'];

        $this->vista('expediente', [
            'cuenta' => $cuenta,
            'racha' => $racha,
            'estado' => $estado,
            'entregas' => $entregas,
            'historial' => $this->repositorio->historial((int) $racha['id']),
            'puedeEditar' => $rol === Rol::Operador && $esAutor && $estado->editable(),
            'puedeRevisar' => $rol === Rol::Supervisor && !$esAutor && $estado === Estado::EnRevision,
            'datos' => $this->servicio->firmaDatos($entregas),
            'clave' => bin2hex(random_bytes(16)),
        ]);
    }

    private function verResultado(array $cuenta): void
    {
        $racha = $this->servicio->ver($cuenta, $this->entero('id'));
        $comprobante = $this->repositorio->comprobante((int) $racha['id'])
            ?? throw new ErrorHttp(404, 'El expediente aún no tiene resultado.');

        $this->vista('resultado', ['cuenta' => $cuenta, 'racha' => $racha, 'comprobante' => $comprobante]);
    }

    private function resumen(array $cuenta): void
    {
        [$sede, $desde, $hasta] = $this->filtros($cuenta);
        $reporte = new ReporteHTML($this->repositorio);

        $this->vista('resumen', [
            'cuenta' => $cuenta,
            'desde' => $desde,
            'hasta' => $hasta,
            'tabla' => $reporte->renderizar($reporte->filtrar($sede, $desde, $hasta)),
        ]);
    }

    private function csv(array $cuenta): void
    {
        [$sede, $desde, $hasta] = $this->filtros($cuenta);
        $reporte = new ReporteCSV($this->repositorio);
        $contenido = $reporte->renderizar($reporte->filtrar($sede, $desde, $hasta));

        header('Content-Type: text/csv; charset=utf-8');
        header("Content-Disposition: attachment; filename=\"puntos_{$desde}_{$hasta}.csv\"");
        echo $contenido;
    }

    // solo auditoria y solo su propia sede
    private function filtros(array $cuenta): array
    {
        if (Rol::from($cuenta['rol']) !== Rol::Auditor) {
            throw new ErrorHttp(403, 'El resumen es solo para Auditoría.');
        }

        $sede = (int) $cuenta['sede_id'];
        if (isset($_GET['sede']) && $this->entero('sede') !== $sede) {
            throw new ErrorHttp(403, 'No puedes consultar otra sede.');
        }

        $desde = $this->texto('desde') ?: date('Y-m-01');
        $hasta = $this->texto('hasta') ?: date('Y-m-d');

        foreach ([$desde, $hasta] as $fecha) {
            $valida = \DateTime::createFromFormat('Y-m-d', $fecha);
            if ($valida === false || $valida->format('Y-m-d') !== $fecha) {
                throw new ErrorHttp(409, 'Fecha no válida.');
            }
        }

        if ($desde > $hasta) {
            throw new ErrorHttp(409, 'La fecha inicial supera a la final.');
        }

        return [$sede, $desde, $hasta];
    }

    private function validarToken(): void
    {
        if (!hash_equals($_SESSION['token'] ?? '', $this->texto('token')) || empty($_SESSION['token'])) {
            throw new ErrorHttp(403, 'El formulario venció. Recarga la página.');
        }
    }

    private function texto(string $campo): string
    {
        $valor = $_POST[$campo] ?? $_GET[$campo] ?? '';

        return is_string($valor) ? $valor : '';
    }

    private function entero(string $campo): int
    {
        return (int) filter_var($this->texto($campo), FILTER_VALIDATE_INT);
    }

    private function volver(int $id, string $mensaje): never
    {
        $_SESSION['aviso'] = ['ok', $mensaje];
        $this->redirigir(['ruta' => 'expediente', 'id' => $id]);
    }

    // post / redirect / get
    private function redirigir(array $destino): never
    {
        header('Location: index.php?' . http_build_query($destino), true, 303);
        exit;
    }

    public function vista(string $nombre, array $variables = []): void
    {
        $_SESSION['token'] ??= bin2hex(random_bytes(32));
        $token = $_SESSION['token'];
        $aviso = $_SESSION['aviso'] ?? null;
        unset($_SESSION['aviso']);

        $e = fn ($valor): string => htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
        extract($variables);

        require dirname(__DIR__) . '/vistas/cabecera.php';
        require dirname(__DIR__) . "/vistas/{$nombre}.php";
        require dirname(__DIR__) . '/vistas/pie.php';
    }
}
