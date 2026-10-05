<?php

declare(strict_types=1);

namespace App\Infrastructure\Repository;

use App\Domain\Entity;
use App\Domain\Repository\Exception\InvalidCriteriaException;

/**
 * Превращает тройки [поле, оператор, значение] в сырой SQL-фрагмент WHERE + биндинги —
 * не зависит от Illuminate\Database\Query\Builder, поэтому тестируется без подключения к БД.
 * QueryBuilderCatalogRepository применяет результат через whereRaw().
 */
final class CriteriaCompiler
{
    private const ALLOWED_OPERATORS = ['=', '!=', '<', '<=', '>', '>=', 'IN', 'NOT IN', 'LIKE', 'IS', 'IS NOT'];

    /** @var array<string, list<string>> имя таблицы => допустимые колонки */
    private const COLUMNS = [
        'stores' => ['id', 'name', 'slug', 'currency', 'status', 'created_at', 'updated_at'],
        'store_users' => ['id', 'user_id', 'store_id', 'role', 'created_at'],
        'categories' => ['id', 'store_id', 'parent_id', 'name', 'slug', 'position', 'created_at', 'updated_at'],
        'category_closure' => ['ancestor_id', 'descendant_id', 'depth'],
        'attributes' => ['id', 'store_id', 'code', 'name', 'type', 'created_at', 'updated_at'],
        'attribute_options' => ['id', 'attribute_id', 'value', 'position'],
        'category_attributes' => ['id', 'category_id', 'attribute_id', 'is_required', 'position'],
        'products' => ['id', 'store_id', 'category_id', 'sku', 'slug', 'name', 'description', 'price_minor', 'currency', 'status', 'created_at', 'updated_at', 'deleted_at'],
        'product_attribute_values' => ['id', 'product_id', 'attribute_id', 'value_string', 'value_number', 'value_bool', 'option_id'],
        'product_images' => ['id', 'product_id', 'object_key', 'original_name', 'mime', 'size_bytes', 'position', 'created_at'],
        'stock' => ['id', 'product_id', 'store_id', 'quantity', 'reserved', 'updated_at'],
        'stock_reservations' => ['id', 'order_id', 'product_id', 'store_id', 'quantity', 'status', 'expires_at', 'created_at', 'updated_at'],
        'outbox_events' => ['id', 'event_id', 'routing_key', 'payload', 'occurred_at', 'published_at', 'attempts', 'last_error'],
        'processed_events' => ['event_id', 'routing_key', 'processed_at'],
    ];

    /** @return array{0: string, 1: list<mixed>} */
    public function compile(Entity $entity, array $criteria): array
    {
        if ($criteria === []) {
            return ['1 = 1', []];
        }

        $clauses = [];
        $bindings = [];

        foreach ($criteria as $triple) {
            if (!is_array($triple) || count($triple) !== 3) {
                throw new InvalidCriteriaException('Each criterion must be a [field, operator, value] triple.');
            }

            [$field, $operator, $value] = $triple;

            $this->assertColumnAllowed($entity, $field);
            $this->assertOperatorAllowed($operator);

            [$clause, $clauseBindings] = $this->compileClause($field, $operator, $value);
            $clauses[] = $clause;

            foreach ($clauseBindings as $binding) {
                $bindings[] = $binding;
            }
        }

        return [implode(' AND ', $clauses), $bindings];
    }

    public function assertColumnAllowed(Entity $entity, string $field): void
    {
        if (!in_array($field, self::COLUMNS[$entity->value], true)) {
            throw new InvalidCriteriaException(sprintf('Unknown column "%s" on "%s".', $field, $entity->value));
        }
    }

    private function assertOperatorAllowed(string $operator): void
    {
        if (!in_array($operator, self::ALLOWED_OPERATORS, true)) {
            throw new InvalidCriteriaException(sprintf('Unsupported operator "%s".', $operator));
        }
    }

    /** @return array{0: string, 1: list<mixed>} */
    private function compileClause(string $field, string $operator, mixed $value): array
    {
        if ($operator === 'IS' || $operator === 'IS NOT') {
            if ($value !== null) {
                throw new InvalidCriteriaException('IS / IS NOT only support a null value.');
            }

            return ["{$field} {$operator} NULL", []];
        }

        if ($operator === 'IN' || $operator === 'NOT IN') {
            if (!is_array($value) || $value === []) {
                throw new InvalidCriteriaException('IN / NOT IN require a non-empty array value.');
            }

            $placeholders = implode(', ', array_fill(0, count($value), '?'));

            return ["{$field} {$operator} ({$placeholders})", array_values($value)];
        }

        return ["{$field} {$operator} ?", [$value]];
    }
}
