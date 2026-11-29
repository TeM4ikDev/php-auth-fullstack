<?php

declare(strict_types=1);

namespace App\Services\Product\AttributeValues;

use App\Dto\Category\CategoryAttributeResponseDto;
use App\Dto\Product\AttributeValueDto;
use App\Enums\AttributeType;

interface AttributeValueValidatorInterface
{
    public function type(): AttributeType;

    public function validate(CategoryAttributeResponseDto $attribute, mixed $value): AttributeValueDto;
}
