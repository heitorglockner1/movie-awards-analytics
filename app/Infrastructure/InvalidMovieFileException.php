<?php

declare(strict_types=1);

namespace App\Infrastructure;

use RuntimeException;

final class InvalidMovieFileException extends RuntimeException
{
    public static function unreadable(string $path): self
    {
        return new self("arquivo CSV inexistente ou sem permissão de leitura: {$path}");
    }

    public static function atLine(int $line, string $reason): self
    {
        return new self("linha {$line}: {$reason}");
    }
}
