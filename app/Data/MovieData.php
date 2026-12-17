<?php

declare(strict_types=1);

namespace App\Data;

use App\Domain\ValueObjects\ProducerName;

final readonly class MovieData
{
    /**
     * @param  list<ProducerName>  $producers
     */
    public function __construct(
        public int $year,
        public string $title,
        public string $studios,
        public array $producers,
        public bool $winner,
    ) {}
}
