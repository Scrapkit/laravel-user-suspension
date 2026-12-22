<?php

namespace Scrapkit\UserSuspension\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Scrapkit\UserSuspension\Suspension;

class UserUnsuspended implements ShouldDispatchAfterCommit
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public Model $user,
        public Suspension $lifted,
    ) {}
}
