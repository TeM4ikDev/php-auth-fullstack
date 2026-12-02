<?php

declare(strict_types=1);

namespace App\Services\Order;

use App\Dto\Auth\ActorDto;
use App\Dto\Order\OrderFiltersDto;
use App\Dto\Order\OrderResponseDto;
use App\Dto\PaginatedResponseDto;
use App\Repositories\Interfaces\OrderRepositoryInterface;

final class ListOrdersService
{
    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly OrderAccessPolicy $policy,
    ) {}

    public function execute(ActorDto $actor, OrderFiltersDto $filters): PaginatedResponseDto
    {
        if (! $this->policy->canViewAll($actor)) {
            $filters = $filters->forUser($actor->userId);
        }

        $result = $this->orders->getList($filters);

        return new PaginatedResponseDto(
            array_map(fn (OrderResponseDto $order): OrderResponseDto => $this->policy->present($actor, $order), $result->items),
            $result->total,
        );
    }
}
