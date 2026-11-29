<?php

declare(strict_types=1);

namespace App\Enums;

enum AttributeType: string
{
    case Text = 'string';
    case Number = 'number';
    case Boolean = 'bool';
    case Option = 'enum';
}
