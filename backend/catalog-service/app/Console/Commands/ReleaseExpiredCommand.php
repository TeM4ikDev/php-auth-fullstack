<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Application\Service\ReleaseExpiredReservations;
use Illuminate\Console\Command;

final class ReleaseExpiredCommand extends Command
{
    protected $signature = 'catalog:release-expired';

    protected $description = 'Освободить резервы стока с истёкшим expires_at';

    public function __construct(private readonly ReleaseExpiredReservations $releaseExpiredReservations)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $count = $this->releaseExpiredReservations->handle();

        $this->info("Released {$count} expired reservation(s).");

        return self::SUCCESS;
    }
}
