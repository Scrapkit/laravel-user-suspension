# Upgrade guide

## From 1.0 to 2.0

Upgrading is only a code change: the columns and the configuration are the same, and no data migration is needed. Users with both columns set stay permanently suspended, and their row is tidied up at their next suspension change.

The methods of the `Suspendable` trait keep their names, parameters and chainable return value. What they do changed as follows.

### The latest call wins

A user now has at most one suspension. In 1.0, `suspendUntil()` and `suspendFor()` left a permanently suspended user permanently suspended. They now replace the permanent suspension, **so the user regains access when the new one ends**. If you don't want that, check for a permanent suspension first:

```php
if ($user->suspended_at === null) {
    $user->suspendUntil($date);
}
```

Calling `suspend()` on a permanently suspended user keeps the original `suspended_at` instead of moving it to now.

### End dates must be in the future

`suspendUntil()` and `suspendFor()` throw an `InvalidArgumentException` when the suspension would not end in the future. If you used a past date to end a suspension, call `unsuspend()`. If your tests used one to create an expired suspension, suspend until a future date and move the clock:

```php
$user->suspendUntil(now()->addDay());

$this->travel(2)->days();
```

An end date in another timezone is now stored as the same moment. In 1.0 its wall-clock time was stored as if it were in the application's timezone. Remove any conversion that shifted the date to make up for this.

### Failed changes throw

Every call throws a `Scrapkit\UserSuspension\Exceptions\SuspensionFailed` when a `saving` or `updating` hook blocks the save, or when the user was never saved or has been deleted. In 1.0 a blocked save went unnoticed, and suspending an unsaved user created it. Save new users before you suspend them.

### Only the suspension is saved

Other unsaved changes on the user are no longer saved along with the suspension. Call `save()` yourself if you relied on it.

Model hooks still run, but receive a freshly loaded instance of the user rather than the one you called the method on. They don't run when there is nothing to change.

### Events report changes, not calls

`UserSuspended` and `UserUnsuspended` are dispatched only when a suspension changed. For example, unsuspending an active user, or a user whose suspension has expired, no longer dispatches `UserUnsuspended`.

They are dispatched after the database transaction commits, and not at all if it is rolled back. A listener can therefore no longer undo the change by throwing inside your transaction.

The `user` property is unchanged. If you create these events yourself, for example in tests, pass the new constructor arguments:

```php
new UserSuspended($user, new Suspension($until), $replaced);
new UserUnsuspended($user, new Suspension);
```

### The middleware requires the trait

The `not-suspended` middleware throws a `LogicException` when the authenticated user's model does not use the `Suspendable` trait. In 1.0 it let such users through, so the route looked protected but was not. Add the trait to every model that can reach these routes, including those of other guards, or remove the middleware from the routes that don't need it.
