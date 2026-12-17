<?php

declare(strict_types=1);

namespace App\Domain\ValueObjects;

use App\Domain\Exceptions\InvalidAwardIntervalException;

final readonly class AwardInterval
{
    private function __construct(
        public ProducerName $producer,
        public int $interval,
        public int $previousWin,
        public int $followingWin,
    ) {}

    public static function between(ProducerWin $previous, ProducerWin $following): self
    {
        if ($previous->producer->identityKey() !== $following->producer->identityKey()) {
            throw InvalidAwardIntervalException::differentProducers($previous, $following);
        }

        if ($previous->year > $following->year) {
            throw InvalidAwardIntervalException::winsOutOfOrder($previous, $following);
        }

        return new self($previous->producer, $following->year - $previous->year, $previous->year, $following->year);
    }
}
