# Use the bundled Python for PDF verification dependencies

- Date: 2026-11-10.
- Context and intended action: run `econsave/scripts/verify-order-documents.py` on generated synthetic confirmations before publishing a PR.
- Observable limitation: `importlib.util.find_spec('pypdf')` returned no specification in the default Python interpreter.
- Impact: that interpreter cannot execute the existing PDF verifier without another dependency source.
- Cause: installed Python runtimes have different package sets; the default system interpreter does not include pypdf.
- Recovery: locate the configured bundled Python through `load_workspace_dependencies`, then invoke the existing verifier with that executable. No package installation or global environment modification is needed.
- Verified outcome: the bundled interpreter passed the one-page snapshot confirmation and four-page order checks, including repeated table headings, the final item, historical descriptions, unpaid wording, and saved totals.
- Prevention: probe dependencies with the interpreter intended for execution, and prefer the bundled artifact runtime for pypdf-based checks when the default interpreter lacks the module.
