<?php

declare(strict_types=1);

namespace App\Investigation\Ui\Http;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\HandledStamp;

/** Shared by the investigation actions: the buses and the response built from a query result. */
abstract readonly class InvestigationController
{
    protected const array ID = ['caseId' => '[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}'];

    protected const array BRANCH = ['branchId' => '[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}'];

    public function __construct(
        #[Autowire(service: 'command.bus')]
        protected MessageBusInterface $commandBus,
        #[Autowire(service: 'query.bus')]
        private MessageBusInterface $queryBus,
    ) {
    }

    protected function answer(object $query, int $status = Response::HTTP_OK): JsonResponse
    {
        return new JsonResponse(
            $this->queryBus->dispatch($query)->last(HandledStamp::class)?->getResult(),
            $status,
        );
    }
}
