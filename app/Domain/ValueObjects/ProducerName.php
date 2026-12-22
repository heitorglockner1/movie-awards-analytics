<?php

declare(strict_types=1);

namespace App\Domain\ValueObjects;

use App\Domain\Exceptions\InvalidProducerNameException;
use Normalizer;

final readonly class ProducerName
{
    // A chave é derivada do valor na criação, uma vez só, porque é comparada a cada vitória.
    private function __construct(
        private string $value,
        private string $identityKey,
    ) {}

    public static function fromString(string $name): self
    {
        $collapsed = preg_replace('/\s+/u', ' ', $name);

        if ($collapsed === null || trim($collapsed) === '') {
            throw InvalidProducerNameException::for($name);
        }

        // Uma única forma Unicode: "é" composto e "e" + acento são o mesmo nome.
        $composed = Normalizer::normalize(trim($collapsed), Normalizer::FORM_C);
        $value = is_string($composed) ? $composed : trim($collapsed);

        return new self($value, mb_convert_case($value, MB_CASE_FOLD, 'UTF-8'));
    }

    public function value(): string
    {
        return $this->value;
    }

    // Só para ordenar: sem os acentos, "Álvaro" fica entre os "A", e não depois de "Z".
    public function sortKey(): string
    {
        $decomposed = Normalizer::normalize($this->identityKey(), Normalizer::FORM_D);

        return (string) preg_replace('/\p{Mn}/u', '', is_string($decomposed) ? $decomposed : $this->identityKey());
    }

    public function identityKey(): string
    {
        return $this->identityKey;
    }
}
