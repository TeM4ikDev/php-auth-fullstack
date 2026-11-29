<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\UserDto;
use App\Http\Exception\UnauthenticatedException;
use App\Http\Request;
use App\Http\Response;
use App\Http\ResponseFactory;
use App\Request\AdminUpdateUserRequest;
use App\Request\ListUsersRequest;
use App\Request\SetUserBannedRequest;
use App\Request\SetUserRoleRequest;
use App\Request\UserIdRequest;
use App\Resource\UserResource;
use App\Service\UserManagementService;

final class AdminUserController
{
    public function __construct(
        private readonly UserManagementService $users,
        private readonly ResponseFactory $response,
    ) {
    }

    public function index(Request $request): Response
    {
        $dto = ListUsersRequest::fromRequest($request);
        $list = $this->users->list($dto->page, $dto->perPage, $dto->search);

        return $this->response->ok(UserResource::collection($list));
    }

    public function show(Request $request): Response
    {
        $id = UserIdRequest::fromRequest($request)->id;

        return $this->response->ok(UserResource::fromDto($this->users->find($id)));
    }

    public function update(Request $request): Response
    {
        $updated = $this->users->update(
            $this->currentUser($request),
            UserIdRequest::fromRequest($request)->id,
            AdminUpdateUserRequest::fromArray($request->json())->toDto(),
        );

        return $this->response->ok(UserResource::fromDto($updated));
    }

    public function ban(Request $request): Response
    {
        $dto = SetUserBannedRequest::fromArray($request->json());

        $updated = $this->users->setBanned($this->currentUser($request), UserIdRequest::fromRequest($request)->id, $dto->banned);

        return $this->response->ok(UserResource::fromDto($updated));
    }

    public function setRole(Request $request): Response
    {
        $dto = SetUserRoleRequest::fromArray($request->json());

        $updated = $this->users->setRole($this->currentUser($request), UserIdRequest::fromRequest($request)->id, $dto->role);

        return $this->response->ok(UserResource::fromDto($updated));
    }

    private function currentUser(Request $request): UserDto
    {
        $user = $request->attribute('user');

        if (!$user instanceof UserDto) {
            throw new UnauthenticatedException();
        }

        return $user;
    }
}
