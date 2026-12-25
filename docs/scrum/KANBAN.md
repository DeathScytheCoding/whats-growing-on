# What's Growing On? Kanban

This board shows where every backlog item stands. It is the only place an item's status is recorded.
Item details (description, acceptance criteria, priority, estimate) live in [BACKLOG.md](BACKLOG.md).

Move an item by cutting its row from one table and pasting it into another, then update its Detail column.
Every backlog item is on this board exactly once. Keep "Nothing here" rows only when a table is empty.

## Proposed

Written by the agent, waiting for the user's approval.

| ID | Backlog item | Detail |
| --- | --- | --- |
| B-008 | Plant growing times | Waiting for approval |
| B-009 | Repeating tasks | Waiting for approval |
| B-010 | Yearly seeding | Waiting for approval |
| B-011 | Task categories | Waiting for approval |
| B-012 | ntfy settings | Waiting for approval |
| B-013 | Daily ntfy list | Waiting for approval |
| B-014 | Plant, area and task deletion | Waiting for approval |
| B-015 | Working calendar | Waiting for approval |

## Ready

Approved and waiting for a sprint, in priority order.

| ID | Backlog item | Detail |
| --- | --- | --- |
| — | Nothing here | |

## Sprint planned

In the current sprint plan, not started yet.

| ID | Backlog item | Sprint |
| --- | --- | --- |
| — | Nothing here | |

## In progress

Being worked on its task branch.

| ID | Backlog item | Detail |
| --- | --- | --- |
| — | Nothing here | |

## Blocked / needs decision

Cannot continue until the user answers or something outside the project changes.

| ID | Backlog item | Blocker or decision |
| --- | --- | --- |
| — | Nothing here | |

## Verify

Squash merged into the sprint branch. Waiting for the sprint review, or for a check only the user can do
(real hardware, a packaged build, how something looks or feels).

| ID | Backlog item | Verification needed |
| --- | --- | --- |
| B-001 | Dev standards setup | Sprint review |
| B-002 | Project documents | Sprint review; the spec and backlog need the user's approval |
| B-003 | Formatter and linter setup | Sprint review |
| B-005 | Test setup | Sprint review |
| B-004 | Code formatting | Sprint review |
| B-006 | README layout | Sprint review |
| B-007 | Changelog | Sprint review |

## Done

Passed verification. Newest first.

| ID | Backlog item | Sprint / evidence |
| --- | --- | --- |
| — | Nothing here | |

## Deferred

Kept for later, deliberately not planned (for example **[LATER]** spec items). Moving one back to Ready needs the user.

| ID | Backlog item | Why deferred |
| --- | --- | --- |
| B-016 | Custom categories | Scythe marked it for later |
| B-017 | Saved task sets | Suggested for later; not confirmed |
| B-018 | Household Hub task feed | Scythe: only an idea for now |
| B-019 | Done button on notifications | Suggested for later; not confirmed |

## Dropped

Will not be done. Kept so the ID is never reused.

| ID | Backlog item | Reason |
| --- | --- | --- |
| — | Nothing here | |
