<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Indexing\EmbedPendingService;
use Illuminate\Console\Command;

final class EmbedCommand extends Command
{
    protected $signature = 'recommendation:embed';

    protected $description = 'Compute embeddings for new and changed products';

    public function __construct(private readonly EmbedPendingService $service)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $this->info("Embedded products: {$this->service->execute()}");

        return self::SUCCESS;
    }
}
