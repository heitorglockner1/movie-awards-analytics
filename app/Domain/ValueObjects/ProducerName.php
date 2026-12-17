<?php

declare(strict_types=1);

namespace App\Domain\ValueObjects;

use App\Domain\Exceptions\InvalidProducerNameException;
use Normalizer;

final readonly class ProducerName
{
    private function __construct(private string $value) {}

    public static function fromString(string $name): self
    {
        $collapsed = preg_replace('/\s+/u', ' ', $name);

        if ($collapsed === null || trim($collapsed) === '') {
            throw InvalidProducerNameException::for($name);
        }

        // Uma única forma Unicode: "é" composto e "e" + acento são o mesmo nome.
        $composed = Normalizer::normalize(trim($collapsed), Normalizer::FORM_C);

        return new self(is_string($composed) ? $composed : trim($collapsed));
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
        return mb_convert_case($this->value, MB_CASE_FOLD, 'UTF-8');
    }
}
