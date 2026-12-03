<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

interface SchemaRepositoryInterface
{
    public function install(): void;
}
