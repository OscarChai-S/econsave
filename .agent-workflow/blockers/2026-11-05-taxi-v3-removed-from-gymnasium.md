# Worksheet references a removed Gymnasium environment version

- Date: 2026-11-05.
- Context: execute Practical 02's Q-learning/SARSA comparison on the worksheet's `Taxi-v3`.

## Symptom and impact

The installed Gymnasium 1.4.0 registry contains only `Taxi-v4`. Calling `gym.make("Taxi-v3")` raises:

```text
DeprecatedEnv: Environment version v3 for `Taxi` is deprecated. Please use `Taxi-v4` instead.
```

The notebook stopped at the Taxi exercise after its preceding questions had executed.

## Investigation and recovery

- Inspected the installed Taxi constructor, registration specification, and class documentation.
- Taxi-v4 has the same 500-state/6-action classic task; the documented version change concerns stochastic rain/fickle-passenger behavior.
- Select Taxi-v3 when registered, otherwise Taxi-v4. For v4, explicitly disable `is_rainy` and `fickle_passenger` so the exercise retains its intended deterministic task.
- Print the actual registered ID and explain this version compatibility adjustment in the notebook.
- Rerun the notebook from the start with fresh tables. Do not silently alias a newer environment as v3 or downgrade the shared environment used by other verified notebooks.
- Verified recovery: all 10 Practical 02 code cells executed successfully, including both Taxi agents, the learning-rate experiment, and the constant-exploration comparison. Five plots and measured answers were saved in the verified notebook.

## Prevention

Check environment registration before relying on versioned worksheet IDs. Read the installed primary-source constructor and version history before selecting a replacement.
