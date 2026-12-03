<?php

declare(strict_types=1);

namespace App\Services\Price;

use App\Dto\Price\CatalogConfigDto;
use App\Dto\Price\PriceHistoryQueryDto;
use App\Dto\Price\PricePointDto;
use DateTimeImmutable;
use Illuminate\Http\Client\Factory;
use Psr\Log\LoggerInterface;
use Throwable;

final class CatalogPriceHistoryClient implements PriceHistoryClientInterface
{
    public function __construct(
        private readonly Factory $http,
        private readonly CatalogConfigDto $config,
        private readonly LoggerInterface $logger,
    ) {}

    public function points(PriceHistoryQueryDto $query): array
    {
        try {
            $response = $this->http
                ->retry($this->config->attempts, $this->config->retryDelayMs, throw: false)
                ->timeout($this->config->timeoutSeconds)
                ->acceptJson()
                ->get("{$this->config->url}/api/catalog/products/{$query->productId}/price-history", [
                    'storeId' => $query->storeId,
                    'days' => $query->days,
                ]);

            if (! $response->successful()) {
                $this->logger->warning("Price history of product {$query->productId}: status {$response->status()}");

                return [];
            }

            return array_map(
                static fn (array $point): PricePointDto => new PricePointDto(
                    (int) $point['priceMinor'],
                    new DateTimeImmutable((string) $point['recordedAt']),
                ),
                (array) $response->json('data.points', []),
            );
        } catch (Throwable $e) {
            $this->logger->warning("Price history of product {$query->productId}: {$e->getMessage()}");

            return [];
        }
    }
}
