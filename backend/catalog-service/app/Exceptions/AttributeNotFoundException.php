<?php

declare(strict_types=1);

namespace App\Exceptions;

final class AttributeNotFoundException extends EntityNotFoundException
{
    public function __construct()
    {
        parent::__construct('Attribute not found.');
    }
}
