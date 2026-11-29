<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Config\MailConfig;
use App\Config\MongoConfig;
use App\Config\RetryConfig;
use App\Dto\EventPayloadDto;
use App\Dto\IncomingEventDto;
use App\EventHandler\UserRegisteredHandler;
use App\Mail\PhpMailerFactory;
use App\Messaging\RetryPublisherInterface;
use App\Repository\MongoNotificationRepository;
use App\Repository\MongoProcessedEventRepository;
use App\Service\NotificationProcessor;
use App\Service\NotificationService;
use App\Service\PhpMailerService;
use App\Service\RetryPolicy;
use MongoDB\Client as MongoClient;
use PHPUnit\Framework\Attributes\Test;

final class IdempotencyTest extends IntegrationTestCase
{
    private MongoNotificationRepository $notifications;

    private MongoProcessedEventRepository $processedEvents;

    private UserRegisteredHandler $handler;

    private string $recipient;

    protected function setUp(): void
    {
        parent::setUp();

        [$mongoHost, $mongoPort] = self::parseHostPort(self::mongoUri(), 27017);
        self::skipUnlessReachable($mongoHost, $mongoPort, 'MongoDB');
        self::skipUnlessReachable(self::mailhogHost(), self::mailhogSmtpPort(), 'Mailhog SMTP');

        $mongoConfig = new MongoConfig(self::mongoUri(), self::mongoDatabase());
        $this->notifications = new MongoNotificationRepository($mongoConfig);
        $this->processedEvents = new MongoProcessedEventRepository($mongoConfig);

        $mailConfig = new MailConfig(
            self::mailhogHost(),
            self::mailhogSmtpPort(),
            'no-reply@notification-service.test',
            'Notification Service Test',
        );
        $mailer = new PhpMailerService((new PhpMailerFactory($mailConfig))->create());

        $processor = new NotificationProcessor(
            $this->notifications,
            new NotificationService($mailer),
            new RetryPolicy(new RetryConfig(3, [5_000, 25_000, 125_000])),
            $this->createStub(RetryPublisherInterface::class),
            $this->processedEvents,
        );

        $this->handler = new UserRegisteredHandler($processor);
        $this->recipient = sprintf('idempotency-%s@example.com', bin2hex(random_bytes(4)));
    }

    protected function tearDown(): void
    {
        $client = new MongoClient(self::mongoUri());
        $client->selectCollection(self::mongoDatabase(), 'notifications')->deleteMany(['recipient' => $this->recipient]);
        $client->selectCollection(self::mongoDatabase(), 'processed_events')->deleteMany([]);

        parent::tearDown();
    }

    #[Test]
    public function redelivering_the_same_event_id_sends_exactly_one_email_and_creates_one_document(): void
    {
        $eventId = bin2hex(random_bytes(16));
        $payload = ['id' => 999, 'name' => 'Idempotency', 'email' => $this->recipient];

        $this->handler->handle(new IncomingEventDto('user.registered', new EventPayloadDto($payload), eventId: $eventId));

        $this->handler->handle(new IncomingEventDto('user.registered', new EventPayloadDto($payload), eventId: $eventId));

        self::assertSame(1, $this->notifications->countAll(['recipient' => $this->recipient]));
        self::assertSame(1, $this->countMailhogMessages($this->recipient));
    }

    private function countMailhogMessages(string $recipient): int
    {
        $response = @file_get_contents(self::mailhogUrl() . '/api/v2/messages?limit=50');

        if ($response === false) {
            self::fail('Could not reach the Mailhog HTTP API.');
        }

        $data = json_decode($response, true);
        $count = 0;

        foreach ($data['items'] ?? [] as $item) {
            $to = $item['Content']['Headers']['To'][0] ?? '';

            if (str_contains($to, $recipient)) {
                $count++;
            }
        }

        return $count;
    }
}
