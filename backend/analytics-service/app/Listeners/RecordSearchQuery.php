<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\SearchPerformedEvent;
use App\Repositories\Interfaces\SearchQueryRepositoryInterface;

final class RecordSearchQuery
{
    public function __construct(private readonly SearchQueryRepositoryInterface $searches) {}

    public function handle(SearchPerformedEvent $event): void
    {
        $this->searches->save($event->search);
    }
}
