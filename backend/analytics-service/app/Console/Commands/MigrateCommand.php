<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Repositories\Interfaces\SchemaRepositoryInterface;
use Illuminate\Console\Command;

final class MigrateCommand extends Command
{
    protected $signature = 'analytics:migrate';

    protected $description = 'Create the ClickHouse tables';

    public function __construct(private readonly SchemaRepositoryInterface $schema)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $this->schema->install();

        $this->info('ClickHouse tables are ready.');

        return self::SUCCESS;
    }
}
