<?php

declare(strict_types=1);

namespace App\Infrastructure\Repository;

use App\Domain\Entity;
use App\Domain\Repository\CatalogRepositoryInterface;
use App\Domain\Repository\Exception\InvalidCriteriaException;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;

/** Реализация на Query Builder — наружу не должно утечь ни Eloquent-модели, ни Collection, ни Carbon. */
final class QueryBuilderCatalogRepository implements CatalogRepositoryInterface
{
    private const ALLOWED_DIRECTIONS = ['asc', 'desc'];

    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly CriteriaCompiler $compiler,
    ) {
    }

    public function find(Entity $entity, int $id): ?array
    {
        $row = $this->table($entity)->where('id', $id)->first();

        return $row === null ? null : $this->toArray($row);
    }

    public function findOneBy(Entity $entity, array $criteria): ?array
    {
        $rows = $this->findBy($entity, $criteria, limit: 1);

        return $rows[0] ?? null;
    }

    public function findBy(Entity $entity, array $criteria, array $orderBy = [], int $limit = 0, int $offset = 0): array
    {
        $query = $this->withCriteria($entity, $criteria);
        $this->applyOrderBy($query, $entity, $orderBy);

        if ($limit > 0) {
            $query->limit($limit);
        }

        if ($offset > 0) {
            $query->offset($offset);
        }

        return $query->get()->map(fn (object $row): array => $this->toArray($row))->all();
    }

    public function countBy(Entity $entity, array $criteria): int
    {
        return $this->withCriteria($entity, $criteria)->count();
    }

    public function insert(Entity $entity, array $values): int
    {
        return (int) $this->table($entity)->insertGetId($values);
    }

    public function insertMany(Entity $entity, array $rows): int
    {
        if ($rows === []) {
            return 0;
        }

        $this->table($entity)->insert($rows);

        return count($rows);
    }

    public function update(Entity $entity, int $id, array $values): bool
    {
        return $this->table($entity)->where('id', $id)->update($values) > 0;
    }

    public function updateBy(Entity $entity, array $criteria, array $values): int
    {
        return $this->withCriteria($entity, $criteria)->update($values);
    }

    public function delete(Entity $entity, int $id): bool
    {
        return $this->table($entity)->where('id', $id)->delete() > 0;
    }

    public function deleteBy(Entity $entity, array $criteria): int
    {
        return $this->withCriteria($entity, $criteria)->delete();
    }

    public function lockForUpdate(Entity $entity, array $criteria, array $orderBy = [], int $limit = 0): array
    {
        $query = $this->withCriteria($entity, $criteria)->lockForUpdate();
        $this->applyOrderBy($query, $entity, $orderBy);

        if ($limit > 0) {
            $query->limit($limit);
        }

        return $query->get()->map(fn (object $row): array => $this->toArray($row))->all();
    }

    public function transaction(callable $work): mixed
    {
        return $this->connection->transaction($work);
    }

    private function withCriteria(Entity $entity, array $criteria): Builder
    {
        [$sql, $bindings] = $this->compiler->compile($entity, $criteria);

        return $this->table($entity)->whereRaw($sql, $bindings);
    }

    private function applyOrderBy(Builder $query, Entity $entity, array $orderBy): void
    {
        foreach ($orderBy as $field => $direction) {
            $this->compiler->assertColumnAllowed($entity, (string) $field);

            $direction = strtolower((string) $direction);

            if (!in_array($direction, self::ALLOWED_DIRECTIONS, true)) {
                throw new InvalidCriteriaException(sprintf('Unsupported order direction "%s".', $direction));
            }

            $query->orderBy((string) $field, $direction);
        }
    }

    private function table(Entity $entity): Builder
    {
        return $this->connection->table($entity->value);
    }

    private function toArray(object $row): array
    {
        return (array) $row;
    }
}
