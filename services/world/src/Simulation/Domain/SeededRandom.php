<?php

declare(strict_types=1);

namespace App\Simulation\Domain;

/**
 * Stateless randomness: the result depends only on the seed and the key.
 * So replay gives the same outcome, and meddling with one character's fate
 * (time branches) does not shift anyone else's choices.
 */
final readonly class SeededRandom
{
    public function __construct(private int $seed)
    {
    }

    /**
     * @template T
     *
     * @param non-empty-list<T> $options
     *
     * @return T
     */
    public function pick(string $key, array $options): mixed
    {
        $number = (int) hexdec(substr(hash('sha256', $this->seed.'|'.$key), 0, 12));

        return $options[$number % \count($options)];
    }
}
