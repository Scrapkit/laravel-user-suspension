<?php

namespace Vscoz\UserSuspension\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \Vscoz\UserSuspension\UserSuspension
 */
class UserSuspension extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Vscoz\UserSuspension\UserSuspension::class;
    }
}
