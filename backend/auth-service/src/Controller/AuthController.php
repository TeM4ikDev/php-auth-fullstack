<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\TokenPayloadDto;
use App\Dto\UserDto;
use App\Http\Request;
use App\Http\Response;
use App\Http\ResponseFactory;
use App\Request\LoginRequest;
use App\Request\LogoutRequest;
use App\Request\RefreshTokenRequest;
use App\Request\RegisterRequest;
use App\Request\VerifyEmailRequest;
use App\Resource\AuthResource;
use App\Resource\UserResource;
use App\Service\AuthService;
use RuntimeException;

final class AuthController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly ResponseFactory $response,
    ) {
    }

    public function register(Request $request): Response
    {
        $dto = RegisterRequest::fromArray($request->json())->toDto();
        $user = $this->auth->register($dto);

        return $this->response->created(UserResource::fromDto($user));
    }

    public function verifyEmail(Request $request): Response
    {
        $dto = VerifyEmailRequest::fromArray($request->json());
        $user = $this->auth->verifyEmail($dto->token);

        return $this->response->ok(UserResource::fromDto($user));
    }

    public function login(Request $request): Response
    {
        $dto = LoginRequest::fromArray($request->json())->toDto();
        $result = $this->auth->login($dto);

        return $this->response->ok(AuthResource::fromDto($result));
    }

    public function refresh(Request $request): Response
    {
        $dto = RefreshTokenRequest::fromArray($request->json());
        $result = $this->auth->refresh($dto->refreshToken);

        return $this->response->ok(AuthResource::fromDto($result));
    }

    public function logout(Request $request): Response
    {
        $dto = LogoutRequest::fromArray($request->json());

        $this->auth->logout($this->tokenPayload($request), $dto->refreshToken);

        return $this->response->noContent();
    }

    public function me(Request $request): Response
    {
        $user = $request->attribute('user');

        if (!$user instanceof UserDto) {
            throw new RuntimeException('Route is missing AuthMiddleware.');
        }

        return $this->response->ok(UserResource::fromDto($user));
    }

    private function tokenPayload(Request $request): TokenPayloadDto
    {
        $payload = $request->attribute('tokenPayload');

        if (!$payload instanceof TokenPayloadDto) {
            throw new RuntimeException('Route is missing AuthMiddleware.');
        }

        return $payload;
    }
}
