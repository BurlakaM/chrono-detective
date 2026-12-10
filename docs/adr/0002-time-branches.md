# 0002. Time branches

Date: 2026-12-09. Status: accepted.

## Context

The player has to intervene in the past and see an alternative history without changing the original. As before, the
simulation in `world` decides what is true.

## Decision

- **An intervention** is "at moment T lead person P to place L". It lasts one tick, after which the person follows
  their routine. If the culprit is led away in time at the hour of the crime, there is no crime: the victim stays
  alive and the crime scene is no longer "dark". Interventions are possible only up to the time of the crime.
- **Stream fork.** A branch does not copy events. The `branches(branch_id, case_id, fork_version)` table says where a
  branch forked off; the history of a branch is the main stream's events `[1..fork_version]` plus the branch's own
  events in the `case-{id}-branch-{branchId}` stream (versions continue the numbering, so
  `UNIQUE(stream_id, version)` works unchanged). The first own event of a branch is `world.intervention_applied.v1`.
- **Recalculation.** `SeededRandom` is stateless, so the rest of the world after the fork matches the main history
  (test `test_an_intervention_does_not_shift_the_fate_of_other_people`). `world` reconstructs the aggregate at the
  fork, calls `intervene()` and runs to the end of the day.
- **Messaging.** `game.intervention_requested.v1` → `world.branch_recorded.v1` (public observations only; no flag
  saying whether the crime happened). The player finds out the difference by inspecting.
- **In `game` a branch is a pseudo-case:** its observations and inspections are in the same tables under the branch
  id, so it can be inspected with the same code. The inspection budget (15) is shared with the case. At most two
  branches.
- **Comparison** is done by the frontend (`web/src/lib/compare.ts`), only where the player has inspected a place and
  hour in both timelines.

## Consequences and limits

- Interrogation and accusation work in the main timeline only: character knowledge (`witness`) has no branches.
- Branching from a branch is not supported; `fork_version` refers to the main stream only.
- If `world` rejects an intervention (for example, a time off the tick grid), the message goes to the dead letter
  queue and the branch stays "the world is computing…". `game` already validates the moment (a quarter hour between
  the start and the crime), so this can only happen with a scenario whose tick is not 15 minutes.
