# Favorites harness assumed every role could shop

- Date: 2026-11-06.
- Context: verify that staff accounts cannot access or mutate customer Favorites.
- Symptom: the synthetic client's login helper asserted HTTP 200 from `/favorites` after authenticating staff, but received the expected HTTP 403.
- Impact: the run stopped before its explicit non-shopping-role checks; application access control worked correctly.
- Cause: the shared login helper used a customer-only page to complete the post-login request for every role.
- Recovery: complete login on `/account`, which is available to authenticated roles and still restores customer favorites before routing.
- Prevention: keep authentication helpers role-neutral; assert role-specific landing and access behavior in the relevant test cases.
