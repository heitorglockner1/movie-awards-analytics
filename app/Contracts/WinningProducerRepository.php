<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Domain\ValueObjects\ProducerWin;

interface WinningProducerRepository
{
    /**
     * Uma entrada por vitória de cada produtor, sem garantia de ordem.
     *
     * @return list<ProducerWin>
     */
    public function wins(): array;
}
