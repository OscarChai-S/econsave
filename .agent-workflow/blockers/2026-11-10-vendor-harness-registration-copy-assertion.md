# Vendor acceptance harness expects removed registration copy

- Date: 2026-11-10.
- Context and intended action: run the existing vendor-application acceptance suite while preparing a pull request for the current workspace changes.
- Command: `node scripts/verify-vendor-applications.mjs`.
- Exact failure: `AssertionError [ERR_ASSERTION]: login and customer registration link to the public vendor page`, at the assertion near line 164.
- Impact: five migration and guest-application checks passed, but the suite stopped before its remaining submission, privacy, and provisioning checks.
- Confirmed cause: the assertion requires the registration response to contain the exact phrase `without creating a customer account`. The existing authentication-page cleanup removed that explanatory paragraph. The shared authentication page still contains the public `/vendor/apply` link and the `Become a vendor` label.
- Investigation: inspected the failing assertion and the current authentication template. The suite also retains the historical `/web-based/econsave` fixture mount, which can produce the separately documented application-path mismatch after this assertion.
- Recovery and remaining limitation: preserve the existing requested source changes and report the vendor suite as incomplete in the pull request validation results. Do not treat the passing checks from other suites as validation of the unexecuted vendor cases.
- Prevention: when maintaining this harness, assert the destination and accessibility of the vendor link instead of unrelated explanatory wording, and derive its temporary router mount from the active PHP configuration as the basic/account and customer-feature suites already do.
