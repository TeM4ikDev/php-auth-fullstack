<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Service\DeleteAttribute;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class DeleteAttributeController
{
    public function __construct(private readonly DeleteAttribute $deleteAttribute)
    {
    }

    public function __invoke(Request $request, int $id): JsonResponse
    {
        $this->deleteAttribute->handle((int) $request->attributes->get('storeId'), $id);

        return response()->json(null, 204);
    }
}
