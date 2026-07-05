# Suspend user accounts permanently or temporarily in Laravel

[![Latest Version on Packagist](https://img.shields.io/packagist/v/scrapkit/laravel-user-suspension.svg?style=flat-square)](https://packagist.org/packages/scrapkit/laravel-user-suspension)
[![GitHub Tests Action Status](https://github.com/scrapkit/laravel-user-suspension/actions/workflows/run-tests.yml/badge.svg)](https://github.com/scrapkit/laravel-user-suspension/actions?query=workflow%3Arun-tests+branch%3Amain)
[![Total Downloads](https://img.shields.io/packagist/dt/scrapkit/laravel-user-suspension.svg?style=flat-square)](https://packagist.org/packages/scrapkit/laravel-user-suspension)

Suspend user accounts permanently or temporarily. Ships with a `Suspendable` trait for your `User` model, a `not-suspended` route middleware, suspension events, and a `suspend:clear` command that lifts expired temporary suspensions.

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

// Lift any suspension (clears both columns)
$user->unsuspend();
```

`isSuspended()` returns `true` when `suspended_at` is set, or when `suspended_until` is in the future. An expired temporary suspension is automatically considered lifted — no cleanup required for correctness.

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

### Events

`Scrapkit\UserSuspension\Events\UserSuspended` and `Scrapkit\UserSuspension\Events\UserUnsuspended` are dispatched with the affected user, so you can listen to them to e.g. log out or notify the user.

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

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Credits

- [Vincenzo Scozzari](https://github.com/Scoz9)
- Based on the approach described in [Implementing Account Suspension in Laravel](https://laravel-news.com/implementing-account-suspension-in-laravel) on Laravel News
- Scaffolded with [spatie/package-skeleton-laravel](https://github.com/spatie/package-skeleton-laravel)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
