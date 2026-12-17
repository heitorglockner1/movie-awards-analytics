<?php

declare(strict_types=1);

namespace App\Domain\ValueObjects;

use App\Domain\Exceptions\InvalidProducerNameException;

final readonly class ProducerName
{
    private function __construct(private string $value) {}

    public static function fromString(string $name): self
    {
        $collapsed = preg_replace('/\s+/u', ' ', $name);

        if ($collapsed === null || trim($collapsed) === '') {
            throw InvalidProducerNameException::for($name);
        }

        return new self(trim($collapsed));
    }

    public function value(): string
    {
        return $this->value;
    }

    public function identityKey(): string
    {
        return mb_convert_case($this->value, MB_CASE_FOLD, 'UTF-8');
    }
}
