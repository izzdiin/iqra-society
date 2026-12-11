# Payment integrity release gate

Draft only. No deployment or merge.

Run php -l on changed PHP files and php tests/payment_amount_test.php. Tests have not been executed.

Integration tests with real InnoDB schema and two independent connections:
- valid paid callback, duplicate callback, late pending, mismatched amount/gateway/reference
- injected earning and enrollment SQL failures: status and all writes rollback, retry succeeds
- concurrent callbacks and concurrent purchases of same class; verify enrollment uniqueness
- historical PAID without earning/enrollment: report for manual reconciliation, never blindly replay
- verify Tripay total_amount minus fee_customer against sandbox fixtures and stored order amount
- verify Midtrans status with authenticated status API; signature alone does not bind transaction_status
- donation fallback remains incomplete: explicit gateway identity, amount, reference, atomic routing and unknown order rejection required
- wallet callbacks remain separate and unreviewed in this patch
- confirm reference_id schema, unique merchant_ref, unique seller_earnings.transaction_id and enrollment constraints
- immutable seller/commission snapshot and refund handling pending
- checkout external-create response loss and early callback reconciliation pending
- verify PHP error log outside document root; remove old callback.log via approved deployment process

No production migration or server access performed.
