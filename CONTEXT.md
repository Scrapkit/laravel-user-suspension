# Laravel User Suspension

Blocking user accounts, permanently or until a date, and telling the host app when that changes.

## Language

**Suspension**:
The state of a user being blocked. A user has at most one, and suspending an already suspended user replaces it.

**Permanent suspension**:
A suspension with no end date, which lasts until it is lifted.

**Temporary suspension**:
A suspension with an end date that was in the future when it was imposed.

**Expired suspension**:
A temporary suspension whose end date has passed. The user is no longer suspended.

**Lift**:
To end a suspension deliberately before it expires. A suspension that expires has not been lifted.

**Transition**:
A change to a user's suspension. Asking for the state a user is already in is not a transition, and neither is expiry.
