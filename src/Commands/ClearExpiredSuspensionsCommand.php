<?php

namespace Scrapkit\UserSuspension\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;

class ClearExpiredSuspensionsCommand extends Command
{
    public $signature = 'suspend:clear';

    public $description = 'Clear expired temporary suspensions';

    public function handle(): int
    {
        /** @var class-string<Model> $model */
        $model = config('user-suspension.model');

        $untilColumn = config('user-suspension.columns.suspended_until', 'suspended_until');

        $cleared = $model::query()
            ->whereNotNull($untilColumn)
            ->where($untilColumn, '<=', now())
            ->update([$untilColumn => null]);

        $this->info("Cleared {$cleared} expired suspension(s).");

        return self::SUCCESS;
    }
}
