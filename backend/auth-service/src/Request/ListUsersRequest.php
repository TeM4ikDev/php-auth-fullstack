<?php

declare(strict_types=1);

namespace App\Request;

use App\Http\Request;

final class ListUsersRequest
{
    private const DEFAULT_PER_PAGE = 20;

    private const MAX_PER_PAGE = 100;

    private function __construct(
        public readonly int $page,
        public readonly int $perPage,
        public readonly ?string $search,
    ) {
    }

    public static function fromRequest(Request $request): self
    {
        $page = max(1, (int) ($request->query('page') ?? 1));
        $perPage = (int) ($request->query('perPage') ?? self::DEFAULT_PER_PAGE);
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));

        return new self($page, $perPage, $request->query('search'));
    }
}
