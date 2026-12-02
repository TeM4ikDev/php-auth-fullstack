<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Product\RepublishProductsService;
use Illuminate\Console\Command;

final class RepublishProductsCommand extends Command
{
    protected $signature = 'catalog:republish-products';

    protected $description = 'Write product.updated to the outbox for every product, so new consumers can build their copy';

    public function __construct(private readonly RepublishProductsService $republish)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $this->info("Queued {$this->republish->execute()} products for publishing.");

        return self::SUCCESS;
    }
}
