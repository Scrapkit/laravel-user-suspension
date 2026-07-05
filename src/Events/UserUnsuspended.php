<?php

namespace Scrapkit\UserSuspension\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class UserUnsuspended
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public Model $user) {}
}
