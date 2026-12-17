<?php

declare(strict_types=1);

namespace App\Infrastructure;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $year
 * @property-read Collection<int, Producer> $producers
 */
final class Movie extends Model
{
    public $timestamps = false;

    /**
     * @return BelongsToMany<Producer, $this>
     */
    public function producers(): BelongsToMany
    {
        return $this->belongsToMany(Producer::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['year' => 'integer', 'winner' => 'boolean'];
    }
}
