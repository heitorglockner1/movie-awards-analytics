<?php

declare(strict_types=1);

namespace App\Domain\ValueObjects;

final readonly class ProducerWin
{
    private function __construct(
        public ProducerName $producer,
        public int $year,
    ) {}

    public static function of(ProducerName $producer, int $year): self
    {
        return new self($producer, $year);
    }
}
