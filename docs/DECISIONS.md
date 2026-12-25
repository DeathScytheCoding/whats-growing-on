# What's Growing On? — Decisions Log

> Decisions about scope, architecture, security, data, dependencies and acceptance criteria, and every approval the user gives.
> This log is subordinate to [SPEC.md](SPEC.md): if a decision changes the spec, update the spec in the same change.
>
> **Rule:** a change that weakens an acceptance criterion always needs an entry here.

## How to use this log

- One row per decision, newest at the bottom, with the next free `D-` number. Numbers are never reused.
- Record decisions as they are made. Do not log trivial or purely cosmetic choices.
- **Author:** `User`, or `Agent` for a choice the agent made itself (an assumption it recorded instead of asking).
- **Status:** `Accepted` (in effect), `Proposed` (waiting for the user), `Superseded by D-NNN`, `Open` (still being decided).
- Never edit an old decision's meaning. Supersede it with a new one and update the old row's status.
- Large decisions also get a decision record below the table, with the options considered.

## Decisions

| ID | Date | Decision | Rationale | Author | Status | Affects |
| --- | --- | --- | --- | --- | --- | --- |
| D-001 | 2026-12-24 | Current version is 0.1.8; the features merged since are released as 0.2.0 with the standards migration | The commit named v0.1.08 is the highest version found, and those features never had a release | User | Accepted | `VERSION`, `CHANGELOG.md` |
| D-002 | 2026-12-24 | 16 past versions get tags, `v0.0.2` to `v0.1.8`; 0.0.7-fixed, 0.1.05b and 0.1.05c are skipped | The skipped names have no clean semantic version | User | Accepted | Git tags, `CHANGELOG.md` |
| D-003 | 2026-12-24 | `ideas.md` becomes the backlog: later ideas and Household Hub deferred, the rest proposed | One place for plans, each approved before work starts | User | Accepted | `docs/scrum/` |
| D-004 | 2026-12-24 | Commits and pull requests carry no AI credit lines, and commits use Scythe's name and email | Required by `AGENTS.md` | User | Accepted | Git history |
| D-005 | 2026-12-24 | Sprint 01 plan approved; S01-Q1 to S01-Q3 as recommended | Development tools added, function names unchanged for now, 0.2.0 released with this sprint | User | Accepted | Sprint 01 |

## Decision records

<!--
### D-NNN: The decision in a few words (YYYY-MM-DD)

**Context.** What forced the decision.

**Options considered.**

| Option | For | Against |
| --- | --- | --- |
| 1. ... | ... | ... |

**Decision.** Which option, and why.

**Acceptance criteria changes.** Any criterion added, removed or weakened, by ID. Write "None" if none.

**Consequences.** Backlog items, spec sections or code that change because of it.
-->
