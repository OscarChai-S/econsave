# Review acceptance fixture used a guarded transition

- Date: 2026-11-03
- Status: resolved in the temporary verification setup
- Context: verify that staff can read the new supplier facts before approving a listing.

## Symptom and impact

The fixture setup reported success, but the next assertion failed: `Staff can inspect supplier facts before approval`. Cleanup ran and removed the temporary accounts, product and order. Existing records were unaffected.

## Cause and troubleshooting

The fixture tried to queue a live test product using `product_set_review()`. That function intentionally updates only products already in `pending` status. A successfully executed update returns true even when no rows match, so the temporary product remained live and did not appear in the review queue.

## Recovery and prevention

Use an explicit status update scoped to the temporary product ID to prepare the pending fixture, and assert that exactly one row changed. Keep the application's guarded review transition intact. When preparing acceptance fixtures, check affected rows or read back the state instead of treating SQL execution success as evidence that a state transition occurred.

The corrected run passed staff fact visibility and the complete isolated acceptance sequence, including fixture cleanup.
