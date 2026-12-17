<?php

declare(strict_types=1);

namespace App\Http;

use App\Application\GetProducerAwardIntervals;

final class AwardIntervalsController
{
    public function __invoke(GetProducerAwardIntervals $useCase): AwardIntervalsResource
    {
        return new AwardIntervalsResource($useCase->execute());
    }
}
