# Suspend user accounts permanently or temporarily in Laravel

[![Latest Version on Packagist](https://img.shields.io/packagist/v/scrapkit/laravel-user-suspension.svg?style=flat-square)](https://packagist.org/packages/scrapkit/laravel-user-suspension)
[![GitHub Tests Action Status](https://github.com/scrapkit/laravel-user-suspension/actions/workflows/run-tests.yml/badge.svg)](https://github.com/scrapkit/laravel-user-suspension/actions?query=workflow%3Arun-tests+branch%3Amain)
[![Total Downloads](https://img.shields.io/packagist/dt/scrapkit/laravel-user-suspension.svg?style=flat-square)](https://packagist.org/packages/scrapkit/laravel-user-suspension)

Suspend user accounts permanently or temporarily. Ships with a `Suspendable` trait for your `User` model, a `not-suspended` route middleware, suspension events, and a `suspend:clear` command that clears expired temporary suspensions.

```php
$user->suspend();                          // permanent
$user->suspendUntil(now()->addDays(7));    // temporary
$user->suspendFor(CarbonInterval::week()); // temporary, relative
$user->unsuspend();

$user->isSuspended(); // true / false
```

## Installation

You can install the package via composer:

```bash
composer require scrapkit/laravel-user-suspension
```

Publish and run the migration, which adds the nullable `suspended_at` and `suspended_until` columns to your `users` table:

```bash
php artisan vendor:publish --tag="laravel-user-suspension-migrations"
php artisan migrate
```

Optionally publish the config file:

```bash
php artisan vendor:publish --tag="laravel-user-suspension-config"
```

This is the contents of the published config file:

```php
return [

    // Model used by the suspend:clear command
    'model' => 'App\\Models\\User',

    // Table the migration adds the suspension columns to
    'table' => 'users',

    // Column names used to store suspensions
    'columns' => [
        'suspended_at' => 'suspended_at',
        'suspended_until' => 'suspended_until',
    ],

    // Response of the not-suspended middleware for suspended users
    'middleware' => [
        'status' => 403,
        'message' => 'Your account has been suspended.',
    ],

];
```

## Usage

Add the `Suspendable` trait to your `User` model:

```php
use Scrapkit\UserSuspension\Concerns\Suspendable;

class User extends Authenticatable
{
    use Suspendable;
}
```

### Suspending and unsuspending

```php
// Permanent suspension: sets suspended_at to now
$user->suspend();

// Temporary suspension: sets suspended_until
$user->suspendUntil(now()->addDays(7));
$user->suspendFor(CarbonInterval::days(7));

// Lift any suspension, permanent or temporary
$user->unsuspend();
```

A user has at most one suspension, and each call states what it should now be. The latest call wins, even over a permanent suspension:

| Call | Active user | Temporary suspension | Permanent suspension |
|---|---|---|---|
| `suspend()` | becomes permanent | becomes permanent | no effect, keeps its original date |
| `suspendUntil()` / `suspendFor()` | becomes temporary | gets the new end date; no effect if it is the same | becomes temporary |
| `unsuspend()` | no effect | lifted | lifted |

`isSuspended()` returns `true` when `suspended_at` is set, or when `suspended_until` is in the future. An expired temporary suspension counts as no suspension, with no cleanup required for correctness.

Changes are decided against the stored row, which is locked meanwhile, and only the suspension columns are written. Other unsaved changes on your instance stay unsaved. Model hooks such as `saving` and `updating` receive a freshly loaded instance of the user, not yours.

### When a change fails

- `suspendUntil()` and `suspendFor()` throw an `InvalidArgumentException` when the suspension would not end in the future.
- Every call throws a `Scrapkit\UserSuspension\Exceptions\SuspensionFailed` when a model hook blocks the save, or when the user was never saved or has been deleted.

In both cases your instance and the stored row are left as they were, and no event is dispatched.

### Query scopes

```php
User::suspended()->get();
User::notSuspended()->get();
```

### Middleware

Protect routes with the `not-suspended` middleware alias. Suspended users get a `403` response (status and message are configurable):

```php
Route::middleware(['auth', 'not-suspended'])->group(function () {
    // ...
});
```

Guests pass through, so combine it with `auth` as above. If the authenticated user's model does not use the `Suspendable` trait, the middleware throws a `LogicException` instead of leaving the route unprotected.

### Events

Events are dispatched only when a suspension actually changed, and only after the database transaction commits:

| Event in `Scrapkit\UserSuspension\Events` | Properties |
|---|---|
| `UserSuspended` | `user`, `suspension`, and `replaced`: the suspension it replaced, or `null` |
| `UserUnsuspended` | `user`, and `lifted`: the suspension that was lifted |

`suspension`, `replaced` and `lifted` are immutable `Scrapkit\UserSuspension\Suspension` snapshots, so later changes don't alter what a queued listener sees:

```php
use Scrapkit\UserSuspension\Events\UserSuspended;

Event::listen(function (UserSuspended $event) {
    $event->suspension->isPermanent(); // true / false
    $event->suspension->until;         // CarbonImmutable, or null when permanent
    $event->replaced;                  // null for a new suspension
});
```

No event is dispatched when a temporary suspension merely expires.

### Clearing expired suspensions

Expired temporary suspensions are ignored by `isSuspended()`, but you can null out stale `suspended_until` values with:

```bash
php artisan suspend:clear
```

Schedule it in `routes/console.php` to keep the table tidy:

```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('suspend:clear')->hourly();
```

## Testing

```bash
composer test
```

## Upgrading

Please see [UPGRADING](https://github.com/scrapkit/laravel-user-suspension/blob/main/UPGRADING.md) when you upgrade from 1.0.

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Credits

- [Vincenzo Scozzari](https://github.com/Scoz9)
- Based on the approach described in [Implementing Account Suspension in Laravel](https://laravel-news.com/implementing-account-suspension-in-laravel) on Laravel News
- Scaffolded with [spatie/package-skeleton-laravel](https://github.com/spatie/package-skeleton-laravel)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
