<?php

declare(strict_types=1);

namespace App\Domain;

use InvalidArgumentException;

final class InvalidProducerName extends InvalidArgumentException
{
    public static function for(string $name): self
    {
        return new self("nome de produtor vazio ou fora de UTF-8: '{$name}'");
    }
}
