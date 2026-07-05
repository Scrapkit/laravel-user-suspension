<?php

namespace Vscoz\UserSuspension\Tests\TestSupport;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Vscoz\UserSuspension\Concerns\Suspendable;

class User extends Authenticatable
{
    use Suspendable;

    protected $table = 'users';

    protected $guarded = [];
}
