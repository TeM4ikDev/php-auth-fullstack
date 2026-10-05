<?php

declare(strict_types=1);

namespace Tests\Integration\Repository;

use App\Domain\Entity;
use App\Infrastructure\Repository\CriteriaCompiler;
use App\Infrastructure\Repository\QueryBuilderCatalogRepository;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\Integration\DatabaseTestCase;

final class QueryBuilderCatalogRepositoryTest extends DatabaseTestCase
{
    private QueryBuilderCatalogRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = new QueryBuilderCatalogRepository($this->connection, new CriteriaCompiler());
    }

    #[Test]
    public function it_inserts_and_finds_a_row(): void
    {
        $id = $this->repository->insert(Entity::Store, $this->store('alpha'));

        $row = $this->repository->find(Entity::Store, $id);

        self::assertNotNull($row);
        self::assertSame('alpha', $row['slug']);
    }

    #[Test]
    public function find_returns_null_for_a_missing_row(): void
    {
        self::assertNull($this->repository->find(Entity::Store, 999_999));
    }

    #[Test]
    public function it_finds_by_criteria_with_order_and_limit(): void
    {
        $this->repository->insert(Entity::Store, $this->store('bravo'));
        $this->repository->insert(Entity::Store, $this->store('alpha'));
        $this->repository->insert(Entity::Store, $this->store('charlie'));

        $rows = $this->repository->findBy(Entity::Store, [['status', '=', 'active']], ['slug' => 'asc'], limit: 2);

        self::assertCount(2, $rows);
        self::assertSame('alpha', $rows[0]['slug']);
        self::assertSame('bravo', $rows[1]['slug']);
    }

    #[Test]
    public function it_filters_with_in(): void
    {
        $a = $this->repository->insert(Entity::Store, $this->store('alpha'));
        $b = $this->repository->insert(Entity::Store, $this->store('bravo'));
        $this->repository->insert(Entity::Store, $this->store('charlie'));

        $rows = $this->repository->findBy(Entity::Store, [['id', 'IN', [$a, $b]]]);

        self::assertCount(2, $rows);
    }

    #[Test]
    public function it_filters_with_is_null(): void
    {
        $storeId = $this->repository->insert(Entity::Store, $this->store('alpha'));
        $rootId = $this->repository->insert(Entity::Category, $this->category($storeId, 'root', null));
        $this->repository->insert(Entity::Category, $this->category($storeId, 'child', $rootId));

        $rows = $this->repository->findBy(Entity::Category, [
            ['store_id', '=', $storeId],
            ['parent_id', 'IS', null],
        ]);

        self::assertCount(1, $rows);
        self::assertSame('root', $rows[0]['slug']);
    }

    #[Test]
    public function it_updates_by_id(): void
    {
        $id = $this->repository->insert(Entity::Store, $this->store('alpha'));

        $changed = $this->repository->update(Entity::Store, $id, ['status' => 'inactive']);

        self::assertTrue($changed);
        self::assertSame('inactive', $this->repository->find(Entity::Store, $id)['status']);
    }

    #[Test]
    public function it_deletes_by_id(): void
    {
        $id = $this->repository->insert(Entity::Store, $this->store('alpha'));

        self::assertTrue($this->repository->delete(Entity::Store, $id));
        self::assertNull($this->repository->find(Entity::Store, $id));
    }

    #[Test]
    public function it_counts_by_criteria(): void
    {
        $a = $this->repository->insert(Entity::Store, $this->store('alpha'));
        $b = $this->repository->insert(Entity::Store, $this->store('bravo'));

        self::assertSame(2, $this->repository->countBy(Entity::Store, [['id', 'IN', [$a, $b]]]));
    }

    #[Test]
    public function lock_for_update_returns_matching_rows_inside_a_transaction(): void
    {
        $id = $this->repository->insert(Entity::Store, $this->store('alpha'));

        $rows = $this->repository->transaction(
            fn () => $this->repository->lockForUpdate(Entity::Store, [['id', '=', $id]]),
        );

        self::assertCount(1, $rows);
        self::assertSame($id, $rows[0]['id']);
    }

    #[Test]
    public function transaction_rolls_back_on_exception(): void
    {
        try {
            $this->repository->transaction(function (): void {
                $this->repository->insert(Entity::Store, $this->store('rolled-back'));

                throw new RuntimeException('boom');
            });

            self::fail('Expected exception was not thrown.');
        } catch (RuntimeException) {
            // expected
        }

        self::assertNull($this->repository->findOneBy(Entity::Store, [['slug', '=', 'rolled-back']]));
    }

    private function store(string $slug): array
    {
        return [
            'name' => ucfirst($slug),
            'slug' => $slug,
            'currency' => 'USD',
            'status' => 'active',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ];
    }

    private function category(int $storeId, string $slug, ?int $parentId): array
    {
        return [
            'store_id' => $storeId,
            'parent_id' => $parentId,
            'name' => ucfirst($slug),
            'slug' => $slug,
            'position' => 0,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ];
    }
}
