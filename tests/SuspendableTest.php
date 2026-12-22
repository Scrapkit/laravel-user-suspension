<?php

use Carbon\CarbonInterval;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Scrapkit\UserSuspension\Events\UserSuspended;
use Scrapkit\UserSuspension\Events\UserUnsuspended;
use Scrapkit\UserSuspension\Exceptions\SuspensionFailed;
use Scrapkit\UserSuspension\Tests\TestSupport\User;

beforeEach(function () {
    $this->freezeSecond();

    $this->events = [];

    Event::listen([UserSuspended::class, UserUnsuspended::class], function (object $event) {
        $this->events[] = $event;
    });
});

/** A user whose suspension was set up before the test started listening. */
function userSuspended(?DateTimeInterface $until = null): User
{
    $user = createUser();

    $until === null ? $user->suspend() : $user->suspendUntil($until);

    test()->events = [];

    return $user;
}

function storedRow(User $user): object
{
    return DB::table('users')->find($user->getKey());
}

/** Overwrite the stored row without the in-memory user noticing. */
function storeRow(User $user, array $values): void
{
    DB::table('users')->where('id', $user->getKey())->update($values);
}

it('is not suspended by default', function () {
    expect(createUser()->isSuspended())->toBeFalse();
});

describe('suspend', function () {
    it('permanently suspends an active user', function () {
        $user = createUser();

        expect($user->suspend())->toBe($user)
            ->and($user->isSuspended())->toBeTrue()
            ->and($user->isDirty())->toBeFalse()
            ->and(storedRow($user)->suspended_at)->toBe(now()->toDateTimeString())
            ->and(storedRow($user)->suspended_until)->toBeNull()
            ->and($this->events)->toHaveCount(1)
            ->and($this->events[0])->toBeInstanceOf(UserSuspended::class)
            ->and($this->events[0]->user)->toBe($user)
            ->and($this->events[0]->suspension->isPermanent())->toBeTrue()
            ->and($this->events[0]->suspension->until)->toBeNull()
            ->and($this->events[0]->replaced)->toBeNull();
    });

    it('makes a temporary suspension permanent', function () {
        $user = userSuspended($until = now()->addDay());

        $user->suspend();

        expect(storedRow($user)->suspended_at)->not->toBeNull()
            ->and(storedRow($user)->suspended_until)->toBeNull()
            ->and($user->suspended_until)->toBeNull()
            ->and($this->events)->toHaveCount(1)
            ->and($this->events[0]->suspension->isPermanent())->toBeTrue()
            ->and($this->events[0]->replaced->isPermanent())->toBeFalse()
            ->and($this->events[0]->replaced->until->equalTo($until))->toBeTrue();
    });

    it('leaves a permanent suspension and its original date alone', function () {
        $user = userSuspended();
        $before = storedRow($user);

        $this->travel(1)->days();

        expect($user->suspend())->toBe($user)
            ->and(storedRow($user))->toEqual($before)
            ->and($this->events)->toBeEmpty();
    });

    it('counts as a new suspension once the previous one expired', function () {
        $user = userSuspended(now()->addDay());

        $this->travel(2)->days();
        $user->suspend();

        expect(storedRow($user)->suspended_until)->toBeNull()
            ->and($this->events)->toHaveCount(1)
            ->and($this->events[0]->replaced)->toBeNull();
    });
});

describe('suspendUntil and suspendFor', function () {
    it('temporarily suspends an active user', function (Closure $suspend) {
        $user = createUser();

        expect($suspend($user))->toBe($user)
            ->and($user->isSuspended())->toBeTrue()
            ->and(storedRow($user)->suspended_at)->toBeNull()
            ->and(storedRow($user)->suspended_until)->toBe(now()->addDays(7)->toDateTimeString())
            ->and($this->events)->toHaveCount(1)
            ->and($this->events[0])->toBeInstanceOf(UserSuspended::class)
            ->and($this->events[0]->suspension->isPermanent())->toBeFalse()
            ->and($this->events[0]->suspension->until->equalTo(now()->addDays(7)))->toBeTrue()
            ->and($this->events[0]->replaced)->toBeNull();
    })->with([
        'until' => [fn (User $user) => $user->suspendUntil(now()->addDays(7))],
        'for' => [fn (User $user) => $user->suspendFor(CarbonInterval::days(7))],
    ]);

    it('extends or shortens a temporary suspension', function (int $days) {
        $user = userSuspended($old = now()->addDays(7));

        $user->suspendUntil($new = now()->addDays($days));

        expect(storedRow($user)->suspended_until)->toBe($new->toDateTimeString())
            ->and($this->events)->toHaveCount(1)
            ->and($this->events[0]->suspension->until->equalTo($new))->toBeTrue()
            ->and($this->events[0]->replaced->until->equalTo($old))->toBeTrue();
    })->with(['extend' => 14, 'shorten' => 1]);

    it('does nothing when the end date is the same at stored precision', function () {
        $user = userSuspended($until = now()->addDay());
        $before = storedRow($user);

        $this->travel(1)->hours();
        $user->suspendUntil($until->copy()->addMilliseconds(400));

        expect(storedRow($user))->toEqual($before)
            ->and($this->events)->toBeEmpty();
    });

    it('makes a permanent suspension temporary', function () {
        $user = userSuspended();

        $user->suspendUntil(now()->addDay());

        expect(storedRow($user)->suspended_at)->toBeNull()
            ->and($user->suspended_at)->toBeNull()
            ->and($this->events)->toHaveCount(1)
            ->and($this->events[0]->suspension->isPermanent())->toBeFalse()
            ->and($this->events[0]->replaced->isPermanent())->toBeTrue();

        $this->travel(2)->days();

        expect($user->isSuspended())->toBeFalse();
    });

    it('counts as a new suspension once the previous one expired', function () {
        $user = userSuspended(now()->addDay());

        $this->travel(2)->days();
        $user->suspendUntil(now()->addDay());

        expect($this->events)->toHaveCount(1)
            ->and($this->events[0]->replaced)->toBeNull();
    });

    it('keeps the moment of an end date in another timezone', function () {
        $until = now()->addHours(3);

        $user = createUser()->suspendUntil($until->copy()->setTimezone('Asia/Tokyo'));

        expect(storedRow($user)->suspended_until)->toBe($until->toDateTimeString())
            ->and($this->events[0]->suspension->until->equalTo($until))->toBeTrue();
    });

    it('rejects an end that is not in the future', function (Closure $suspend) {
        $user = userSuspended();
        $before = storedRow($user);

        expect(fn () => $suspend($user))->toThrow(InvalidArgumentException::class)
            ->and(storedRow($user))->toEqual($before)
            ->and($user->isSuspended())->toBeTrue()
            ->and($user->isDirty())->toBeFalse()
            ->and($this->events)->toBeEmpty();
    })->with([
        'past date' => [fn (User $user) => $user->suspendUntil(now()->subDay())],
        'present date' => [fn (User $user) => $user->suspendUntil(now())],
        'date that is stored as the present' => [fn (User $user) => $user->suspendUntil(now()->addMilliseconds(400))],
        'zero period' => [fn (User $user) => $user->suspendFor(CarbonInterval::seconds(0))],
        'negative period' => [fn (User $user) => $user->suspendFor(CarbonInterval::days(1)->invert())],
    ]);
});

describe('unsuspend', function () {
    it('lifts a temporary suspension', function () {
        $user = userSuspended($until = now()->addDay());

        expect($user->unsuspend())->toBe($user)
            ->and($user->isSuspended())->toBeFalse()
            ->and(storedRow($user)->suspended_until)->toBeNull()
            ->and($this->events)->toHaveCount(1)
            ->and($this->events[0])->toBeInstanceOf(UserUnsuspended::class)
            ->and($this->events[0]->user)->toBe($user)
            ->and($this->events[0]->lifted->until->equalTo($until))->toBeTrue();
    });

    it('lifts a permanent suspension', function () {
        $user = userSuspended();

        $user->unsuspend();

        expect($user->isSuspended())->toBeFalse()
            ->and(storedRow($user)->suspended_at)->toBeNull()
            ->and($this->events)->toHaveCount(1)
            ->and($this->events[0]->lifted->isPermanent())->toBeTrue();
    });

    it('does nothing to an active user', function () {
        $user = createUser();
        $before = storedRow($user);

        $this->travel(1)->hours();

        expect($user->unsuspend())->toBe($user)
            ->and(storedRow($user))->toEqual($before)
            ->and($this->events)->toBeEmpty();
    });

    it('silently clears an expired end date', function () {
        $user = userSuspended(now()->addDay());

        $this->travel(2)->days();

        expect($user->isSuspended())->toBeFalse()
            ->and($this->events)->toBeEmpty();

        $user->unsuspend();

        expect(storedRow($user)->suspended_until)->toBeNull()
            ->and($user->suspended_until)->toBeNull()
            ->and($this->events)->toBeEmpty();
    });
});

describe('failures', function () {
    dataset('changes', [
        'suspend' => [fn (User $user) => $user->suspend()],
        'suspendUntil' => [fn (User $user) => $user->suspendUntil(now()->addWeek())],
        'suspendFor' => [fn (User $user) => $user->suspendFor(CarbonInterval::week())],
        'unsuspend' => [fn (User $user) => $user->unsuspend()],
    ]);

    it('throws and changes nothing when a model hook blocks the save', function (string $hook, Closure $change) {
        $user = userSuspended(now()->addDay());
        $before = storedRow($user);
        $attributes = $user->getAttributes();

        User::{$hook}(fn () => false);

        expect(fn () => $change($user))->toThrow(SuspensionFailed::class, 'hook blocked the save')
            ->and(storedRow($user))->toEqual($before)
            ->and($user->getAttributes())->toBe($attributes)
            ->and($user->isDirty())->toBeFalse()
            ->and($this->events)->toBeEmpty();
    })->with(['saving', 'updating'])->with('changes');

    it('throws when the user was never saved', function (Closure $change) {
        $user = new User(['name' => 'Unsaved']);

        expect(fn () => $change($user))->toThrow(SuspensionFailed::class, 'never saved or has been deleted')
            ->and($user->getAttributes())->toBe(['name' => 'Unsaved'])
            ->and($user->exists)->toBeFalse()
            ->and($this->events)->toBeEmpty();
    })->with('changes');

    it('throws when the user has been deleted', function (Closure $delete, Closure $change) {
        $user = createUser();
        $delete($user);
        $attributes = $user->getAttributes();

        expect(fn () => $change($user))->toThrow(SuspensionFailed::class, 'never saved or has been deleted')
            ->and($user->getAttributes())->toBe($attributes)
            ->and($this->events)->toBeEmpty();
    })->with([
        'through this instance' => [fn (User $user) => $user->delete()],
        'elsewhere' => [fn (User $user) => User::destroy($user->getKey())],
    ])->with('changes');
});

describe('in-memory user', function () {
    it('keeps unrelated unsaved changes unsaved', function () {
        $user = createUser();
        $user->name = 'Unsaved name';

        $user->suspend();

        expect($user->getDirty())->toBe(['name' => 'Unsaved name'])
            ->and(storedRow($user)->name)->toBe('Test User');
    });

    it('is judged by the stored state when it is outdated', function () {
        $user = userSuspended();
        storeRow($user, ['suspended_at' => null]);

        $user->suspend();

        expect(storedRow($user)->suspended_at)->not->toBeNull()
            ->and($this->events)->toHaveCount(1)
            ->and($this->events[0]->replaced)->toBeNull();
    });

    it('catches up with the stored state when there is nothing to change', function () {
        $user = createUser();
        User::find($user->getKey())->suspend();
        $this->events = [];

        $user->suspend();

        expect($user->isSuspended())->toBeTrue()
            ->and($user->isDirty())->toBeFalse()
            ->and($this->events)->toBeEmpty();
    });

    it('can be suspended when it was loaded without the suspension columns', function () {
        $user = User::select('id')->find(createUser()->getKey());

        expect($user->suspend()->isSuspended())->toBeTrue();
    });
});

describe('rows with both columns set', function () {
    beforeEach(function () {
        $this->user = createUser();

        storeRow($this->user, [
            'suspended_at' => $this->since = now()->subWeek()->toDateTimeString(),
            'suspended_until' => now()->subDay()->toDateTimeString(),
        ]);
    });

    it('are permanently suspended', function () {
        expect($this->user->fresh()->isSuspended())->toBeTrue()
            ->and(User::suspended()->count())->toBe(1);
    });

    it('are normalized silently by a permanent suspension', function () {
        $this->user->suspend();

        expect(storedRow($this->user)->suspended_at)->toBe($this->since)
            ->and(storedRow($this->user)->suspended_until)->toBeNull()
            ->and($this->events)->toBeEmpty();
    });

    it('become temporary, replacing a permanent suspension', function () {
        $this->user->suspendUntil(now()->addDay());

        expect(storedRow($this->user)->suspended_at)->toBeNull()
            ->and($this->events)->toHaveCount(1)
            ->and($this->events[0]->replaced->isPermanent())->toBeTrue();
    });

    it('are lifted as a permanent suspension', function () {
        $this->user->unsuspend();

        expect(storedRow($this->user)->suspended_at)->toBeNull()
            ->and(storedRow($this->user)->suspended_until)->toBeNull()
            ->and($this->events)->toHaveCount(1)
            ->and($this->events[0]->lifted->isPermanent())->toBeTrue();
    });
});

describe('events', function () {
    it('are dispatched only after the surrounding transaction commits', function () {
        $user = createUser();

        DB::transaction(function () use ($user) {
            $user->suspend();

            expect($this->events)->toBeEmpty();
        });

        expect($this->events)->toHaveCount(1);
    });

    it('are not dispatched when the surrounding transaction is rolled back', function () {
        $user = createUser();

        DB::beginTransaction();
        $user->suspend();
        $user->unsuspend();
        DB::rollBack();

        expect($this->events)->toBeEmpty()
            ->and($user->fresh()->isSuspended())->toBeFalse();
    });

    it('show listeners a user that already reflects the change', function () {
        $seen = null;
        Event::listen(function (UserSuspended $event) use (&$seen) {
            $seen = $event->user->isSuspended();
        });

        createUser()->suspend();

        expect($seen)->toBeTrue();
    });

    it('keep their snapshot when they are queued', function () {
        $user = userSuspended();
        $user->suspendUntil($until = now()->addDay());
        $user->unsuspend();

        [$suspended, $unsuspended] = unserialize(serialize($this->events));

        expect($suspended->user->is($user))->toBeTrue()
            ->and($suspended->suspension->until->equalTo($until))->toBeTrue()
            ->and($suspended->replaced->isPermanent())->toBeTrue()
            ->and($unsuspended->lifted->until->equalTo($until))->toBeTrue();
    });
});

it('filters users with the suspended and notSuspended scopes', function () {
    $active = createUser();
    $permanent = createUser()->suspend();
    $temporary = createUser()->suspendUntil(now()->addWeek());
    $expired = createUser()->suspendUntil(now()->addDay());

    $this->travel(2)->days();

    expect(User::suspended()->pluck('id')->all())->toBe([$permanent->id, $temporary->id])
        ->and(User::notSuspended()->pluck('id')->all())->toBe([$active->id, $expired->id]);
});
