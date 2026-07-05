<?php

use Vscoz\UserSuspension\Tests\TestCase;
use Vscoz\UserSuspension\Tests\TestSupport\User;

uses(TestCase::class)->in(__DIR__);

function createUser(array $attributes = []): User
{
    return User::create(array_merge([
        'name' => 'Test User',
        'email' => uniqid().'@example.com',
        'password' => 'password',
    ], $attributes));
}
