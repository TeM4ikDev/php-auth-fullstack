<?php

declare(strict_types=1);

namespace App\Events;

use App\Dto\Ingest\SearchQueryDto;

final readonly class SearchPerformedEvent
{
    public function __construct(public SearchQueryDto $search) {}
}
