<?php

declare(strict_types=1);

namespace Tests\Doubles;

use App\Domain\Entity;
use App\Domain\Repository\CatalogRepositoryInterface;

/**
 * Переоценивает критерии в PHP (не SQL) — достаточно для юнит-тестов сервисов, не предполагает
 * покрытие всех тонкостей Postgres (это задача интеграционных тестов из этапа 4).
 */
final class InMemoryCatalogRepository implements CatalogRepositoryInterface
{
    /** @var array<string, array<int, array>> */
    private array $tables = [];

    /** @var array<string, int> */
    private array $nextId = [];

    public function find(Entity $entity, int $id): ?array
    {
        return $this->rows($entity)[$id] ?? null;
    }

    public function findOneBy(Entity $entity, array $criteria): ?array
    {
        foreach ($this->rows($entity) as $row) {
            if ($this->matches($row, $criteria)) {
                return $row;
            }
        }

        return null;
    }

    public function findBy(Entity $entity, array $criteria, array $orderBy = [], int $limit = 0, int $offset = 0): array
    {
        $rows = array_values(array_filter($this->rows($entity), fn (array $row): bool => $this->matches($row, $criteria)));

        foreach ($orderBy as $field => $direction) {
            usort($rows, static fn (array $a, array $b): int => strtolower($direction) === 'desc'
                ? $b[$field] <=> $a[$field]
                : $a[$field] <=> $b[$field]);
        }

        if ($offset > 0) {
            $rows = array_slice($rows, $offset);
        }

        if ($limit > 0) {
            $rows = array_slice($rows, 0, $limit);
        }

        return $rows;
    }

    public function countBy(Entity $entity, array $criteria): int
    {
        return count($this->findBy($entity, $criteria));
    }

    public function insert(Entity $entity, array $values): int
    {
        $id = $values['id'] ?? $this->allocateId($entity);
        $this->tables[$entity->value][$id] = ['id' => $id, ...$values];

        return $id;
    }

    public function insertMany(Entity $entity, array $rows): int
    {
        foreach ($rows as $row) {
            $this->insert($entity, $row);
        }

        return count($rows);
    }

    public function update(Entity $entity, int $id, array $values): bool
    {
        if (!isset($this->tables[$entity->value][$id])) {
            return false;
        }

        $this->tables[$entity->value][$id] = [...$this->tables[$entity->value][$id], ...$values];

        return true;
    }

    public function updateBy(Entity $entity, array $criteria, array $values): int
    {
        $count = 0;

        foreach ($this->rows($entity) as $id => $row) {
            if ($this->matches($row, $criteria)) {
                $this->tables[$entity->value][$id] = [...$row, ...$values];
                $count++;
            }
        }

        return $count;
    }

    public function delete(Entity $entity, int $id): bool
    {
        if (!isset($this->tables[$entity->value][$id])) {
            return false;
        }

        unset($this->tables[$entity->value][$id]);

        return true;
    }

    public function deleteBy(Entity $entity, array $criteria): int
    {
        $count = 0;

        foreach ($this->rows($entity) as $id => $row) {
            if ($this->matches($row, $criteria)) {
                unset($this->tables[$entity->value][$id]);
                $count++;
            }
        }

        return $count;
    }

    public function lockForUpdate(Entity $entity, array $criteria, array $orderBy = [], int $limit = 0): array
    {
        return $this->findBy($entity, $criteria, $orderBy, $limit);
    }

    public function transaction(callable $work): mixed
    {
        return $work();
    }

    /** @return array<int, array> */
    private function rows(Entity $entity): array
    {
        return $this->tables[$entity->value] ?? [];
    }

    private function allocateId(Entity $entity): int
    {
        $this->nextId[$entity->value] ??= 1;

        return $this->nextId[$entity->value]++;
    }

    private function matches(array $row, array $criteria): bool
    {
        foreach ($criteria as [$field, $operator, $value]) {
            $actual = $row[$field] ?? null;

            $ok = match ($operator) {
                '=' => $actual == $value,
                '!=' => $actual != $value,
                '<' => $actual < $value,
                '<=' => $actual <= $value,
                '>' => $actual > $value,
                '>=' => $actual >= $value,
                'IN' => in_array($actual, $value, false),
                'NOT IN' => !in_array($actual, $value, false),
                'LIKE' => is_string($actual) && str_contains($actual, trim((string) $value, '%')),
                'IS' => $value === null ? $actual === null : $actual === $value,
                'IS NOT' => $value === null ? $actual !== null : $actual !== $value,
                default => false,
            };

            if (!$ok) {
                return false;
            }
        }

        return true;
    }
}
