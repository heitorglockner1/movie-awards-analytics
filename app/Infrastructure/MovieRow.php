<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Domain\ProducerName;

final readonly class MovieRow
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
