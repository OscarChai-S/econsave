# Migration regression fixture retained columns from a later migration

- Context: run the existing basic/account regression harness after adding migration 011.
- Symptom: `AssertionError [ERR_ASSERTION]: account migrations match fresh users structure`.
- Cause: the generated pre-010 fixture removed account-system columns but retained the new verification column and tables. Migration 010 therefore placed its contact column in a different order from the actual 010→011 sequence, producing a misleading schema-parity failure.
- Recovery: strip migration-011 structures when constructing the predecessor fixture, then apply 010, 011 and the separately implemented 012 in sequence before comparison.
- Prevention: predecessor fixtures must exclude every subsequent migration, and parity checks should execute the real ordered upgrade path.
