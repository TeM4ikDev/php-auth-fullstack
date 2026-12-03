<?php

declare(strict_types=1);

use App\Config\AppConfig;
use App\Config\Config;
use App\Config\JwtConfig;
use App\Config\MailConfig;
use App\Config\MongoConfig;
use App\Config\MongoConfigFactory;
use App\Config\RabbitMqConfig;
use App\Config\RedisConfig;
use App\Config\RedisConfigFactory;
use App\Config\RetryConfig;
use App\Container\Container;
use App\EventHandler\EventDispatcher;
use App\EventHandler\OrderCancelledHandler;
use App\EventHandler\OrderCompletedHandler;
use App\EventHandler\OrderConfirmedHandler;
use App\EventHandler\OrderPaidHandler;
use App\EventHandler\OrderPaymentFailedHandler;
use App\EventHandler\OrderRefundedHandler;
use App\EventHandler\OrderShippedHandler;
use App\EventHandler\UserRegisteredHandler;
use App\Http\ResponseFactory;
use App\Mail\PhpMailerFactory;
use App\Messaging\AmqpRetryPublisher;
use App\Messaging\RetryPublisherInterface;
use App\Redis\RedisConnectionFactory;
use App\Repository\MongoNotificationRepository;
use App\Repository\MongoProcessedEventRepository;
use App\Repository\NotificationRepositoryInterface;
use App\Repository\ProcessedEventRepositoryInterface;
use App\Repository\RedisTokenBlacklistRepository;
use App\Repository\TokenBlacklistRepositoryInterface;
use App\Service\EventFailureService;
use App\Service\JwtService;
use App\Service\MailerInterface;
use App\Service\NotificationProcessor;
use App\Service\NotificationProcessorInterface;
use App\Service\NotificationSenderInterface;
use App\Service\NotificationService;
use App\Service\PhpMailerService;
use PHPMailer\PHPMailer\PHPMailer;
use Predis\Client;

return static function (Container $container): void {
    $container->singleton(Config::class, static fn (): Config => new Config());

    $container->singleton(
        AppConfig::class,
        static fn (Container $c): AppConfig => AppConfig::fromConfig($c->get(Config::class)),
    );

    $container->singleton(
        JwtConfig::class,
        static fn (Container $c): JwtConfig => JwtConfig::fromConfig($c->get(Config::class)),
    );

    $container->singleton(JwtService::class, static fn (Container $c): JwtService => new JwtService($c->get(JwtConfig::class)));

    $container->singleton(
        MongoConfig::class,
        static fn (Container $c): MongoConfig => $c->get(MongoConfigFactory::class)->create(),
    );

    $container->singleton(
        MailConfig::class,
        static fn (Container $c): MailConfig => MailConfig::fromConfig($c->get(Config::class)),
    );

    $container->singleton(
        RabbitMqConfig::class,
        static fn (Container $c): RabbitMqConfig => RabbitMqConfig::fromConfig($c->get(Config::class)),
    );

    $container->singleton(
        RetryConfig::class,
        static fn (Container $c): RetryConfig => RetryConfig::fromConfig($c->get(Config::class)),
    );

    $container->singleton(
        NotificationRepositoryInterface::class,
        static fn (Container $c): NotificationRepositoryInterface => new MongoNotificationRepository($c->get(MongoConfig::class)),
    );

    $container->singleton(
        ProcessedEventRepositoryInterface::class,
        static fn (Container $c): ProcessedEventRepositoryInterface => new MongoProcessedEventRepository($c->get(MongoConfig::class)),
    );

    $container->singleton(PHPMailer::class, static fn (Container $c): PHPMailer => $c->get(PhpMailerFactory::class)->create());

    $container->singleton(
        MailerInterface::class,
        static fn (Container $c): MailerInterface => new PhpMailerService($c->get(PHPMailer::class)),
    );

    $container->singleton(
        NotificationSenderInterface::class,
        static fn (Container $c): NotificationSenderInterface => new NotificationService($c->get(MailerInterface::class)),
    );

    $container->singleton(
        RetryPublisherInterface::class,
        static fn (Container $c): RetryPublisherInterface => $c->get(AmqpRetryPublisher::class),
    );

    $container->singleton(
        NotificationProcessorInterface::class,
        static fn (Container $c): NotificationProcessorInterface => $c->get(NotificationProcessor::class),
    );

    $container->singleton(
        RedisConfig::class,
        static fn (Container $c): RedisConfig => $c->get(RedisConfigFactory::class)->create(),
    );

    $container->singleton(Client::class, static fn (Container $c): Client => $c->get(RedisConnectionFactory::class)->create());

    $container->singleton(
        TokenBlacklistRepositoryInterface::class,
        static fn (Container $c): TokenBlacklistRepositoryInterface => new RedisTokenBlacklistRepository($c->get(Client::class)),
    );

    $container->singleton(ResponseFactory::class, static fn (): ResponseFactory => new ResponseFactory());

    $container->singleton(
        EventDispatcher::class,
        static fn (Container $c): EventDispatcher => new EventDispatcher(
            [
                'user.registered' => $c->get(UserRegisteredHandler::class),
                'order.paid' => $c->get(OrderPaidHandler::class),
                'order.confirmed' => $c->get(OrderConfirmedHandler::class),
                'order.cancelled' => $c->get(OrderCancelledHandler::class),
                'order.shipped' => $c->get(OrderShippedHandler::class),
                'order.completed' => $c->get(OrderCompletedHandler::class),
                'order.payment_failed' => $c->get(OrderPaymentFailedHandler::class),
                'order.refunded' => $c->get(OrderRefundedHandler::class),
            ],
            $c->get(EventFailureService::class),
        ),
    );
};
