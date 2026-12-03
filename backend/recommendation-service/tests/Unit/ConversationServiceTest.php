<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Dto\Chat\ChatLimitsDto;
use App\Dto\Conversation\ConversationResponseDto;
use App\Exceptions\ConversationNotFoundException;
use App\Repositories\Interfaces\CatalogRepositoryInterface;
use App\Repositories\Interfaces\ConversationRepositoryInterface;
use App\Services\Conversation\ConversationService;
use DateTimeImmutable;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ConversationServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    #[Test]
    #[DataProvider('unavailableConversations')]
    public function a_foreign_idle_or_expired_conversation_is_not_shown(int $ownerId, string $lastActivity, string $expires): void
    {
        $repository = Mockery::mock(ConversationRepositoryInterface::class)->shouldIgnoreMissing();
        $repository->shouldReceive('findById')->andReturn(new ConversationResponseDto(
            'id',
            $ownerId,
            1,
            new DateTimeImmutable($lastActivity),
            new DateTimeImmutable($expires),
        ));
        $service = new ConversationService($repository, Mockery::mock(CatalogRepositoryInterface::class), new ChatLimitsDto(8, 30, 24, 12, 0.8));

        $this->expectException(ConversationNotFoundException::class);

        $service->history(7, 'id');
    }

    public static function unavailableConversations(): array
    {
        return [
            'of another user' => [8, '-1 minute', '+1 hour'],
            'idle for too long' => [7, '-31 minutes', '+1 hour'],
            'older than a day' => [7, '-1 minute', '-1 second'],
        ];
    }
}
