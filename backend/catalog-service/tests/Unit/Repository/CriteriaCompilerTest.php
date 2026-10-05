<?php

declare(strict_types=1);

namespace Tests\Unit\Repository;

use App\Domain\Entity;
use App\Domain\Repository\Exception\InvalidCriteriaException;
use App\Infrastructure\Repository\CriteriaCompiler;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CriteriaCompilerTest extends TestCase
{
    private CriteriaCompiler $compiler;

    protected function setUp(): void
    {
        $this->compiler = new CriteriaCompiler();
    }

    #[Test]
    public function it_compiles_an_empty_criteria_list_to_a_tautology(): void
    {
        [$sql, $bindings] = $this->compiler->compile(Entity::Product, []);

        self::assertSame('1 = 1', $sql);
        self::assertSame([], $bindings);
    }

    #[Test]
    public function it_compiles_simple_equality(): void
    {
        [$sql, $bindings] = $this->compiler->compile(Entity::Product, [['store_id', '=', 1]]);

        self::assertSame('store_id = ?', $sql);
        self::assertSame([1], $bindings);
    }

    #[Test]
    public function it_compiles_several_clauses_joined_by_and(): void
    {
        [$sql, $bindings] = $this->compiler->compile(Entity::Product, [
            ['store_id', '=', 1],
            ['price_minor', '>=', 1000],
        ]);

        self::assertSame('store_id = ? AND price_minor >= ?', $sql);
        self::assertSame([1, 1000], $bindings);
    }

    #[Test]
    public function it_compiles_in_with_a_placeholder_per_value(): void
    {
        [$sql, $bindings] = $this->compiler->compile(Entity::Product, [['id', 'IN', [1, 2, 3]]]);

        self::assertSame('id IN (?, ?, ?)', $sql);
        self::assertSame([1, 2, 3], $bindings);
    }

    #[Test]
    public function it_compiles_is_null_without_a_binding(): void
    {
        [$sql, $bindings] = $this->compiler->compile(Entity::Product, [['deleted_at', 'IS', null]]);

        self::assertSame('deleted_at IS NULL', $sql);
        self::assertSame([], $bindings);
    }

    #[Test]
    public function it_rejects_an_unknown_column(): void
    {
        $this->expectException(InvalidCriteriaException::class);

        $this->compiler->compile(Entity::Product, [['not_a_column', '=', 1]]);
    }

    #[Test]
    public function it_rejects_an_unknown_operator(): void
    {
        $this->expectException(InvalidCriteriaException::class);

        $this->compiler->compile(Entity::Product, [['store_id', '<>', 1]]);
    }

    #[Test]
    public function it_rejects_in_with_an_empty_array(): void
    {
        $this->expectException(InvalidCriteriaException::class);

        $this->compiler->compile(Entity::Product, [['id', 'IN', []]]);
    }

    #[Test]
    public function it_rejects_is_with_a_non_null_value(): void
    {
        $this->expectException(InvalidCriteriaException::class);

        $this->compiler->compile(Entity::Product, [['deleted_at', 'IS', 'not-null']]);
    }

    #[Test]
    public function it_rejects_a_malformed_triple(): void
    {
        $this->expectException(InvalidCriteriaException::class);

        $this->compiler->compile(Entity::Product, [['store_id', '=']]);
    }

    #[Test]
    public function column_whitelist_is_scoped_per_entity(): void
    {
        $this->expectException(InvalidCriteriaException::class);

        // sku существует у Product, но не у Store
        $this->compiler->compile(Entity::Store, [['sku', '=', 'ABC']]);
    }
}
