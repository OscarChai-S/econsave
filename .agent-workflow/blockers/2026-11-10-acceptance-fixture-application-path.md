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
