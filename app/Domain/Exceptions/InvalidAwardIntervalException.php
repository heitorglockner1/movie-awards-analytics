<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

use App\Domain\ValueObjects\ProducerWin;
use InvalidArgumentException;

final class InvalidAwardIntervalException extends InvalidArgumentException
{
    public static function differentProducers(ProducerWin $previous, ProducerWin $following): self
    {
        return new self("vitórias de produtores diferentes: '{$previous->producer->value()}' e '{$following->producer->value()}'");
    }

    public static function winsOutOfOrder(ProducerWin $previous, ProducerWin $following): self
    {
        return new self("vitórias fora de ordem: {$previous->year} depois de {$following->year}");
    }
}
