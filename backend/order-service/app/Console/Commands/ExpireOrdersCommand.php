<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Order\ExpireOrdersService;
use Illuminate\Console\Command;

final class ExpireOrdersCommand extends Command
{
    protected $signature = 'order:expire';

    protected $description = 'Close orders whose payment time ran out or whose reservation never answered';

    public function __construct(private readonly ExpireOrdersService $expireOrders)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $this->info("Closed {$this->expireOrders->execute()} orders.");

        return self::SUCCESS;
    }
}
