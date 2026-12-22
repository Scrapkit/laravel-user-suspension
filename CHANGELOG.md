# Changelog

All notable changes to `laravel-user-suspension` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.0.0] - 2026-12-22

Every suspension change is one honest transition. To upgrade from 1.0, see the
[upgrade guide](https://github.com/scrapkit/laravel-user-suspension/blob/main/UPGRADING.md).

### Added

- `Suspension`, an immutable snapshot with the end date (`until`, `null` when
  permanent) and `isPermanent()`.
- `UserSuspended` carries the current `suspension` and the one it `replaced`, if
  any. `UserUnsuspended` carries the suspension that was `lifted`.
- `SuspensionFailed`, thrown when a model hook blocks the save, or when the user
  was never saved or has been deleted.

### Changed

- **Breaking:** a user has at most one suspension and the latest call wins, so
  `suspendUntil()` and `suspendFor()` turn a permanent suspension into a
  temporary one.
- **Breaking:** events are dispatched only when a suspension changed, and only
  after the database transaction commits.
- **Breaking:** `suspendUntil()` and `suspendFor()` throw an
  `InvalidArgumentException` when the suspension would not end in the future.
- **Breaking:** changes are decided against the stored, locked row and write only
  the suspension columns. Other unsaved changes on the user are no longer saved,
  and model hooks receive a freshly loaded instance.
- **Breaking:** the `not-suspended` middleware throws a `LogicException` when the
  authenticated user's model does not use the `Suspendable` trait, instead of
  letting the user through.
- Suspending a permanently suspended user keeps the original `suspended_at`.

### Fixed

- An end date in another timezone is stored as the same moment, instead of
  keeping its wall-clock time in the application's timezone.

## [1.0.0] - 2026-07-05

Initial release. Permanent and temporary user suspension for Laravel.

### Added

- `Suspendable` trait for the User model: `suspend()`, `suspendUntil()`,
  `suspendFor()`, `unsuspend()` and `isSuspended()`, plus the `suspended()` and
  `notSuspended()` query scopes. `suspended_at` marks a permanent suspension,
  `suspended_until` a temporary one; both column names are configurable.
- `not-suspended` middleware alias (`EnsureUserIsNotSuspended`), which rejects
  suspended users with a configurable status and message (403 by default).
- `UserSuspended` and `UserUnsuspended` events.
- `suspend:clear` command, which clears temporary suspensions that have expired.
- Publishable migration `add_suspension_columns_to_users_table` and config file
  `user-suspension.php` (`model`, `table`, `columns`, `middleware`).
