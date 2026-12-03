<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Product\RepublishCatalogService;
use Illuminate\Console\Command;

final class RepublishCatalogCommand extends Command
{
    protected $signature = 'catalog:republish';

    protected $description = 'Write the current stores, categories, products and stock to the outbox, so consumers can build their copy';

    public function __construct(private readonly RepublishCatalogService $republish)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $result = $this->republish->execute();

        $this->info("Queued {$result->stores} stores, {$result->categories} categories and {$result->products} products with stock.");

        return self::SUCCESS;
    }
}
