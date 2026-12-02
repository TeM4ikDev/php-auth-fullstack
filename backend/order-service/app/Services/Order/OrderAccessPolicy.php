<?php

declare(strict_types=1);

namespace App\Services\Order;

use App\Dto\Auth\ActorDto;
use App\Dto\Order\OrderResponseDto;
use App\Enums\UserRole;
use App\Exceptions\OrderActionForbiddenException;
use App\Exceptions\OrderNotFoundException;

final class OrderAccessPolicy
{
    public function assertCanCreate(ActorDto $actor): void
    {
        if ($actor->role !== UserRole::Customer) {
            throw new OrderActionForbiddenException;
        }
    }

    public function canViewAll(ActorDto $actor): bool
    {
        return $actor->role === UserRole::Admin || $actor->role === UserRole::Analyst;
    }

    public function assertCanView(ActorDto $actor, OrderResponseDto $order): void
    {
        if ($order->userId !== $actor->userId && ! $this->canViewAll($actor)) {
            throw new OrderNotFoundException;
        }
    }

    public function assertCanCancel(ActorDto $actor, OrderResponseDto $order): void
    {
        $this->assertCanView($actor, $order);

        if ($order->userId !== $actor->userId && $actor->role !== UserRole::Admin) {
            throw new OrderActionForbiddenException;
        }
    }

    public function assertCanChangeStatus(ActorDto $actor): void
    {
        if ($actor->role !== UserRole::Admin) {
            throw new OrderActionForbiddenException;
        }
    }

    public function present(ActorDto $actor, OrderResponseDto $order): OrderResponseDto
    {
        return $order->userId === $actor->userId ? $order : $order->withoutClientSecret();
    }
}
