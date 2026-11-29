<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Stock\ReleaseExpiredReservationsService;
use Illuminate\Console\Command;

final class ReleaseExpiredCommand extends Command
{
    protected $signature = 'catalog:release-expired';

    protected $description = 'Release stock reservations whose expires_at has passed';

    public function __construct(private readonly ReleaseExpiredReservationsService $releaseExpiredReservations)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $count = $this->releaseExpiredReservations->execute();

        $this->info("Released {$count} expired reservation(s).");

        return self::SUCCESS;
    }
}
