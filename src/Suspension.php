<?php

namespace Scrapkit\UserSuspension;

use Carbon\CarbonImmutable;

/**
 * A snapshot of a user's suspension.
 */
final readonly class Suspension
{
    /**
     * @param  CarbonImmutable|null  $until  When the suspension ends, or null when it is permanent.
     */
    public function __construct(public ?CarbonImmutable $until = null) {}

    public function isPermanent(): bool
    {
        return $this->until === null;
    }
}
