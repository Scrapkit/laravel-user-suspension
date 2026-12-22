<?php

namespace Scrapkit\UserSuspension\Concerns;

use Carbon\CarbonImmutable;
use DateInterval;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;
use Scrapkit\UserSuspension\Events\UserSuspended;
use Scrapkit\UserSuspension\Events\UserUnsuspended;
use Scrapkit\UserSuspension\Exceptions\SuspensionFailed;
use Scrapkit\UserSuspension\Suspension;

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
     * Suspend the user permanently, replacing any temporary suspension.
     *
     * @throws SuspensionFailed
     */
    public function suspend(): static
    {
        return $this->transitionSuspensionTo(new Suspension);
    }

    /**
     * Suspend the user until the given moment, replacing any other suspension.
     *
     * @throws InvalidArgumentException when the moment is not in the future
     * @throws SuspensionFailed
     */
    public function suspendUntil(DateTimeInterface $until): static
    {
        // Eloquent stores the wall-clock time as is and reads it back in the
        // application's timezone, so convert first to keep the same moment.
        $until = CarbonImmutable::instance($until)->setTimezone(date_default_timezone_get());

        // Drop the precision that would be lost when storing the date.
        $until = CarbonImmutable::instance($this->asDateTime($this->fromDateTime($until)));

        return $this->transitionSuspensionTo(new Suspension($until));
    }

    /**
     * Suspend the user for the given period, starting now.
     *
     * @throws InvalidArgumentException when the period is zero or negative
     * @throws SuspensionFailed
     */
    public function suspendFor(DateInterval $period): static
    {
        return $this->suspendUntil(now()->add($period));
    }

    /**
     * Lift any suspension, permanent or temporary.
     *
     * @throws SuspensionFailed
     */
    public function unsuspend(): static
    {
        return $this->transitionSuspensionTo(null);
    }

    public function isSuspended(): bool
    {
        return $this->currentSuspension() !== null;
    }

    /**
     * The suspension the loaded attributes describe. An expired suspension
     * counts as none, and a row with both columns set is permanent.
     */
    private function currentSuspension(): ?Suspension
    {
        if ($this->{$this->suspendedAtColumn()} !== null) {
            return new Suspension;
        }

        $until = $this->{$this->suspendedUntilColumn()};

        return $until !== null && now()->lessThan($until)
            ? new Suspension(CarbonImmutable::instance($until))
            : null;
    }

    /**
     * Make the given suspension, or none, the user's only one. Every change
     * goes through here: it is decided against the stored row, not against
     * this instance, and is announced only when the suspension changed.
     */
    private function transitionSuspensionTo(?Suspension $requested): static
    {
        if (! $this->exists) {
            throw SuspensionFailed::userNotStored();
        }

        $columns = [$this->suspendedAtColumn(), $this->suspendedUntilColumn()];

        [$stored, $previous, $changed] = $this->getConnection()->transaction(function () use ($requested, $columns) {
            /** @var static|null $stored */
            $stored = $this->setKeysForSelectQuery($this->newModelQuery())->lockForUpdate()->first();

            if ($stored === null) {
                throw SuspensionFailed::userNotStored();
            }

            // Checked while holding the lock, because waiting for it takes time.
            if ($requested?->until?->lessThanOrEqualTo(now())) {
                throw new InvalidArgumentException('A temporary suspension must end in the future.');
            }

            $previous = $stored->currentSuspension();

            [$suspendedAt, $suspendedUntil] = $columns;

            $stored->forceFill([
                $suspendedAt => $requested?->isPermanent()
                    ? $stored->{$suspendedAt} ?? $stored->freshTimestamp()
                    : null,
                $suspendedUntil => $requested?->until,
            ]);

            $dirty = $stored->isDirty($columns);

            if ($dirty && ! $stored->save()) {
                throw SuspensionFailed::saveBlocked();
            }

            // Clearing a leftover end date writes the row without changing
            // whether, or how, the user is suspended.
            $changed = $dirty && ($requested?->until !== null
                || $previous?->isPermanent() !== $requested?->isPermanent());

            return [$stored, $previous, $changed];
        });

        foreach ($columns as $column) {
            $this->attributes[$column] = $stored->getAttributes()[$column];
        }

        $this->syncOriginalAttributes($columns);

        if ($changed) {
            event($requested !== null
                ? new UserSuspended($this, $requested, $previous)
                : new UserUnsuspended($this, $previous));
        }

        return $this;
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
