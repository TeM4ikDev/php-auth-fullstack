<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class GrantSuperadminCommand extends Command
{
    protected $signature = 'catalog:grant-superadmin {userId : sub из JWT auth-service}';

    protected $description = 'Выдать userId роль SUPERADMIN (доступ ко всем сторам catalog-service)';

    public function handle(): int
    {
        $userId = (int) $this->argument('userId');

        $exists = DB::table('store_users')->where('user_id', $userId)->whereNull('store_id')->exists();

        if ($exists) {
            $this->info("User {$userId} is already a superadmin.");

            return self::SUCCESS;
        }

        DB::table('store_users')->insert([
            'user_id' => $userId,
            'store_id' => null,
            'role' => 'SUPERADMIN',
            'created_at' => now(),
        ]);

        $this->info("User {$userId} granted SUPERADMIN.");

        return self::SUCCESS;
    }
}
