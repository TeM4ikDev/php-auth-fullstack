<?php

declare(strict_types=1);

namespace App\Domain\Repository;

use App\Domain\Entity;

/**
 * Один репозиторий на все сущности (правило №3 ментора) — не зависит от Laravel/Eloquent,
 * принимает и возвращает только простые типы PHP (правило №2).
 *
 * $criteria — список троек [поле, оператор, значение], например:
 *   [['store_id', '=', 1], ['price_minor', '>=', 1000], ['id', 'IN', [1, 2, 3]], ['deleted_at', 'IS', null]]
 * Допустимые операторы: =, !=, <, <=, >, >=, IN, NOT IN, LIKE, IS, IS NOT.
 * Имя поля и оператор проверяются против белого списка конкретной таблицы — неизвестные
 * бросают App\Domain\Repository\Exception\InvalidCriteriaException.
 */
interface CatalogRepositoryInterface
{
    public function find(Entity $entity, int $id): ?array;

    public function findOneBy(Entity $entity, array $criteria): ?array;

    public function findBy(Entity $entity, array $criteria, array $orderBy = [], int $limit = 0, int $offset = 0): array;

    public function countBy(Entity $entity, array $criteria): int;

    public function insert(Entity $entity, array $values): int;

    public function insertMany(Entity $entity, array $rows): int;

    public function update(Entity $entity, int $id, array $values): bool;

    public function updateBy(Entity $entity, array $criteria, array $values): int;

    public function delete(Entity $entity, int $id): bool;

    public function deleteBy(Entity $entity, array $criteria): int;

    /** Должен вызываться внутри transaction() — иначе блокировка снимается сразу после запроса. */
    public function lockForUpdate(Entity $entity, array $criteria, array $orderBy = [], int $limit = 0): array;

    public function transaction(callable $work): mixed;
}
