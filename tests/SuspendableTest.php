<?php

use Carbon\CarbonInterval;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Scrapkit\UserSuspension\Events\UserSuspended;
use Scrapkit\UserSuspension\Events\UserUnsuspended;
use Scrapkit\UserSuspension\Tests\TestSupport\User;

afterEach(fn () => Carbon::setTestNow());

it('is not suspended by default', function () {
    expect(createUser()->isSuspended())->toBeFalse();
});

it('can be suspended permanently', function () {
    $user = createUser()->suspend();

    expect($user->isSuspended())->toBeTrue()
        ->and($user->fresh()->suspended_at)->not->toBeNull();
});

it('can be suspended until a moment in the future', function () {
    $user = createUser()->suspendUntil(now()->addDays(7));

    expect($user->isSuspended())->toBeTrue();
});

it('is no longer suspended once a temporary suspension expires', function () {
    $user = createUser()->suspendUntil(now()->addDay());

    expect($user->isSuspended())->toBeTrue();

    Carbon::setTestNow(now()->addDays(2));

    expect($user->isSuspended())->toBeFalse();
});

it('can be suspended for a period', function () {
    $user = createUser()->suspendFor(CarbonInterval::days(7));

    expect($user->isSuspended())->toBeTrue()
        ->and($user->fresh()->suspended_until->isSameDay(now()->addDays(7)))->toBeTrue();
});

it('can be unsuspended', function () {
    $user = createUser()->suspend()->suspendUntil(now()->addDay());

    $user->unsuspend();

    expect($user->isSuspended())->toBeFalse()
        ->and($user->fresh()->suspended_at)->toBeNull()
        ->and($user->fresh()->suspended_until)->toBeNull();
});

it('fires an event when suspended and unsuspended', function () {
    Event::fake([UserSuspended::class, UserUnsuspended::class]);

    $user = createUser()->suspend();
    $user->unsuspend();

    Event::assertDispatched(UserSuspended::class, fn (UserSuspended $event) => $event->user->is($user));
    Event::assertDispatched(UserUnsuspended::class, fn (UserUnsuspended $event) => $event->user->is($user));
});

it('filters users with the suspended and notSuspended scopes', function () {
    createUser(); // active
    createUser()->suspend(); // permanent
    createUser()->suspendUntil(now()->addDay()); // temporary, active
    createUser()->suspendUntil(now()->subDay()); // temporary, expired

    expect(User::suspended()->count())->toBe(2)
        ->and(User::notSuspended()->count())->toBe(2);
});
