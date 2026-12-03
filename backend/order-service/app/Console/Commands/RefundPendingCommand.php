<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Payment\RetryRefundsService;
use Illuminate\Console\Command;

final class RefundPendingCommand extends Command
{
    protected $signature = 'order:refund-pending';

    protected $description = 'Retry refunds of cancelled paid orders';

    public function __construct(private readonly RetryRefundsService $refunds)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $this->info("Refunded {$this->refunds->execute()} orders.");

        return self::SUCCESS;
    }
}
