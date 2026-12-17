<?php

declare(strict_types=1);

namespace App\Application;

use App\Domain\AwardIntervalCalculator;
use App\Domain\AwardIntervals;

final class GetProducerAwardIntervals
{
    public function __construct(
        private readonly WinningProducerRepository $repository,
        private readonly AwardIntervalCalculator $calculator,
    ) {}

    public function execute(): AwardIntervals
    {
        return $this->calculator->calculate($this->repository->wins());
    }
}
