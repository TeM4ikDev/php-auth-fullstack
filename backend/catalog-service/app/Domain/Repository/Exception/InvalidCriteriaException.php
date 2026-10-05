<?php

declare(strict_types=1);

namespace App\Domain\Repository\Exception;

use InvalidArgumentException;

/** Ошибка программиста (неизвестная колонка/оператор), не доменная ошибка пользователя — 500, не 4xx. */
final class InvalidCriteriaException extends InvalidArgumentException
{
}
