<?php

declare(strict_types=1);

namespace App;

use RuntimeException;

// error con el codigo http que debe responder la pagina
final class ErrorHttp extends RuntimeException
{
    public function __construct(public readonly int $estado, string $mensaje)
    {
        parent::__construct($mensaje);
    }
}
