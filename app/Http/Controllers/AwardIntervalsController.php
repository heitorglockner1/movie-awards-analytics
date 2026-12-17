<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\GetProducerAwardIntervalsAction;
use App\Http\Resources\AwardIntervalsResource;

final class AwardIntervalsController
{
    public function __invoke(GetProducerAwardIntervalsAction $getAwardIntervals): AwardIntervalsResource
    {
        return new AwardIntervalsResource($getAwardIntervals->execute());
    }
}
