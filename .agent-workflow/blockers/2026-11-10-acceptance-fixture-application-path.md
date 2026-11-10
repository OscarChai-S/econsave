# Acceptance fixture mount differs from the pulled application path

- Date: 2026-11-10.
- Context and intended action: rerun isolated acceptance suites before creating a PR from the pending customer and guest-vendor features.
- Exact failure: `verify-favorites.mjs` failed `non-JavaScript posts use a safe redirect and out-of-stock products can be favorites` at its strict redirect URL comparison.
- Evidence: the customer-feature, vendor-application, and cart suites passed 78, 39, and 22 checks respectively. The Favorites fixture mounts its PHP router at `/econsave`, while the pulled `origin/main` configuration defines `BASE_URL` with `/web-based/econsave`. The application redirect correctly uses its configured prefix, but the fixture expects its different prefix.
- Impact: the Favorites run stops at the redirect assertion; the sequential verification command does not reach the basic-module or stylesheet checks.
- Confirmed cause: the upstream deployment-prefix change was preserved during the pull, while the existing test fixtures retained their earlier mount. This is an integration mismatch in the fixture setup rather than evidence of an unsafe external redirect.
- Recovery approach: align acceptance-router mounts and expected URLs with the pulled application configuration, preserve the deployment prefix, and rerun affected suites. Do not weaken the strict safe-redirect assertion.
- Verified outcome: aligned all five isolated servers with `/web-based/econsave`. The strict Favorites redirect assertion passed, and the complete runs passed 41 Favorites, 209 basic/account, 78 customer-feature, 39 vendor-application, and 22 cart checks: 389 total. All 19 stylesheet checks also passed. The basic suite needed a separate update to its historical missing-logo expectation, recorded in `2026-11-03-missing-logo-zero-width-home-link.md`.
- Prevention: keep fixture routing and the configured application mount synchronized when deployment prefixes change, and rerun strict redirect checks after pulling configuration updates.

## Recurrence: unique cart count verification

- Date: 2026-11-10.
- Exact failure: `verify-favorites.mjs` again stopped at `non-JavaScript posts use a safe redirect and out-of-stock products can be favorites`, before reaching the changed cart assertions.
- Current evidence: the local configuration defines `BASE_URL` with `/econsave`, while the Favorites fixture still mounts `/web-based/econsave`. The mismatch is now the reverse of the earlier incident.
- Impact: 20 Favorites checks passed, but the entire suite could not complete. All 27 isolated cart-persistence checks passed independently, including unique counts, quantities, totals, merging and checkout.
- Workaround and remaining limitation: retain the focused cart verification and report the broader fixture failure. Deployment-prefix changes are outside this cart-count task; no application configuration was modified.
- Prevention: derive test mounting and expected redirect URLs from the active application prefix rather than hardcoding a historical deployment path.

## Recurrence: delivery time removal

- Date: 2026-11-10.
- Context: verify checkout without a delivery time in the Favorites regression harness.
- Exact failure: after 20 passing checks, the suite stopped at `non-JavaScript posts use a safe redirect and out-of-stock products can be favorites`, before reaching checkout.
- Confirmed cause: the Favorites fixture still mounts `/web-based/econsave`; the active application's `BASE_URL` uses `/econsave`. The mismatched mount and assertion predate the delivery time removal.
- Recovery: use the previously validated memory-only harness adjustment to match the active application prefix, keeping unrelated routing and configuration unchanged.
- Independent evidence: all 27 cart-persistence checks passed, including date-only checkout and transactional rollback. The basic harness also passed the new date validation, checkout continuation and saved date assertions.
- Verified result: all 41 Favorites checks passed with the memory-only prefix adjustment, including checkout without a delivery time. The basic harness completed all 253 checks successfully.
- Prevention: derive the Favorites fixture mount from the active PHP configuration when that harness's routing is maintained.

## Signup verification resolution

- The signup verification work confirmed the same mismatch in the customer-feature and basic/account harnesses.
- Recovery: both harnesses now read the application path from `BASE_URL` in the active PHP configuration, validate it, and use it for their temporary router and canonical test URL.
- Strict login-return assertions compare complete URLs, so an incorrectly duplicated deployment prefix remains detectable.

## Recurrence: product-card Save labels

- Date: 2026-11-10.
- Context: validate moving product-card favorites to text-only Save/Saved controls.
- Exact failure: the Favorites suite passed its seven JavaScript state checks and thirteen HTTP/schema checks, then stopped at `non-JavaScript posts use a safe redirect and out-of-stock products can be favorites`.
- Confirmed cause: this harness still mounts `/web-based/econsave`, while the active application configuration mounts `/econsave`. Neither path was changed by the card-label work.
- Recovery: rerun a memory-only copy of the harness with its mount matching the active configuration; preserve the repository's unrelated routing and configuration changes.
- Verified result: all 41 Favorites checks passed with the memory-only mount adjustment, including Save/Saved state updates, failed-request recovery, rendered saved labels, account persistence, and unchanged cart hearts.
- Prevention: reuse the active-prefix discovery already introduced in the other acceptance harnesses when the Favorites fixture is maintained.

## Recurrence: new pull request validation

- Date: 2026-11-10.
- Context: validate the existing workspace changes before opening a new pull request.
- Failure: the unmodified Favorites command again stopped after 20 passing checks at `non-JavaScript posts use a safe redirect and out-of-stock products can be favorites`.
- Cause: its fixture still hardcodes `/web-based/econsave`, while the configured application path is `/econsave`.
- Recovery and result: read the active path through PHP and replace only the fixture prefix in a memory-only copy of the harness, preserving its repository-relative resource resolution. All 41 Favorites checks then passed; no application configuration, repository test source, or assertion was changed.
- Independent validation: the unmodified basic/account, customer-feature, and cart-persistence suites passed 253, 87, and 27 checks respectively. The vendor-application suite encountered a separate stale-copy assertion recorded in its own incident note.
- Remaining limitation: running the repository's Favorites command directly still requires synchronizing its fixture path with the active configuration.
