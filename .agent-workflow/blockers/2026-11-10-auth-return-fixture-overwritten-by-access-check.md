# Authentication return fixture overwritten by an access check

- Date: 2026-11-10.
- Context: test that completing signup retains the intended checkout destination.
- Exact failure: `AssertionError [ERR_ASSERTION]: completed signup logs in and preserves the requested destination`.
- Cause: after requesting checkout anonymously, the same test client requested the administrator-only outbox while still anonymous. `require_login()` correctly replaced `auth_next` with the most recently requested protected route.
- Impact: the fixture expected an earlier destination rather than the currently requested route; signup activation and replay checks had already passed.
- Recovery: request checkout again immediately before testing the subsequent login and compare the full expected URL. Also aligned the test router with the current application mount using the existing mount incident's guidance.
- Prevention: isolate anonymous access-control checks into their own client, or explicitly establish the intended protected destination immediately before asserting post-login navigation.
