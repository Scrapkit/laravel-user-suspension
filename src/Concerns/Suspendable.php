<?php

namespace Scrapkit\UserSuspension\Concerns;

use DateInterval;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Scrapkit\UserSuspension\Events\UserSuspended;
use Scrapkit\UserSuspension\Events\UserUnsuspended;

trait Suspendable
{
    public function initializeSuspendable(): void
    {
        $this->mergeCasts([
            $this->suspendedAtColumn() => 'datetime',
            $this->suspendedUntilColumn() => 'datetime',
        ]);
    }

    /**
     * Suspend the user permanently.
     */
    public function suspend(): static
    {
        $this->forceFill([
            $this->suspendedAtColumn() => $this->freshTimestamp(),
        ])->save();

        event(new UserSuspended($this));

        return $this;
    }

    /**
     * Suspend the user until the given moment.
     */
    public function suspendUntil(DateTimeInterface $until): static
    {
        $this->forceFill([
            $this->suspendedUntilColumn() => $until,
        ])->save();

        event(new UserSuspended($this));

        return $this;
    }

    /**
     * Suspend the user for the given period, starting now.
     */
    public function suspendFor(DateInterval $period): static
    {
        return $this->suspendUntil(now()->add($period));
    }

    /**
     * Lift any suspension, permanent or temporary.
     */
    public function unsuspend(): static
    {
        $this->forceFill([
            $this->suspendedAtColumn() => null,
            $this->suspendedUntilColumn() => null,
        ])->save();

        event(new UserUnsuspended($this));

        return $this;
    }

    public function isSuspended(): bool
    {
        if ($this->{$this->suspendedAtColumn()} !== null) {
            return true;
        }

        $until = $this->{$this->suspendedUntilColumn()};

        return $until !== null && now()->lessThan($until);
    }

    public function scopeSuspended(Builder $query): Builder
    {
        return $query->where(fn (Builder $query) => $query
            ->whereNotNull($this->qualifyColumn($this->suspendedAtColumn()))
            ->orWhere($this->qualifyColumn($this->suspendedUntilColumn()), '>', now()));
    }

    public function scopeNotSuspended(Builder $query): Builder
    {
        return $query
            ->whereNull($this->qualifyColumn($this->suspendedAtColumn()))
            ->where(fn (Builder $query) => $query
                ->whereNull($this->qualifyColumn($this->suspendedUntilColumn()))
                ->orWhere($this->qualifyColumn($this->suspendedUntilColumn()), '<=', now()));
    }

    public function suspendedAtColumn(): string
    {
        return config('user-suspension.columns.suspended_at', 'suspended_at');
    }

    public function suspendedUntilColumn(): string
    {
        return config('user-suspension.columns.suspended_until', 'suspended_until');
    }
}
