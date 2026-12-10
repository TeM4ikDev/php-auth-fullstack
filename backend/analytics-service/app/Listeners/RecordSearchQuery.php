<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Dto\Ingest\SearchQueryDto;
use App\Events\SearchPerformedEvent;
use App\Repositories\Interfaces\SearchQueryRepositoryInterface;
use DateTimeImmutable;

final class RecordSearchQuery
{
    public function __construct(private readonly SearchQueryRepositoryInterface $searches) {}

    public function handle(SearchPerformedEvent $event): void
    {
        $this->searches->save(new SearchQueryDto(
            $event->eventId,
            $event->query,
            $event->storeId,
            $event->filtered,
            $event->results,
            new DateTimeImmutable($event->occurredAt),
        ));
    }
}
