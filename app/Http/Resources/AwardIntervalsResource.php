<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\AwardIntervalsResult;
use App\Domain\ValueObjects\AwardInterval;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class AwardIntervalsResource extends JsonResource
{
    /** @var string|null */
    public static $wrap = null;

    public function __construct(private readonly AwardIntervalsResult $intervals)
    {
        parent::__construct($intervals);
    }

    /**
     * @return array{min: list<array<string, int|string>>, max: list<array<string, int|string>>}
     */
    public function toArray(Request $request): array
    {
        return [
            'min' => array_map($this->entry(...), $this->intervals->min),
            'max' => array_map($this->entry(...), $this->intervals->max),
        ];
    }

    /**
     * @return array{producer: string, interval: int, previousWin: int, followingWin: int}
     */
    private function entry(AwardInterval $interval): array
    {
        return [
            'producer' => $interval->producer->value(),
            'interval' => $interval->interval,
            'previousWin' => $interval->previousWin,
            'followingWin' => $interval->followingWin,
        ];
    }
}
