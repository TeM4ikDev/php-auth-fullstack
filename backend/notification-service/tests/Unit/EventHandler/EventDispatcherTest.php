<?php

declare(strict_types=1);

namespace Tests\Unit\EventHandler;

use App\Config\RetryConfig;
use App\Dto\EventPayloadDto;
use App\Dto\IncomingEventDto;
use App\Dto\RetryMessageDto;
use App\EventHandler\EventDispatcher;
use App\EventHandler\EventHandlerInterface;
use App\EventHandler\UserRegisteredHandler;
use App\Messaging\RetryPublisherInterface;
use App\Service\EventFailureService;
use App\Service\NotificationProcessorInterface;
use App\Service\RetryPolicy;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class EventDispatcherTest extends TestCase
{
    #[Test]
    public function a_failing_handler_schedules_a_retry_that_keeps_the_event_id(): void
    {
        $publisher = $this->createMock(RetryPublisherInterface::class);
        $publisher->expects(self::once())
            ->method('scheduleRetry')
            ->with(self::callback(static fn (RetryMessageDto $m): bool => $m->eventId === 'e-1' && $m->failedAttempt === 1));
        $publisher->expects(self::never())->method('sendToDlq');

        $this->dispatcher($this->failingHandler(), $publisher)->dispatch($this->event(1));
    }

    #[Test]
    public function exhausted_attempts_go_to_the_dlq(): void
    {
        $publisher = $this->createMock(RetryPublisherInterface::class);
        $publisher->expects(self::once())->method('sendToDlq');
        $publisher->expects(self::never())->method('scheduleRetry');

        $this->dispatcher($this->failingHandler(), $publisher)->dispatch($this->event(4));
    }

    #[Test]
    public function a_payload_without_a_recipient_goes_straight_to_the_dlq(): void
    {
        $publisher = $this->createMock(RetryPublisherInterface::class);
        $publisher->expects(self::once())->method('sendToDlq');
        $publisher->expects(self::never())->method('scheduleRetry');
        $handler = new UserRegisteredHandler($this->createStub(NotificationProcessorInterface::class));

        $this->dispatcher($handler, $publisher)->dispatch($this->event(1));
    }

    #[Test]
    public function an_unknown_type_is_ignored(): void
    {
        $publisher = $this->createMock(RetryPublisherInterface::class);
        $publisher->expects(self::never())->method('scheduleRetry');
        $publisher->expects(self::never())->method('sendToDlq');

        $this->dispatcher($this->failingHandler(), $publisher)->dispatch(new IncomingEventDto('other', new EventPayloadDto([])));
    }

    private function failingHandler(): EventHandlerInterface
    {
        $handler = $this->createStub(EventHandlerInterface::class);
        $handler->method('handle')->willThrowException(new RuntimeException('storage down'));

        return $handler;
    }

    private function dispatcher(EventHandlerInterface $handler, RetryPublisherInterface $publisher): EventDispatcher
    {
        $policy = new RetryPolicy(new RetryConfig(3, [5_000, 25_000, 125_000]));

        return new EventDispatcher(['user.registered' => $handler], new EventFailureService($policy, $publisher));
    }

    private function event(int $attempt): IncomingEventDto
    {
        return new IncomingEventDto('user.registered', new EventPayloadDto([]), $attempt, eventId: 'e-1');
    }
}
