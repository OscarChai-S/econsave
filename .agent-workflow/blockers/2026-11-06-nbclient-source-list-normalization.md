# nbclient requires normalized cell source strings

- Date: 2026-11-06.
- Context: execute only the setup, shared helper, and two changed training-report cells while preserving every unrelated Practical 02 cell.
- Exact error: `AttributeError: 'list' object has no attribute 'strip'` from `nbclient` when it evaluated `cell.source.strip()`.
- Impact: the temporary execution notebook stopped before executing any cell. The source notebook was not modified.
- Confirmed cause: raw notebook JSON stores cell sources as arrays of lines. `nbformat.from_dict()` wraps the dictionary but does not normalize those arrays into the string representation expected by `nbclient`.
- Recovery: create execution-only cells with `nbformat.v4.new_code_cell(source="".join(raw_cell["source"]))`, then copy back only the requested cells' actual outputs and execution counts after successful execution.
- Prevention: load executable notebooks through `nbformat.read()` / `nbformat.reads()`, or explicitly normalize source text when assembling cells from raw JSON. Preserve the raw source notebook separately when unchanged-cell equality matters.
- Verified outcome: constructing the four execution-only cells with string sources allowed every cell to execute successfully. Both requested percentages were printed, notebook validation passed, and every unrelated cell remained exactly equal to the original.
