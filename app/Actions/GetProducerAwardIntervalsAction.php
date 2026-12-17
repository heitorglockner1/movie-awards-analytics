<?php

declare(strict_types=1);

namespace App\Actions;

use App\Contracts\WinningProducerRepository;
use App\Domain\AwardIntervalCalculator;
use App\Domain\AwardIntervalsResult;

final class GetProducerAwardIntervalsAction
{
    public function __construct(
        private readonly WinningProducerRepository $repository,
        private readonly AwardIntervalCalculator $calculator,
    ) {}

    public function execute(): AwardIntervalsResult
    {
        return $this->calculator->calculate($this->repository->wins());
    }
}
