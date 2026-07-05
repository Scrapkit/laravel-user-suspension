<?php

use Scrapkit\UserSuspension\Tests\TestCase;
use Scrapkit\UserSuspension\Tests\TestSupport\User;

uses(TestCase::class)->in(__DIR__);

function createUser(array $attributes = []): User
{
    return User::create(array_merge([
        'name' => 'Test User',
        'email' => uniqid().'@example.com',
        'password' => 'password',
    ], $attributes));
}
