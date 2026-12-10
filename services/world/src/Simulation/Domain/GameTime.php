<?php

declare(strict_types=1);

namespace App\Simulation\Domain;

/** Game time as minutes after midnight. The domain never reads the real clock. */
final readonly class GameTime
{
    private function __construct(public int $minutes)
    {
    }

    public static function fromString(string $time): self
    {
        if (preg_match('/^(?:([01]\d|2[0-3]):[0-5]\d|24:00)$/', $time) !== 1) {
            throw new \InvalidArgumentException(\sprintf('"%s" is not a valid game time.', $time));
        }

        [$hours, $minutes] = explode(':', $time);

        return new self((int) $hours * 60 + (int) $minutes);
    }

    public static function fromMinutes(int $minutes): self
    {
        return new self($minutes);
    }

    public function plus(int $minutes): self
    {
        return new self($this->minutes + $minutes);
    }

    public function equals(self $other): bool
    {
        return $this->minutes === $other->minutes;
    }

    public function isBefore(self $other): bool
    {
        return $this->minutes < $other->minutes;
    }

    public function toString(): string
    {
        return \sprintf('%02d:%02d', intdiv($this->minutes, 60), $this->minutes % 60);
    }
}
