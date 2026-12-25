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
| D-004 | 2026-12-24 | Commits and pull requests carry no AI credit lines, and commits use Scythe's name and email | Required by `AGENTS.md` | User | The credit rule is superseded by D-025; the name and email still apply | Git history |
| D-005 | 2026-12-24 | Sprint 01 plan approved; S01-Q1 to S01-Q3 as recommended | Development tools added, function names unchanged for now, 0.2.0 released with this sprint | User | Accepted | Sprint 01 |
| D-006 | 2026-12-24 | Each repeating task lets the user choose whether its interval counts from when it was last done or from a fixed schedule | Both suit different tasks | User | Accepted | F-12, B-009 |
| D-007 | 2026-12-24 | A repeating task's end is final: a task not done by the cutoff disappears instead of staying overdue | Care stops mattering once harvest is near | User | Accepted | F-12, AC-10, B-009 |
| D-008 | 2026-12-24 | The yearly seeding range opens a task each year to mark when the user planted | That date anchors the year's tasks | User | Accepted | F-13, AC-11, B-010 |
| D-009 | 2026-12-24 | ntfy works with the user's own server and with ntfy.sh | Scythe runs their own server; other people may not | User | Accepted | F-15, B-012 |
| D-010 | 2026-12-24 | ntfy sends one daily list, not one message for each task | Fewer interruptions | User | Accepted | F-15, AC-12, B-013 |
| D-011 | 2026-12-24 | Sizes are stored in centimetres and shown in the preferred units | Changing the units setting never changes a stored size | Agent | Accepted | F-5 |
| D-012 | 2026-12-24 | Initial specification, written from the code and `ideas.md` | The project had no spec | Agent | Accepted | `docs/SPEC.md` |
| D-013 | 2026-12-24 | The README says that the foundation was written by hand, and that agentic coding has been used to add to it since December 24, 2026 | Sets this app apart from Scythe's fully AI-coded apps. It describes the project's history and is not a credit line, so the no-attribution rule still holds | User | Accepted | `README.md`, B-006 |
| D-014 | 2026-12-24 | How repeating tasks, yearly seeding and categories behave in detail: the recommendations S02-Q1 to S02-Q5 in the sprint 02 plan | `ideas.md` left these as suggestions, and they change what the user sees. The spec is updated once they are approved | Agent | Accepted | F-11 to F-14, B-008 to B-011 |
| D-015 | 2026-12-24 | Sprint 02 plan approved; S02-Q1 to S02-Q6 as recommended | This accepts D-012 and D-014, and makes B-012 to B-015 and B-020 to B-024 ready for later sprints | User | Accepted | Sprint 02, `docs/SPEC.md`, `docs/scrum/` |
| D-016 | 2026-12-24 | A repeating task added to a plant that is already growing starts at its next date. Dates from before the task was set up are not due | Otherwise adding tasks to an existing garden would fill the to-do list with overdue ones | Agent | Accepted | F-12, B-009 |
| D-017 | 2026-12-24 | Only the last time a repeating task was done can be reopened, and only until its plant is planted again | Reopening an older one would leave two open tasks | Agent | Accepted | F-4, F-12, B-009 |
| D-018 | 2026-12-24 | The homepage's to-do list also shows tasks whose date range is open, even when it closes later than this week | Otherwise a seeding task would stay hidden there until its last week | Agent | Accepted | F-7, F-13, B-010 |
| D-019 | 2026-12-24 | Marking a plant as planted up to 60 days before its seeding range opens counts for that range | Planting a little early should not be asked for again; an older date belongs to an earlier season | Agent | Accepted | F-13, B-010 |
| D-020 | 2026-12-24 | New fertilizing tasks start with 2 weeks after planting, every 4 weeks, until 1 week before harvest, and new watering tasks with every 7 days from today | The first is Scythe's own example; both are only a starting point in the form | Agent | Accepted | F-14, B-011 |
| D-021 | 2026-12-25 | How the ntfy settings, the daily list and deleting behave in detail: the recommendations S03-Q1 to S03-Q6 in the sprint 03 plan | The backlog left these as suggestions, and they change what the user sees. The spec is updated once they are approved | Agent | Accepted | F-15, F-16, B-012 to B-014 |
| D-022 | 2026-12-25 | Sprint 03 plan approved; S03-Q1 to S03-Q7 as recommended | This accepts D-021. The calendar and the checks on GitHub wait for a later sprint | User | Accepted | Sprint 03, `docs/SPEC.md` |
| D-023 | 2026-12-25 | A day whose list was empty at the chosen time is finished: a task added later that day is not sent. A range that opened while no list could be sent is in the next one | One predictable message a day, and an opening is never missed | Agent | Accepted | F-15, B-013 |
| D-024 | 2026-12-25 | A saved access token is dropped when the server address changes, and redirects from an ntfy server are not followed | The token and the list must never reach another server (NF-6) | Agent | Accepted | NF-6, B-012 |
| D-025 | 2026-12-25 | AI credit lines are allowed in this project's commits and pull requests. The rule against them is removed from `AGENTS.md`, including its FIXED sections, and from the commit hook | Scythe: "credits are ok for this project" | User | Accepted | `AGENTS.md`, `.githooks/commit-msg`, K-002 |
| D-026 | 2026-12-25 | The agent opens and merges the image publishing and sprint 03 pull requests, this once | Scythe asked for it. Later sprints are merged by the user again | User | Accepted | Sprint 03 |
| D-027 | 2026-12-25 | GitHub publishes the Docker image to ghcr.io: `nightly` when a sprint branch changes, and `latest` when `main` does | Scythe asked for it outside a sprint, so that nobody has to build the image | User | Accepted | `.github/workflows/image.yml` |
| D-028 | 2026-12-25 | The base image comes from `ghcr.io/linuxserver/nginx` instead of `lscr.io/linuxserver/nginx` | It is the same image (same digest) from the same publisher. `lscr.io` refused every image build on GitHub with "too many requests" | Agent | Accepted | `Dockerfile` |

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
