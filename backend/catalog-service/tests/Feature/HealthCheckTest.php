<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class HealthCheckTest extends TestCase
{
    #[Test]
    public function it_reports_ok(): void
    {
        $this->getJson('/api/catalog/health')
            ->assertStatus(200)
            ->assertJson(['status' => 'ok']);
    }
}
