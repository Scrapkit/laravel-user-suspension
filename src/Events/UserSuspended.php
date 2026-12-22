<?php

namespace Scrapkit\UserSuspension\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Scrapkit\UserSuspension\Suspension;

class UserSuspended implements ShouldDispatchAfterCommit
{
    use Dispatchable;
    use SerializesModels;

    /**
     * @param  Suspension|null  $replaced  The suspension this one replaced, or null when the user was active.
     */
    public function __construct(
        public Model $user,
        public Suspension $suspension,
        public ?Suspension $replaced = null,
    ) {}
}
