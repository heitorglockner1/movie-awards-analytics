<?php

declare(strict_types=1);

namespace App\Data;

use App\Domain\ValueObjects\ProducerName;
use Normalizer;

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

    /**
     * Ano e título: dois registros com a mesma chave descrevem o mesmo filme.
     */
    public function filmKey(): string
    {
        return serialize([$this->year, $this->comparable($this->title)]);
    }

    public function isEquivalentTo(self $other): bool
    {
        return $this->filmKey() === $other->filmKey()
            && $this->comparable($this->studios) === $this->comparable($other->studios)
            && $this->producerKeys() === $other->producerKeys()
            && $this->winner === $other->winner;
    }

    /**
     * @return list<string>
     */
    private function producerKeys(): array
    {
        $keys = array_map(fn (ProducerName $producer): string => $producer->identityKey(), $this->producers);
        sort($keys, SORT_STRING);

        return $keys;
    }

    private function comparable(string $text): string
    {
        $collapsed = (string) preg_replace('/\s+/u', ' ', $text);

        $composed = Normalizer::normalize($collapsed, Normalizer::FORM_C);

        return mb_convert_case(is_string($composed) ? $composed : $collapsed, MB_CASE_FOLD, 'UTF-8');
    }
}
