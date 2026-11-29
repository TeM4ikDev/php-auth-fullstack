<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

final class ServerErrorTest extends TestCase
{
    #[Test]
    public function an_unexpected_failure_hides_its_details_from_the_client(): void
    {
        config(['app.debug' => false]);
        Route::get('/api/test-failure', static fn () => throw new RuntimeException('connection string with password'));

        $this->getJson('/api/test-failure')
            ->assertStatus(500)
            ->assertExactJson(['error' => 'Internal server error.']);
    }
}
