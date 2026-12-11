# P0 regression gate (not executed)

Base: PR #5. Do not deploy or merge until reviewed and tested on isolated staging.

## OAuth
- Existing matching subject logs in; conflicting subject with matching email is rejected.
- Unlinked privileged account is rejected; existing linked privileged account still logs in.
- Two simultaneous linking requests cannot both succeed; verify unique google_id constraint.

## Withdrawals (InnoDB, two independent connections)
- Concurrent approve/approve on same requested ID: exactly one succeeds and earnings consumed once.
- Concurrent approve/reject: exactly one transition; rejected request consumes no earnings.
- Concurrent paid/paid: exactly one succeeds.
- Insufficient balance or SQL error rolls back all changes.
- Partial split with unique transaction_id must roll back; do not drop unique index. Allocation redesign pending.

## Remaining blockers
Password reset, callback state machine and atomic fulfillment, gateway credentials, deployment permissions, session/cache tests, automated integration tests. No production changes authorized.

Rollback: revert branch commits before deployment; no schema changes in this patch.
