# Sprint 02: Repeating Tasks and Yearly Seeding

| Field | Value |
| --- | --- |
| Status | Merged on 2026-12-25; becomes Released once `v0.3.0` is tagged |
| Branch | `sprint/02-repeating-tasks-and-seeding`, cut from `main` at `982a2a9` |
| Planned | 2026-12-24 |
| Approved | 2026-12-24 (D-015) |
| Review passed | 2026-12-24 |
| Version | v0.2.0 → v0.3.0 |
| Points | planned 21 (capacity about 20); completed 21 |
| Sprint goal | Tasks repeat along each plant's own timeline, and seeding comes back every year and restarts them |
| Traceability | F-11 to F-14, AC-8 to AC-11, D-006, D-007, D-008, D-012, D-014 |
| Carried in | No unfinished items. Retro action from sprint 01, a repeatable check of every form: now B-024, proposed for a later sprint |
| Not in this sprint | ntfy (B-012, B-013), deletion (B-014), the calendar (B-015), custom categories (B-016), saved task sets (B-017) |

<!-- Status values: Planned → In progress → In review → Ready to merge → Released (or Merged, when there is no release). -->

## Why this sprint

These four items share database changes and build on each other, so doing them together avoids changing the same tables twice.
They come before ntfy and the calendar, which both show the tasks this sprint creates. They add up to 21 points, one over the
usual capacity, because leaving one out would leave the others half useful.

## Plan decisions for the user

Questions the plan depends on, each with the agent's recommendation. The user can approve them all "as recommended"
or answer each one. Record the answers as decisions.

| ID | Question | Recommendation |
| --- | --- | --- |
| S02-Q1 | Repeating tasks: use the details suggested in the backlog? | Yes. New tasks count from when they were last done, unless switched to a fixed schedule. Only the next task exists at any time. Tasks that start at the seed date wait on the plant's page until it is planted. Changing the planted date or duration moves what is still to come. With no duration, a task repeats forever |
| S02-Q2 | On a fixed schedule, what happens to the dates missed when a task is done late? | Skip them. With tasks on days 14, 42 and 70, doing the first one on day 50 makes day 70 the next one |
| S02-Q3 | Where is the yearly seeding range set? | On the plant, next to its duration, with an "every year" tick box. The app then creates the "Plant spinach" task by itself. Without the tick, the task appears for that one date or range only |
| S02-Q4 | What if the range closes before you plant, and what happens to last season's tasks? | The task turns overdue and stays until you mark it planted, with the date you did it, or press "Skip this year". Planting again replaces last season's unfinished repeating tasks. Every year's planted date is kept |
| S02-Q5 | Which categories and schedules are built in? | Seeding (yearly range), fertilizing (offsets), watering (date and interval) and general (one time). The category only picks the starting schedule, and any task can be switched to another. Existing tasks stay one-time tasks |
| S02-Q6 | Approve the specification (D-012) and the rest of the proposed backlog? | Yes. This makes B-012 to B-015 and the new B-020 to B-024 ready for later sprints. Each sprint still needs its own approval |

## Items

Work in this order. Status is tracked on `KANBAN.md`; this table records what proves each item is done.

| ID | Title | Type | Points | Branch | Evidence of done |
| --- | --- | --- | --- | --- | --- |
| B-008 | Plant growing times | feat | 3 | `feat/plant-growing-times` | 35 tests passed, with 15 new ones for growing times, planted dates and updating a 0.2.0 database; a plant with a duration, range and planted date saved and reopened in a browser |
| B-009 | Repeating tasks | feat | 8 | `feat/repeating-tasks` | 61 tests passed, with 26 new ones that include the 90-day example with both ways of counting, the cutoff, corrected dates and reopening; a task added, refused, corrected, completed and reopened in a browser at phone width |
| B-010 | Yearly seeding | feat | 5 | `feat/yearly-seeding` | 90 tests passed, with 29 new ones for seasons across the new year and February 29, planting, planting again, skipping and undoing; a seeding task planted, reopened and skipped in a browser |
| B-011 | Task categories | feat | 5 | `feat/task-categories` | 107 tests passed, with 17 new ones that save every category with every schedule; the form filled in for each category in a browser, and a schedule changed by hand kept |

## Acceptance criteria

Copied from the backlog when the sprint is planned, then ticked during the review. Criteria marked "Approved" were added with this plan.

### B-008 Plant growing times

- [x] A plant's form takes a duration in days, and a seed date or a date range; all can be left blank
- [x] Marking the seed planted stores the date, which can be corrected afterwards
- [x] Plants saved before this change still open and save
- [x] Approved 2026-12-24 (S02-Q3): a tick box on the plant says whether its seeding range comes back every year

### B-009 Repeating tasks

- [x] The 90-day example in the backlog creates tasks on days 14, 42 and 70, and none on day 98
- [x] Each task can count its interval from when it was last done or from a fixed schedule
- [x] A task that is not done by its cutoff disappears, and never shows as overdue
- [x] Each value can be a number, or a variable taken from the plant
- [x] Approved 2026-12-24 (S02-Q1): a task that starts at the seed date stays out of the to-do list until the plant is marked planted
- [x] Approved 2026-12-24 (S02-Q1): correcting the planted date or the duration moves the next due date and the cutoff, and completed tasks keep their dates
- [x] Approved 2026-12-24 (S02-Q1): with no duration, the task keeps repeating
- [x] Approved 2026-12-24 (S02-Q2): on a fixed schedule, completing a task late moves to the next date still to come, and skips the missed ones

### B-010 Yearly seeding

- [x] When the range opens, a task to plant appears; marking it done records that year's planted date
- [x] That year's repeating tasks count from the recorded date
- [x] The task appears again the next year
- [x] Approved 2026-12-24 (S02-Q4): the task is overdue once the range closes, until it is marked planted or skipped for that year
- [x] Approved 2026-12-24 (S02-Q4): each year's planted date is kept, and can be corrected
- [x] Approved 2026-12-24 (S02-Q4): a new planted date replaces last season's unfinished repeating tasks
- [x] Approved 2026-12-24: a range may cross the new year, such as November 15 to January 10

### B-011 Task categories

- [x] Creating a task in a category fills in that category's setup
- [x] Existing water, fertilize and general tasks keep working
- [x] Approved 2026-12-24 (S02-Q5): any category can be switched to any of the four schedules; one that counts from the seed date needs a plant

## Risks and dependencies

| Risk or dependency | Effect | Plan |
| --- | --- | --- |
| New dependencies | none | |
| Database changes | Existing gardens must keep their data | New numbered migrations from `004` on that only add tables and columns. A test runs them on a database that already has plants and tasks |
| Nothing in the container runs on a schedule | A seeding task cannot be created at midnight | Bring tasks up to date when a page opens. B-013 can use the same code later |
| Reopening a completed repeating task | Its next task already exists, so there could be two | Reopening removes that next task, if it has not been completed |
| Planted date and repeating tasks arrive before yearly seeding | Marking planted must work without a seeding task | B-008 adds a "Mark as planted" button to the plant's page, and B-010 uses the same code |
| Dates near midnight and the new year | Tasks could be a day early or late | Count in whole days in the container's time zone, and test ranges that cross the new year and February 29 |
| Longer task form | It could become hard to use on a phone | Show only the fields of the chosen schedule, and check it in a browser at phone width |

## Expected version bump

MINOR, 0.2.0 → 0.3.0, because the sprint adds features and nothing breaks.

## Verification commands

The exact commands that prove this sprint works, so the user can run them too.

```
composer install && npm install
vendor/bin/phpunit tests
vendor/bin/php-cs-fixer fix --dry-run --diff && vendor/bin/phpstan analyse
npm run lint
composer audit && npm audit --audit-level=moderate
docker build -t whats-growing-on .
docker run --rm -p 8080:80 -v whats-growing-on-data:/app/data whats-growing-on
```

---

## Checkpoints

One row per working session. Keep entries short and factual.

| Date | Done since last checkpoint | Next | Blockers / decisions needed | Goal confidence |
| --- | --- | --- | --- | --- |
| 2026-12-24 | Sprint planned | Waiting for approval | Plan approval | Not assessed |
| 2026-12-24 | Plan pushed and shown to the user; no code written | Record the answers, then start B-008 | S02-Q1 to S02-Q6 | Not assessed |
| 2026-12-24 | Plan approved; all four items built, reviewed and prepared for release | Pull request from the user | None | High |

## Review

- **Date:** 2026-12-24
- **Outcome:** Accepted

| Check | Result | Notes |
| --- | --- | --- |
| Acceptance criteria, every item | Pass | Each one checked by a test, and the main flows in the built container |
| Test suite | Pass | 107 tests, 352 assertions |
| Formatter | Pass | PHP-CS-Fixer and ESLint have nothing to change. The startup scripts did not change |
| Linter | Pass | PHPStan level 6 and ESLint report nothing |
| Full diff read (style, debug code, secrets) | Pass after fixes | See "Problems found and fixed". Some HTML lines are over 120 characters, which is B-021 |
| Security audit | Pass | `composer audit` and `npm audit` found nothing |
| Branch and commit rules | Pass | One squash commit for each item and each fix, in the hook's format |
| README and docs up to date | Pass | |
| KANBAN.md matches reality | Pass | All four items in Done |
| Checks that could not run here | 1 | The container ran without its IPv6 line (K-004). Live weather was not checked again, because this sprint does not touch it |

### Problems found and fixed

- Two test screenshots were committed with task categories by mistake. Removed in `fix: screenshots in the repository`; they stay in
  the branch's history, because pushed history is not rewritten
- Some lines in the PHP, SQL and test code were over 120 characters. Changed in `fix: lines over 120 characters`

Container check: a garden was made with the 0.2.0 image, then opened with the new image on the same volume. The three migrations ran,
the old plant, tasks and log were still there, and 8 invalid forms were refused. Every page opened without PHP errors. Adding,
planting, completing, reopening and skipping were also done in a browser, at desktop and phone width.

### Left for the user to verify

- none

### Carried over

- none

## Retrospective

### What worked

- Keeping the date arithmetic in its own file made the 90-day example and the odd dates easy to test
- Moving form and task code out of the plants page let tests reach it for the first time

### What did not work

- `git add -A` picked up test screenshots saved in the project folder, and they were pushed before the review found them
- One container check failed until its script used the container's time zone, because it ran near midnight

### Improvement actions

Carried into the next sprint's plan.

| Action | Owner | Due | Status |
| --- | --- | --- | --- |
| Save test output outside the project folder, and read `git status` before each squash commit | Agent | Sprint 03 | Open |
| Build the repeatable container check, B-024 | Agent | When planned | Open |

### Added to LESSONS.md

- Rescheduling after planting changes, one open row for each repeating task, time zones in container checks, and Bootstrap from npm
