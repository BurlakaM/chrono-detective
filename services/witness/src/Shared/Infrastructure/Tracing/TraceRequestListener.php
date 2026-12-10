<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Tracing;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/** Every response returns X-Trace-Id, which finds the whole path of the request in the logs. */
final readonly class TraceRequestListener
{
    public const string HEADER = 'X-Trace-Id';

    public function __construct(private TraceContext $trace)
    {
    }

    #[AsEventListener(event: KernelEvents::REQUEST, priority: 256)]
    public function onRequest(RequestEvent $event): void
    {
        if ($event->isMainRequest()) {
            $this->trace->beginFromHeader($event->getRequest()->headers->get('traceparent'));
        }
    }

    #[AsEventListener(event: KernelEvents::RESPONSE)]
    public function onResponse(ResponseEvent $event): void
    {
        if ($event->isMainRequest()) {
            $event->getResponse()->headers->set(self::HEADER, $this->trace->traceId());
        }
    }

    #[AsEventListener(event: KernelEvents::TERMINATE)]
    public function onTerminate(TerminateEvent $event): void
    {
        $this->trace->restore(null);
    }
}
