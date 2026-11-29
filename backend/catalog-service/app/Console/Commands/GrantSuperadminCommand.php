<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Auth\GrantSuperadminService;
use Illuminate\Console\Command;

final class GrantSuperadminCommand extends Command
{
    protected $signature = 'catalog:grant-superadmin {userId : The sub claim of the auth-service JWT}';

    protected $description = 'Grant the SUPERADMIN role to a user (access to every catalog store)';

    public function __construct(private readonly GrantSuperadminService $service)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $userId = (int) $this->argument('userId');

        if (! $this->service->execute($userId)) {
            $this->info("User {$userId} is already a superadmin.");

            return self::SUCCESS;
        }

        $this->info("User {$userId} granted SUPERADMIN.");

        return self::SUCCESS;
    }
}
