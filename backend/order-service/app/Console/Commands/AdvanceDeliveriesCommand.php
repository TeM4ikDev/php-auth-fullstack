<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Delivery\DemoDeliveryService;
use Illuminate\Console\Command;

final class AdvanceDeliveriesCommand extends Command
{
    protected $signature = 'order:advance-deliveries';

    protected $description = 'Demo mode: move paid orders to their next delivery stage';

    public function __construct(private readonly DemoDeliveryService $deliveries)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $this->info("Advanced {$this->deliveries->execute()} orders.");

        return self::SUCCESS;
    }
}
