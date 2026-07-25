# Changelog

All notable changes to `laravel-user-suspension` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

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
