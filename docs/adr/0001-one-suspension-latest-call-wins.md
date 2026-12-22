# One suspension per user, latest call wins

A user has at most one suspension, and each call states what it should now be. The latest call wins, even over a permanent suspension: suspending a permanently suspended user until a date makes the suspension temporary.

In 1.0 the two kinds were stored side by side. Temporarily suspending a permanently suspended user announced a suspension but left the user permanently suspended, so the call and its event claimed something that had not happened. With a single suspension, a user's state can be explained in one sentence, and a moderator can reduce a permanent suspension without lifting it first.

## Considered Options

- **Keep both suspensions, with the permanent one prevailing.** Rejected: a temporary suspension would have no visible effect while the permanent one lasts, and events would have to explain how the two combine.
- **Refuse or ignore a temporary suspension on a permanently suspended user.** Rejected: reducing a suspension would take two calls, and lifting it first would announce the end of a suspension that is only being shortened.

## Consequences

A call that sets an end date can let a permanently suspended user back in when that date passes. A host app that must prevent this has to check for a permanent suspension before the call.

The two columns remain, so upgrading needs no data migration. A row with both set is read as permanent, so that upgrading lets nobody back in, and is normalized the next time its suspension is set or lifted.
