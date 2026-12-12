# Donation and wallet gate

Draft only. Existing Midtrans donations with NULL payment_type require evidence-based classification before deployment. Do not bulk assign unknown rows. Verify payment_type schema and all writers; new Midtrans donations use midtrans, Tripay uses tripay.

Legacy payment_callback_* URLs delegate to verified handlers. Previous code could credit any purchase as wallet balance. No verified wallet creation flow or wallet transaction type was found in the inspected files; wallet credit is intentionally not enabled in this draft. Before release, inventory production wallet orders read-only, design explicit type and unique credit ledger, reconcile prior credits, and test replay. Never deploy this patch if active wallet top-ups would be stranded.

Donation reference binding for Tripay remains pending: creation endpoint does not persist reference. Cross-table reference collisions and concurrent creation need a global order registry. Unknown orders now fail rather than acknowledge success. Midtrans status API must be tested against sandbox, including timeout, capture, refund, and status mismatch. No external calls or runtime tests executed here.
