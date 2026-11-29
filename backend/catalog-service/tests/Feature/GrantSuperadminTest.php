<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\StoreUser;
use PHPUnit\Framework\Attributes\Test;
use Tests\RealDatabaseTestCase;

final class GrantSuperadminTest extends RealDatabaseTestCase
{
    #[Test]
    public function running_the_command_twice_grants_the_role_once(): void
    {
        $this->artisan('catalog:grant-superadmin', ['userId' => 77])->assertSuccessful()->run();
        $this->artisan('catalog:grant-superadmin', ['userId' => 77])->assertSuccessful()->run();

        $rows = StoreUser::query()->where('user_id', 77)->get();

        self::assertCount(1, $rows);
        self::assertNull($rows->first()->store_id);
        self::assertSame('SUPERADMIN', $rows->first()->role);
    }
}
