<?php

declare(strict_types=1);

namespace App;

enum Rol: string
{
    case Operador = 'operador';
    case Supervisor = 'supervisor';
    case Auditor = 'auditor';
}
