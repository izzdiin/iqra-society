# Checkout reconciliation gate

Draft, staging only. Apply gateway_creation_attempts migration before testing.

Read-only queue:
SELECT order_ref,gateway,order_kind,state,created_at,updated_at
FROM gateway_creation_attempts
WHERE state='uncertain' OR (state='creating' AND updated_at < NOW() - INTERVAL 5 MINUTE)
ORDER BY updated_at;

Do not delete, retry create, or reset claims automatically. Verify gateway order/reference via authenticated API or merchant dashboard, match amount and order identity, then use reviewed reconciliation procedure. No write-side reconciliation tool is implemented yet.

Required tests: two simultaneous claims, process kill before/after gateway call, response loss, DB failure after remote success, callback before reference persistence, repeated callback, existing reference detail timeout, donation reference mismatch. Verify mysqli connection does not use CLIENT_FOUND_ROWS; duplicate claim must return false. Verify Midtrans snap_token nullable, merchant_ref length and unique constraints, and all tables InnoDB.

Remaining: client idempotency key across new checkout requests, donation access token/CSRF, recovery of existing donation invoice details, legacy reference backfill, global registry across all order creation paths, immutable seller/commission snapshot, verified wallet flow. Existing Tripay donations without registry reference must be reconciled before release. Midtrans donation creation not yet registered. No runtime or sandbox tests executed.
