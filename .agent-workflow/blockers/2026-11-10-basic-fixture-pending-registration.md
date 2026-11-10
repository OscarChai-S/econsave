# Basic acceptance fixture does not activate pending registrations

- Date: 2026-11-10.
- Context and intended action: run broader basic-module regressions after changing the shared cart count to count product IDs.
- Exact failure: `AssertionError [ERR_ASSERTION]: member cannot view administrator member details` in `scripts/verify-basic-modules.mjs`.
- Impact: 14 checks passed before the suite stopped, before the changed cart assertion was reached.
- Cause and evidence: the fixture registers a customer and directly sets `email_verified_at`, but does not change the customer's pending status. The current authentication controller routes pending customers to registration verification instead of creating an authenticated shopping session. The later authorization check therefore cannot observe the expected authenticated-customer HTTP 403.
- Troubleshooting: inspected the registration fixture and the pending-customer branch in `app/controllers/auth.php`. Additional registration-verification changes appeared in the shared checkout during this task; they were preserved.
- Workaround and remaining limitation: all 27 isolated cart-persistence checks passed using active fixture customers. The broader account fixture requires an update as part of the registration-verification work; it was not changed for this cart-count task.
- Prevention: activate customer fixtures through the supported verification flow, or explicitly prepare both verification time and active status when the test is unrelated to registration.

## Signup verification recovery

- Updated both customer-registration fixtures in the basic/account suite to extract the signup link from loopback SMTP capture and confirm it through the real HTTP flow before logging in.
- The full basic/account suite then passed all 211 checks, including member authorization, customer purchasing, internal provisioning and recovery. No installed application data or external mailbox was used.
