<?php

declare(strict_types=1);

namespace App\Simulation\Domain;

final readonly class CaseId
{
    private function __construct(private string $value)
    {
    }

    public static function fromString(string $value): self
    {
        if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $value) !== 1) {
            throw new \InvalidArgumentException(\sprintf('"%s" is not a valid case id.', $value));
        }

        return new self($value);
    }

    public function toString(): string
    {
        return $this->value;
    }
}
