# Listed-issue regression checks expose existing behavior

- Date: 2026-11-06.
- Context: implement the navigation, validation, cart, checkout, role, inventory and vendor-attribution fixes requested after the implementation audit.
- Intended action: run the expanded isolated HTTP acceptance harness before changing the implementation.
- Exact first failure: `AssertionError [ERR_ASSERTION]: vendor cannot access customer purchasing: /cart GET`.
- Impact: the harness deliberately stopped at the first new regression assertion, confirming that the existing application did not enforce the required purchasing restriction.
- Confirmed cause: cart handlers had no role guard, and checkout checked authentication without checking the purchasing role.
- Prior evidence: the earlier disposable audit also completed vendor/staff orders and published an administrator-created listing attributed to a vendor.
- Recovery in progress: add shared purchasing guards, role-aware navigation/actions, strict quantity validation, bounded stock adjustments and listing-ownership checks, then rerun the same harness.
- Prevention: keep these exact HTTP regressions in the existing acceptance command; a passing general customer checkout test does not demonstrate negative role permissions.
- The failure is an expected pre-fix regression result, not an environment or test-infrastructure failure. Harness cleanup completed.

## Verified resolution

- Implemented the purchasing guards, vendor ownership restrictions, explicit stock adjustments, strict cart quantities, navigation, validation guidance and normal-scrolling checkout summary.
- Final command: `node econsave/scripts/verify-basic-modules.mjs`.
- Final result: all 135 isolated HTTP/database checks passed, including the original customer flows and the new negative permission, tampering, malformed quantity, atomic validation, inventory boundary and CSRF cases.
- JavaScript syntax checks and PHP syntax checks for all 76 current PHP files passed.
- Browser verification confirmed actionable email errors, wheel autosave, decimal rejection, non-sticky checkout at desktop/phone widths, staff-only navigation and stock increasing from 20 to 23 when adding 3.
- Installed Apache login smoke check returned HTTP 200 with the visible brand fallback, email example and back navigation.
- Disposable verification databases, temporary server, sessions and tracked uploads were cleaned up; the temporary browser viewport was reset.
