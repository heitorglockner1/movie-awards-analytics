<?php

declare(strict_types=1);

namespace App\Domain\ValueObjects;

use App\Domain\Exceptions\InvalidAwardIntervalException;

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

    // Único lugar da fórmula do intervalo; as invariantes valem para todo par, vire ele um AwardInterval ou não.
    public function yearsSince(self $previous): int
    {
        if ($previous->producer->identityKey() !== $this->producer->identityKey()) {
            throw InvalidAwardIntervalException::differentProducers($previous, $this);
        }

        if ($previous->year > $this->year) {
            throw InvalidAwardIntervalException::winsOutOfOrder($previous, $this);
        }

        return $this->year - $previous->year;
    }
}
