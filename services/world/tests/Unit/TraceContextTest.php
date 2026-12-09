<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Shared\Infrastructure\Tracing\TraceContext;
use PHPUnit\Framework\TestCase;

final class TraceContextTest extends TestCase
{
    private const string ID = '4bf92f3577b34da6a3ce929d0e0e4736';

    public function test_continues_a_valid_traceparent(): void
    {
        $trace = new TraceContext();

        $trace->beginFromHeader('00-'.self::ID.'-00f067aa0ba902b7-01');

        self::assertSame(self::ID, $trace->traceId());
    }

    public function test_starts_a_new_trace_for_a_missing_or_broken_header(): void
    {
        foreach ([null, '', 'garbage', '00-'.str_repeat('0', 32).'-00f067aa0ba902b7-01', '00-ABC-00f067aa0ba902b7-01'] as $header) {
            $trace = new TraceContext();
            $trace->beginFromHeader($header);

            self::assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $trace->traceId());
            self::assertNotSame(str_repeat('0', 32), $trace->traceId());
        }
    }

    public function test_outgoing_header_keeps_the_trace_and_changes_the_span(): void
    {
        $trace = new TraceContext();
        $trace->join(self::ID);

        $first = $trace->traceparent();
        $second = $trace->traceparent();

        self::assertMatchesRegularExpression('/^00-'.self::ID.'-[0-9a-f]{16}-01$/', $first);
        self::assertNotSame($first, $second);
    }

    public function test_restore_brings_back_the_previous_trace(): void
    {
        $trace = new TraceContext();
        $trace->join(self::ID);
        $previous = $trace->current();

        $trace->join(null);
        self::assertNotSame(self::ID, $trace->current());
        $trace->restore($previous);

        self::assertSame(self::ID, $trace->current());
    }
}
