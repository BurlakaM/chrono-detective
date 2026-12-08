<?php

declare(strict_types=1);

namespace App\Simulation\Domain;

/**
 * Випадковість без стану: результат залежить лише від seed і ключа.
 * Тому replay дає те саме, а втручання в долю одного персонажа
 * (гілки часу) не зсуває вибір інших.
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
