# An empty cart does not render a CSRF form field

- Date: 2026-11-06.
- Context and intended action: run supplemental issue checks alongside the existing isolated HTTP acceptance harness, using a fresh guest client to submit fractional cart quantities.
- Exact symptom: the add-to-cart response was `Invalid request. Go back, refresh the page and try again.`; parsing it as JSON raised `SyntaxError: Unexpected token 'I'`.
- Impact: the supplemental run stopped after successfully verifying vendor/staff purchases and administrator vendor attribution. Its `finally` cleanup still ran; the remaining decimal/inventory checks needed a corrected fixture.
- Confirmed cause: the fresh client loaded an empty `/cart`, which contains no hidden CSRF field. The harness client extracts its token from rendered form fields, so the subsequent POST supplied an empty token and correctly failed CSRF verification.
- Troubleshooting: inspection of the empty-cart template and the harness token extraction confirmed the mismatch.
- Workaround: load `/auth/login` or a product form before sending the guest POST, and assert response status/content type before parsing JSON.
- Prevention: initialize synthetic HTTP clients from a page that actually renders a CSRF-protected form. A successful GET alone does not guarantee that the harness extracted a token.
- Related output limitation: importing the instrumented harness through a data URL made Node include its entire encoded module in the uncaught stack trace, exceeding the tool output budget. Catch import errors and print a bounded message; do not dump a data-URL stack.

## Verified recovery

- Loading `/auth/login` initialized the guest CSRF token successfully.
- The corrected run completed all 64 existing basic-module acceptance checks and the supplemental permission, decimal-quantity and inventory observations.
- Direct cart requests accepted `1.5` as `1` and `2.5` as `2`; these are application validation findings, separate from the fixture error.
- Staff stock validation rejected a decimal. Submitting a stock value of `3` replaced the existing `18` with `3`, confirming absolute assignment.
- The existing harness cleanup completed without errors. It removed its disposable databases, tracked uploads, temporary PHP server and temporary session files.

## Recurrence: empty Favorites after logout

- Date: 2026-11-06.
- Context: verify that a guest favorite merges idempotently into an existing customer list.
- Symptom: `Client.favorite` received HTTP 403 with `Invalid request. Go back, refresh the page and try again.` after logout and an empty Favorites GET.
- Cause: logout creates a new session, while the empty Favorites page has no protected product form from which the harness can extract the new CSRF token. The harness retained the prior session's token.
- Recovery: load the product detail page before the synthetic favorite POST, matching the actual user flow.
- Prevention: initialize each new guest session from a page containing the form being submitted; do not assume an empty listing exposes a CSRF field.

## Recurrence: revised account guest-draft regression

- Date: 2026-11-06.
- Context: verify that guest carts survive privileged login and mandatory customer password change.
- Symptom: JSON parsing raised `SyntaxError: Unexpected token 'I', "Invalid re"... is not valid JSON` after the synthetic cart request returned the normal CSRF rejection.
- Cause: the new guest fixture initialized from an empty cart with no form token, so its initial add was rejected and no draft existed to restore. The test initially checked privileged database isolation without asserting that the guest add succeeded.
- Recovery: initialize both guest fixtures from `/auth/login`, assert successful add responses, and assert HTTP status/content type before parsing the restored-cart JSON.
- Prevention: assert fixture establishment before testing preservation. This failure does not justify weakening application CSRF checks.

### Verified recurrence recovery

- Both guest-draft fixtures now obtain their CSRF token from the login form and assert successful cart additions before testing preservation.
- The complete basic-module run passed all 209 checks, including privileged-login isolation, temporary-customer password-change preservation and direct-reset replay protection. The separate cart and Favorites suites passed 22 and 41 checks.
- The runs cleaned up their disposable fixtures, and the final read-only database probe found no remaining acceptance databases.
