<?php

declare(strict_types=1);

namespace App;

enum Estado: string
{
    case Borrador = 'borrador';
    case EnRevision = 'en_revision';
    case Devuelta = 'devuelta';
    case Confirmada = 'confirmada';

    // solo en estos estados el autor puede corregir
    public function editable(): bool
    {
        return $this === self::Borrador || $this === self::Devuelta;
    }

    public function etiqueta(): string
    {
        return match ($this) {
            self::Borrador => 'Borrador',
            self::EnRevision => 'En revisión',
            self::Devuelta => 'Devuelta',
            self::Confirmada => 'Confirmada',
        };
    }
}
