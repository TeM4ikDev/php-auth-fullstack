<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Conversation\ConversationService;
use Illuminate\Console\Command;

final class CleanupCommand extends Command
{
    protected $signature = 'recommendation:cleanup';

    protected $description = 'Delete expired conversations';

    public function __construct(private readonly ConversationService $conversations)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $this->info("Deleted conversations: {$this->conversations->cleanup()}");

        return self::SUCCESS;
    }
}
