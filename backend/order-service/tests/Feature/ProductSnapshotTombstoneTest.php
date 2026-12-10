<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Dto\Product\ProductSnapshotDto;
use App\Enums\ProductStatus;
use App\Repositories\Eloquent\ProductSnapshotRepository;
use App\Services\Product\SaveProductSnapshotService;
use DateTimeImmutable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ProductSnapshotTombstoneTest extends TestCase
{
    private ProductSnapshotRepository $repository;

    private SaveProductSnapshotService $save;

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('product_snapshots', function (Blueprint $table): void {
            $table->unsignedBigInteger('product_id')->primary();
            $table->unsignedBigInteger('store_id');
            $table->string('name');
            $table->unsignedBigInteger('price_minor');
            $table->string('currency', 3);
            $table->string('status');
            $table->timestampTz('source_occurred_at');
        });

        $this->repository = new ProductSnapshotRepository;
        $this->save = new SaveProductSnapshotService($this->repository);
    }

    #[Test]
    public function a_deletion_that_arrives_before_the_creation_keeps_the_product_deleted(): void
    {
        $this->repository->markDeleted(5, new DateTimeImmutable('2026-12-03 12:00:10'));

        $this->save->execute($this->snapshot(5, '2026-12-03 12:00:00'));

        self::assertSame(ProductStatus::Deleted->value, $this->repository->lockById(5)?->status);
    }

    #[Test]
    public function a_later_update_does_not_bring_a_deleted_product_back(): void
    {
        $this->repository->markDeleted(5, new DateTimeImmutable('2026-12-03 12:00:10'));

        $this->save->execute($this->snapshot(5, '2026-12-03 12:05:00'));

        self::assertSame(ProductStatus::Deleted->value, $this->repository->lockById(5)?->status);
    }

    #[Test]
    public function a_known_product_is_marked_deleted(): void
    {
        $this->save->execute($this->snapshot(5, '2026-12-03 12:00:00'));

        $this->repository->markDeleted(5, new DateTimeImmutable('2026-12-03 12:00:10'));

        self::assertSame(ProductStatus::Deleted->value, $this->repository->lockById(5)?->status);
    }

    private function snapshot(int $productId, string $occurredAt): ProductSnapshotDto
    {
        return new ProductSnapshotDto($productId, 1, 'Sofa', 2500, 'USD', ProductStatus::Active->value, new DateTimeImmutable($occurredAt));
    }
}
