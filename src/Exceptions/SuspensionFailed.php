<?php

namespace Scrapkit\UserSuspension\Exceptions;

use RuntimeException;

/**
 * A user's suspension could not be changed.
 */
class SuspensionFailed extends RuntimeException
{
    public static function userNotStored(): self
    {
        return new self('The suspension could not be changed: the user was never saved or has been deleted.');
    }

    public static function saveBlocked(): self
    {
        return new self('The suspension could not be changed: a model hook blocked the save.');
    }
}
