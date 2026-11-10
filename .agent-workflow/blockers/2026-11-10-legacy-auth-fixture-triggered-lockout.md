# Legacy authentication test reused an intentionally blocked unknown name

- Context: run existing account regressions with the new three-failure temporary blocking policy.
- Symptom: `AssertionError: admin email denial uses generic authentication feedback`.
- Cause: three independent privileged-email denial cases each submitted the same `missing-user` name afterward. Its third failure correctly returned the new generic five-minute retry message instead of the previous ordinary failure message.
- Recovery: give each independent role's unknown-name feedback test a distinct fixture identifier. The focused feature suite separately verifies three repeated failures, username/email equivalence, expiry, correct-password blocking and unknown-identifier parity.
- Prevention: isolate authentication fixture identities unless the test explicitly exercises accumulating failures. Do not disable lockout to preserve an obsolete assertion.
