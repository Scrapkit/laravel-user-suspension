<?php

namespace Vscoz\UserSuspension\Commands;

use Illuminate\Console\Command;

class UserSuspensionCommand extends Command
{
    public $signature = 'laravel-user-suspension';

    public $description = 'My command';

    public function handle(): int
    {
        $this->comment('All done');

        return self::SUCCESS;
    }
}
