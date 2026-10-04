<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\Request;
use App\Http\Response;
use App\Http\ResponseFactory;
use App\Request\ListNotificationsRequest;
use App\Request\NotificationIdRequest;
use App\Resource\NotificationResource;
use App\Service\NotificationQueryService;
use App\Service\NotificationReplayService;

final class NotificationController
{
    public function __construct(
        private readonly NotificationQueryService $notifications,
        private readonly NotificationReplayService $replay,
        private readonly ResponseFactory $response,
    ) {
    }

    public function index(Request $request): Response
    {
        $dto = ListNotificationsRequest::fromRequest($request);
        $list = $this->notifications->list($dto->page, $dto->perPage, $dto->filters);

        return $this->response->ok(NotificationResource::collection($list));
    }

    public function show(Request $request): Response
    {
        $id = NotificationIdRequest::fromRequest($request)->id;
        $notification = $this->notifications->find($id);

        return $this->response->ok(NotificationResource::fromDto($notification));
    }

    public function replay(Request $request): Response
    {
        $id = NotificationIdRequest::fromRequest($request)->id;
        $notification = $this->replay->replay($id);

        return $this->response->ok(NotificationResource::fromDto($notification));
    }
}
