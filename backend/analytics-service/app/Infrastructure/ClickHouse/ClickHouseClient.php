<?php

declare(strict_types=1);

namespace App\Infrastructure\ClickHouse;

use App\Dto\ClickHouse\ClickHouseConfigDto;
use App\Dto\Report\ReportPeriodDto;
use App\Enums\ReportInterval;
use App\Exceptions\AnalyticsStoreException;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Response;

final class ClickHouseClient
{
    private const MOMENT_FORMAT = 'Y-m-d H:i:s.u';

    private const ERROR_PREVIEW_LENGTH = 500;

    private const SETTINGS = [
        'date_time_input_format' => 'best_effort',
        'output_format_json_quote_64bit_integers' => 0,
        'wait_end_of_query' => 1,
    ];

    public function __construct(
        private readonly Factory $http,
        private readonly ClickHouseConfigDto $config,
    ) {}

    public function execute(string $statement): void
    {
        $this->send($statement, []);
    }

    public function insert(string $table, array $row): void
    {
        $this->send("INSERT INTO {$table} FORMAT JSONEachRow\n".json_encode($row, JSON_THROW_ON_ERROR), []);
    }

    public function select(string $query, array $parameters): array
    {
        return (array) $this->send($query.' FORMAT JSON', $parameters)->json('data', []);
    }

    public function formatMoment(DateTimeImmutable $moment): string
    {
        return $moment->setTimezone(new DateTimeZone('UTC'))->format(self::MOMENT_FORMAT);
    }

    public function rangeParameters(ReportPeriodDto $period): array
    {
        return ['from' => $this->formatMoment($period->from), 'until' => $this->formatMoment($period->until())];
    }

    public function bucket(ReportInterval $interval): string
    {
        return match ($interval) {
            ReportInterval::Day => 'toString(toDate(occurred_at))',
            ReportInterval::Week => 'toString(toMonday(occurred_at))',
            ReportInterval::Month => 'toString(toStartOfMonth(occurred_at))',
        };
    }

    private function send(string $body, array $parameters): Response
    {
        $query = self::SETTINGS + ['database' => $this->config->database];

        foreach ($parameters as $name => $value) {
            $query["param_{$name}"] = $value;
        }

        $response = $this->http
            ->withHeaders(['X-ClickHouse-User' => $this->config->user, 'X-ClickHouse-Key' => $this->config->password])
            ->timeout($this->config->timeoutSeconds)
            ->withQueryParameters($query)
            ->withBody($body, 'text/plain')
            ->post($this->config->url);

        if ($response->failed()) {
            throw new AnalyticsStoreException(
                'ClickHouse request failed: '.mb_substr($response->body(), 0, self::ERROR_PREVIEW_LENGTH),
            );
        }

        return $response;
    }
}
