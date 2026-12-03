<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Dto\Report\ReportPeriodDto;
use App\Dto\Report\SearchReportQueryDto;
use App\Enums\ReportInterval;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ReportRequest extends FormRequest
{
    private const DEFAULT_DAYS = 30;

    private const DEFAULT_LIMIT = 20;

    private const MAX_LIMIT = 100;

    public function rules(): array
    {
        return [
            'from' => ['sometimes', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'date_format:Y-m-d'],
            'interval' => ['sometimes', Rule::enum(ReportInterval::class)],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_LIMIT],
        ];
    }

    public function toPeriod(): ReportPeriodDto
    {
        $to = $this->day('to') ?? new DateTimeImmutable('today', new DateTimeZone('UTC'));
        $from = $this->day('from') ?? $to->modify('-'.(self::DEFAULT_DAYS - 1).' days');

        return new ReportPeriodDto($from, $to, ReportInterval::from($this->string('interval', ReportInterval::Day->value)->toString()));
    }

    public function toSearchQuery(): SearchReportQueryDto
    {
        return new SearchReportQueryDto($this->toPeriod(), $this->integer('limit', self::DEFAULT_LIMIT));
    }

    private function day(string $field): ?DateTimeImmutable
    {
        return $this->filled($field)
            ? new DateTimeImmutable($this->string($field)->toString(), new DateTimeZone('UTC'))
            : null;
    }
}
