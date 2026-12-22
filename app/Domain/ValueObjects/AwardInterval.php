<?php

declare(strict_types=1);

namespace App\Domain\ValueObjects;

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
        return new self($previous->producer, $following->yearsSince($previous), $previous->year, $following->year);
    }
}
