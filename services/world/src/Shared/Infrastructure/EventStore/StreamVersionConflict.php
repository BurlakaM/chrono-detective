<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\EventStore;

final class StreamVersionConflict extends \RuntimeException
{
    public static function onStream(string $streamId, \Throwable $previous): self
    {
        return new self(\sprintf('Stream "%s" already has newer events.', $streamId), previous: $previous);
    }
}
