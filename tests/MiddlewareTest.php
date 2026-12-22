<?php

use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function () {
    Route::get('/protected', fn () => 'ok')->middleware('not-suspended');
});

it('blocks permanently suspended users', function () {
    actingAs(createUser()->suspend());

    get('/protected')->assertForbidden();
});

it('blocks temporarily suspended users', function () {
    actingAs(createUser()->suspendUntil(now()->addDay()));

    get('/protected')->assertForbidden();
});

it('allows users whose temporary suspension has expired', function () {
    actingAs(createUser()->suspendUntil(now()->addDay()));

    $this->travel(2)->days();

    get('/protected')->assertOk();
});

it('allows active users', function () {
    actingAs(createUser());

    get('/protected')->assertOk();
});

it('fails when the user model does not use the Suspendable trait', function () {
    $this->withoutExceptionHandling();

    actingAs(new GenericUser(['id' => 1]));

    expect(fn () => get('/protected'))->toThrow(LogicException::class, GenericUser::class);
});

it('allows guests', function () {
    get('/protected')->assertOk();
});
