<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Dto\Product\ProductDocumentDto;
use App\Enums\CatalogStatus;
use App\Repositories\Eloquent\ProductDocumentRepository;
use App\Repositories\Interfaces\CatalogRepositoryInterface;
use App\Services\Indexing\ProductContentBuilder;
use App\Services\Indexing\SaveProductService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ProductDocumentTombstoneTest extends TestCase
{
    private ProductDocumentRepository $repository;

    private SaveProductService $save;

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('product_documents', function (Blueprint $table): void {
            $table->unsignedBigInteger('product_id')->primary();
            $table->unsignedBigInteger('store_id');
            $table->unsignedBigInteger('category_id')->nullable();
            $table->string('name')->default('');
            $table->string('slug')->default('');
            $table->text('description')->default('');
            $table->unsignedBigInteger('price_minor')->default(0);
            $table->string('currency', 3)->default('');
            $table->string('status');
            $table->text('attributes_list')->default('[]');
            $table->string('image')->nullable();
            $table->integer('available')->default(0);
            $table->bigInteger('product_version')->default(0);
            $table->bigInteger('stock_version')->default(0);
            $table->text('content')->default('');
            $table->bigInteger('revision')->default(0);
            $table->boolean('pending')->default(false);
            $table->timestampsTz();
        });

        $catalog = Mockery::mock(CatalogRepositoryInterface::class);
        $catalog->shouldReceive('categoryPath')->andReturn([]);
        $this->repository = new ProductDocumentRepository;
        $this->save = new SaveProductService($this->repository, $catalog, new ProductContentBuilder);
    }

    #[Test]
    public function a_deletion_that_arrives_before_the_creation_keeps_the_product_deleted(): void
    {
        $this->repository->markDeleted(5, 20);

        $this->save->execute($this->document(5, 10));

        self::assertSame(CatalogStatus::Deleted->value, $this->repository->lockById(5)?->status);
    }

    #[Test]
    public function a_later_update_does_not_bring_a_deleted_product_back(): void
    {
        $this->repository->markDeleted(5, 20);

        $this->save->execute($this->document(5, 30));

        self::assertSame(CatalogStatus::Deleted->value, $this->repository->lockById(5)?->status);
    }

    #[Test]
    public function a_tombstone_is_never_queued_for_embedding(): void
    {
        $this->repository->markDeleted(5, 20);

        self::assertSame([], $this->repository->getPending(10));
    }

    #[Test]
    public function a_known_product_is_marked_deleted(): void
    {
        $this->save->execute($this->document(5, 10));

        $this->repository->markDeleted(5, 20);

        self::assertSame(CatalogStatus::Deleted->value, $this->repository->lockById(5)?->status);
    }

    private function document(int $productId, int $version): ProductDocumentDto
    {
        return new ProductDocumentDto($productId, 1, null, 'Sofa', 'sofa', 'Comfortable', 2500, 'USD', CatalogStatus::Active->value, [], null, $version);
    }
}
