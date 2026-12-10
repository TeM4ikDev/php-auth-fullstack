<?php

declare(strict_types=1);

namespace App\Repositories\ClickHouse;

use App\Dto\Ingest\UserRegistrationDto;
use App\Dto\Report\PeriodCountDto;
use App\Dto\Report\ReportPeriodDto;
use App\Infrastructure\ClickHouse\ClickHouseClient;
use App\Repositories\Interfaces\RegistrationRepositoryInterface;
use DateTimeImmutable;

final class RegistrationRepository implements RegistrationRepositoryInterface
{
    private const TABLE = 'user_registrations';

    public function __construct(private readonly ClickHouseClient $client) {}

    public function save(UserRegistrationDto $registration): void
    {
        $this->client->insert(self::TABLE, [
            'event_id' => $registration->eventId,
            'user_id' => $registration->userId,
            'occurred_at' => $this->client->formatMoment($registration->occurredAt),
        ]);
    }

    public function countByPeriod(ReportPeriodDto $period): array
    {
        $bucket = $this->client->bucket($period->interval);

        $rows = $this->client->select(
            "SELECT {$bucket} AS period, count() AS total FROM user_registrations FINAL
             WHERE occurred_at >= {from:DateTime64(6, 'UTC')} AND occurred_at < {until:DateTime64(6, 'UTC')}
             GROUP BY period ORDER BY period",
            $this->client->rangeParameters($period),
        );

        return array_map(static fn (array $row): PeriodCountDto => new PeriodCountDto((string) $row['period'], (int) $row['total']), $rows);
    }

    public function countBefore(DateTimeImmutable $moment): int
    {
        $rows = $this->client->select(
            "SELECT count() AS total FROM user_registrations FINAL WHERE occurred_at < {until:DateTime64(6, 'UTC')}",
            ['until' => $this->client->formatMoment($moment)],
        );

        return (int) ($rows[0]['total'] ?? 0);
    }
}
