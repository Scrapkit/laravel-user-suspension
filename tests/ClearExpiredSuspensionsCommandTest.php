<?php

use function Pest\Laravel\artisan;

it('clears only expired temporary suspensions', function () {
    $expired = createUser()->suspendUntil(now()->addHour());
    $active = createUser()->suspendUntil(now()->addDay());
    $permanent = createUser()->suspend();

    $this->travel(2)->hours();

    artisan('suspend:clear')
        ->expectsOutputToContain('Cleared 1 expired suspension(s).')
        ->assertSuccessful();

    expect($expired->fresh()->suspended_until)->toBeNull()
        ->and($active->fresh()->suspended_until)->not->toBeNull()
        ->and($permanent->fresh()->suspended_at)->not->toBeNull();
});
