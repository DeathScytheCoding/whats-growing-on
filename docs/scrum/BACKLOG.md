# What's Growing On? Backlog

Every piece of planned work, and what "done" means for each one. Items are never deleted or renumbered.
**Status is not kept here**: it lives only on [KANBAN.md](KANBAN.md).

**IDs:** new items use `B-001`, `B-002`, and so on. Items brought in from older planning files keep their original IDs.

**Priority:** `P1` next, `P2` soon, `P3` someday.

**Estimate:** story points on the scale 1, 2, 3, 5, 8, 13, comparing items with each other, not hours.
`13` means the item must be split before a sprint takes it. `TBD` means investigation is needed first (make that an item).
Re-estimate when you learn something that changes the work, and keep a dated note of the old estimate.

**Type:** the commit type the item will be squash merged as: `feat`, `fix`, `refactor`, `perf`, `style`, `docs`, `test`, `build`, `ci`, `chore`.

**Title:** a short noun phrase naming the feature or fix. It becomes the branch name (`feat/login-page`) and the commit title (`feat: login page`).

**Requirements:** each item names the spec IDs it delivers (`F-2`, `AC-4`) from [../SPEC.md](../SPEC.md).
Work that is not in the spec yet gets a spec change and a decision first.

## Definition of Ready

An item may move from Proposed to Ready only when:

- Its outcome for the user is clear.
- It has an ID, type, priority, estimate and spec references.
- Its acceptance criteria are observable and testable.
- Its dependencies and known risks are written down.
- It is estimated at 8 points or fewer, or has been split.
- An agent could start it without inventing major requirements. (Investigation can itself be an item.)

## Index

| ID | Title | Type | Priority | Points | Requirements |
| --- | --- | --- | --- | --- | --- |
| B-001 | Dev standards setup | chore | P1 | 3 | none (project setup) |
| B-002 | Project documents | docs | P1 | 5 | none (project setup) |
| B-003 | Formatter and linter setup | build | P1 | 3 | none (project setup) |
| B-004 | Code formatting | style | P1 | 3 | none (project setup) |
| B-005 | Test setup | test | P1 | 3 | none (project setup) |
| B-006 | README layout | docs | P1 | 1 | none (project setup) |
| B-007 | Changelog | docs | P1 | 2 | none (project setup) |
| B-008 | Plant growing times | feat | P1 | 3 | F-11, AC-8 |
| B-009 | Repeating tasks | feat | P1 | 8 | F-12, AC-9, AC-10 |
| B-010 | Yearly seeding | feat | P1 | 5 | F-13, AC-11 |
| B-011 | Task categories | feat | P1 | 5 | F-14 |
| B-012 | ntfy settings | feat | P2 | 3 | F-15, NF-6 |
| B-013 | Daily ntfy list | feat | P2 | 5 | F-15, AC-12 |
| B-014 | Plant, area and task deletion | feat | P2 | 5 | F-16 |
| B-015 | Working calendar | feat | P2 | 5 | F-17 |
| B-016 | Custom categories | feat | P3 | 8 | F-18 |
| B-017 | Saved task sets | feat | P3 | 5 | F-19 |
| B-018 | Household Hub task feed | feat | P3 | 5 | F-20 |
| B-019 | Done button on notifications | feat | P3 | 5 | F-21 |
| B-020 | Function name style | refactor | P3 | 3 | none (code quality) |
| B-021 | HTML and CSS indentation | style | P3 | 3 | none (code quality) |
| B-022 | Checks on GitHub | ci | P2 | 2 | none (project setup) |
| B-023 | Unused sample pictures | chore | P3 | 1 | none (cleanup) |
| B-024 | Container page check | test | P2 | 5 | none (project setup) |

## Items

Items B-008 to B-019 came from `ideas.md`. In their details, **Scythe** marks what Scythe asked for or confirmed, and
**Suggested** marks what an agent proposed and Scythe has not confirmed.

### B-001 Dev standards setup

- **Type:** chore
- **Priority:** P1
- **Estimate:** 3
- **Requirements:** none (project setup)
- **From idea:** Set up this project with dev-standards
- **Depends on:** none
- **Description:** The files that make every agent work the same way here: `AGENTS.md`, editor and git settings, the commit hook, the pull request template and `.gitignore`. The project has no older agent instruction files to fold in.
- **Acceptance criteria:**
  - `AGENTS.md` names dev-standards v1.3.1, and its FIXED sections match the template character for character
  - `.editorconfig`, `.gitattributes`, `.githooks/commit-msg` and `.github/pull_request_template.md` come from the templates
  - `.gitignore` covers `vendor/`, `node_modules/`, formatter and test caches, `.env` and similar files, and keeps `.env.example`
  - The hook rejects a bad message and accepts a good one
  - No `{{PLACEHOLDER}}` is left in the files this item adds

### B-002 Project documents

- **Type:** docs
- **Priority:** P1
- **Estimate:** 5
- **Requirements:** none (project setup)
- **From idea:** Set up this project with dev-standards
- **Depends on:** B-001
- **Description:** The spec, decisions, known issues, lessons and handoff files, and `ideas.md` converted into the backlog.
- **Acceptance criteria:**
  - `docs/SPEC.md` describes what the app does today and what is planned, with IDs, and is marked `Proposed` with a decision for the user to approve
  - `docs/DECISIONS.md`, `docs/KNOWN_ISSUES.md`, `docs/LESSONS.md` and `docs/HANDOFF.md` exist in the standard layout
  - Every idea in `ideas.md` is a backlog item with its details kept: later ideas and Household Hub in Deferred, everything else in Proposed
  - Details marked as an agent's suggestions in `ideas.md` stay marked as unconfirmed
  - `ideas.md` is gone from the root, and nothing links to it

### B-003 Formatter and linter setup

- **Type:** build
- **Priority:** P1
- **Estimate:** 3
- **Requirements:** none (project setup)
- **From idea:** Set up this project with dev-standards
- **Depends on:** B-001
- **Description:** PHP-CS-Fixer and PHPStan for PHP, ESLint for the one JavaScript file, and shfmt and ShellCheck for the two startup scripts.
- **Acceptance criteria:**
  - The install, format, lint and security audit commands in `AGENTS.md` all run
  - PHPStan runs at level 6 on `root/app` with no errors, no ignore comments and no baseline
  - Lock files are committed, and none of the tools end up in the Docker image

### B-004 Code formatting

- **Type:** style
- **Priority:** P1
- **Estimate:** 3
- **Requirements:** none (project setup)
- **From idea:** Set up this project with dev-standards
- **Depends on:** B-003, B-005
- **Description:** The formatters run over the whole codebase, with nothing else in the commit.
- **Acceptance criteria:**
  - The commit holds only what the formatters produced
  - The formatter and linter commands report nothing left to change
  - The full test suite passes afterwards
  - Every page loads in the built container without PHP errors, and saving plants, areas, tasks, log entries and settings still works

### B-005 Test setup

- **Type:** test
- **Priority:** P1
- **Estimate:** 3
- **Requirements:** none (project setup)
- **From idea:** Set up this project with dev-standards
- **Depends on:** B-003
- **Description:** PHPUnit, with a few tests of code that has no web page around it, so formatting can be checked against them.
- **Acceptance criteria:**
  - The test command passes without network access
  - Tests cover size conversion and location checking, including values that must be refused
  - A test runs the database migrations on an empty database

### B-006 README layout

- **Type:** docs
- **Priority:** P1
- **Estimate:** 1
- **Requirements:** none (project setup)
- **From idea:** Set up this project with dev-standards
- **Depends on:** B-003, B-005
- **Description:** `README.md` in the standard layout, with everything needed to run the app.
- **Acceptance criteria:**
  - The README has every section of the dev-standards layout, and keeps the existing description
  - Its `docker build` and `docker run` commands work as written, with port 80 published and `/app/data` in a volume
  - The README says that the app's foundation was written entirely by hand, and that agentic coding has only added to it since December 24, 2026
- **Notes:**
  - 2026-12-24: added the last criterion at Scythe's request (D-013)

### B-007 Changelog

- **Type:** docs
- **Priority:** P1
- **Estimate:** 2
- **Requirements:** none (project setup)
- **From idea:** Set up this project with dev-standards
- **Depends on:** none
- **Description:** `CHANGELOG.md`, with a section for each approved past version from 0.0.2 to 0.1.8.
- **Acceptance criteria:**
  - Each of the 16 approved versions has a section with its date
  - Each section says only what its commits show, or `Earlier changes were not recorded.`

### B-008 Plant growing times

- **Type:** feat
- **Priority:** P1
- **Estimate:** 3
- **Requirements:** F-11, AC-8
- **From idea:** Repeating tasks: on the plant (Scythe)
- **Depends on:** none
- **Description:** Each plant can store how long it grows and when to seed it, and records the date it was planted.
- **Acceptance criteria:**
  - A plant's form takes a duration in days, and a seed date or a date range; all can be left blank
  - Marking the seed planted stores the date, which can be corrected afterwards
  - Plants saved before this change still open and save
  - Approved 2026-12-24 (S02-Q3): a tick box on the plant says whether its seeding range comes back every year
- **Notes:**
  - 2026-12-24: `ideas.md` suggested building B-008 to B-011 together, because they share database changes, and ntfy next
  - 2026-12-24, from "Notes for building": Plants store only the date they were acquired. Duration, seeding range and planted dates are all new.
- **Details from `ideas.md`:**

  **Scythe:**

  - **Duration:** days from seed to harvest, such as 90.
  - **When to seed:** a date or a date range.
  - **Date planted:** set when you mark the seed planted.

### B-009 Repeating tasks

- **Type:** feat
- **Priority:** P1
- **Estimate:** 8
- **Requirements:** F-12, AC-9, AC-10
- **From idea:** Repeating tasks (Scythe)
- **Depends on:** B-008
- **Description:** Tasks that repeat along the plant's own timeline, with offsets, an interval and an end.
- **Acceptance criteria:**
  - The 90-day example below creates tasks on days 14, 42 and 70, and none on day 98
  - Each task can count its interval from when it was last done or from a fixed schedule
  - A task that is not done by its cutoff disappears, and never shows as overdue
  - Each value can be a number, or a variable taken from the plant
  - Approved 2026-12-24 (S02-Q1): a task that starts at the seed date stays out of the to-do list until the plant is marked planted
  - Approved 2026-12-24 (S02-Q1): correcting the planted date or the duration moves the next due date and the cutoff, and completed tasks keep their dates
  - Approved 2026-12-24 (S02-Q1): with no duration, the task keeps repeating
  - Approved 2026-12-24 (S02-Q2): on a fixed schedule, completing a task late moves to the next date still to come, and skips the missed ones
- **Notes:**
  - 2026-12-24: `ideas.md` suggested building B-008 to B-011 together, because they share database changes, and ntfy next
  - 2026-12-24, from "Notes for building": `tasks.recurrence_rule` and the `task_occurrences` table exist but nothing uses them. Repeating tasks need proper columns for the fields above.
- **Details from `ideas.md`:**

  Tasks happen once today. The goal is a task that follows the plant's own timeline, such as "fertilize from 2 weeks after planting, every 4 weeks, until 1 week before harvest".

  **On the task**

  **Scythe.** Each value can be a number or a variable taken from the plant, so the same task works for any plant.

  | Field | Example | Could also be |
  |---|---|---|
  | Starts at | Seed date (variable) | A fixed date |
  | Start offset | 2 weeks | Any length, or none |
  | Interval | 4 weeks | Any length |
  | Duration | Full plant duration (variable) | A number of days |
  | End offset | 1 week | Any length, or none |

  Marking the seed planted anchors every task that uses variables.

  The task ends at the duration minus the end offset. A reminder that would fall after that never appears, and one that is still not done by then disappears instead of staying overdue.

  Each task lets you choose what its interval counts from:

  - **Last done:** fertilizing a week late moves the next one back a week.
  - **Fixed schedule:** the due dates stay the same however late you are.

  **Example**

  A 90-day plant, with a start offset of 14 days, an interval of 28 and an end offset of 7. The cutoff is day 90 - 7 = 83.

  | Day | Fertilize? |
  |---|---|
  | 14 | Yes |
  | 42 | Yes |
  | 70 | Yes |
  | 98 | No, it is past day 83 |

  With an interval that counts from last done, this assumes each one is done on its due day.

  **Suggested details**

  - **Start new tasks on "last done".** It avoids two feedings close together, and you can switch any task to a fixed schedule.
  - **Create only the next task.** Completing one creates the following one, so missed tasks don't pile up.
  - **Wait for planting.** Until the seed is marked planted, its tasks show on the plant as "starts 2 weeks after seeding" and stay out of the to-do list.
  - **Keep variables linked.** Correcting the planted date, or changing 90 days to 100, moves the next due date and the cutoff. Completed tasks keep their dates.
  - **Allow a blank duration.** Houseplants and perennials have no harvest, so their tasks keep repeating.

### B-010 Yearly seeding

- **Type:** feat
- **Priority:** P1
- **Estimate:** 5
- **Requirements:** F-13, AC-11
- **From idea:** Yearly seeding (Scythe)
- **Depends on:** B-008, B-009
- **Description:** A seeding date range that comes back every year and restarts that year's tasks from the day you planted.
- **Acceptance criteria:**
  - When the range opens, a task to plant appears; marking it done records that year's planted date
  - That year's repeating tasks count from the recorded date
  - The task appears again the next year
  - Approved 2026-12-24 (S02-Q4): the task is overdue once the range closes, until it is marked planted or skipped for that year
  - Approved 2026-12-24 (S02-Q4): each year's planted date is kept, and can be corrected
  - Approved 2026-12-24 (S02-Q4): a new planted date replaces last season's unfinished repeating tasks
  - Approved 2026-12-24: a range may cross the new year, such as November 15 to January 10
- **Notes:**
  - 2026-12-24: `ideas.md` suggested building B-008 to B-011 together, because they share database changes, and ntfy next
- **Details from `ideas.md`:**

  **Scythe.** Seeding uses a date range that repeats every year instead of an interval. Each year the range opens a task to mark when you planted, and that date anchors that year's tasks.

  Example: spinach with a range of March 15 to April 10.

  1. On March 15, a "Plant spinach" task appears.
  2. You plant on March 22 and mark it done.
  3. This year's fertilizing and other tasks count from March 22.
  4. Next March 15 the task appears again, and the new date starts a new round.

  **Suggested:**

  - The task turns overdue if the range closes before you plant.
  - You can correct the date if you planted before marking it.
  - The app keeps a planted date for each year, so past seasons stay in the history and can be compared.

### B-011 Task categories

- **Type:** feat
- **Priority:** P1
- **Estimate:** 5
- **Requirements:** F-14
- **From idea:** Task categories (Scythe)
- **Depends on:** B-009, B-010
- **Description:** Categories such as seeding and fertilizing, each starting with the schedule that suits it.
- **Acceptance criteria:**
  - Creating a task in a category fills in that category's setup
  - Existing water, fertilize and general tasks keep working
  - Approved 2026-12-24 (S02-Q5): any category can be switched to any of the four schedules; one that counts from the seed date needs a plant
- **Notes:**
  - 2026-12-24: `ideas.md` suggested building B-008 to B-011 together, because they share database changes, and ntfy next
- **Details from `ideas.md`:**

  **Scythe.** Categories such as seeding and fertilizing, each with a setup that suits it.

  **Suggested:** keep what a task is (its category) separate from when it happens (its schedule). A category only picks the schedule you start with, and you can switch it.

  | Schedule | How it works |
  |---|---|
  | Offsets | Start offset, interval, duration and end offset, as above |
  | Yearly range | The same date range every year |
  | Date and interval | Starts on a set date and repeats |
  | One time | What tasks do today |

  Suggested built-in categories are seeding (yearly range), fertilizing (offsets), watering and general. Watering, fertilizing and general already exist as task types.

### B-012 ntfy settings

- **Type:** feat
- **Priority:** P2
- **Estimate:** 3
- **Requirements:** F-15, NF-6
- **From idea:** ntfy notifications (Scythe)
- **Depends on:** none
- **Description:** Settings for sending notifications to the user's own ntfy server or to ntfy.sh, and a way to try them. The daily list itself is B-013.
- **Acceptance criteria:**
  - A server address and topic can be saved, for a private server or for ntfy.sh
  - A test message reaches the topic, and a failure shows what went wrong
  - Approved 2026-12-25 (S03-Q3): a server that needs an access token works with one, and no page ever shows the saved token
  - Approved 2026-12-25 (S03-Q3): an invalid address or topic is refused with a reason, and the app suggests a random topic
  - Approved 2026-12-25: the daily message can be turned off without losing the settings, and nothing is sent until it is set up
- **Details from `ideas.md`:**

  **Scythe** wants [ntfy](https://ntfy.sh) support, which sends notifications to a phone or computer:

  - It works with your own ntfy server, which is what Scythe will use, and with ntfy.sh.
  - It sends one daily list, not a message for each task.

  **Suggested details:**

  - **Settings:** server address, topic, optional access token, time of day, and a button that sends a test.
  - **The daily list:** tasks that are due or overdue, and nothing on days with no tasks. Tapping it opens the app.
  - **Seeding:** the list also says when a seeding range opens, and gives a last call before it closes.

  Things to plan for:

  - The container needs something that runs on a schedule. The app only does work when a page is opened today.
  - The app must remember what it sent, so a restart doesn't send it twice.
  - The container's time zone must be set correctly, or messages arrive at the wrong hour.
  - On ntfy.sh, anyone who knows a topic's name can read it, so the app should suggest a long random one. See [ntfy's publishing guide](https://docs.ntfy.sh/publish/).

### B-013 Daily ntfy list

- **Type:** feat
- **Priority:** P2
- **Estimate:** 5
- **Requirements:** F-15, AC-12
- **From idea:** ntfy notifications (Scythe)
- **Depends on:** B-012
- **Description:** One message a day listing the tasks that need doing. The details are under B-012.
- **Acceptance criteria:**
  - The message is sent once a day, as one list and not one message per task
  - Restarting the container does not send the same day's list twice
  - Approved 2026-12-25 (S03-Q1): the list holds overdue tasks, tasks due today and seeding ranges that open or close today, and nothing is sent when there are none
  - Approved 2026-12-25 (S03-Q2): the list is sent at the chosen time in the container's time zone, without anyone opening the app
  - Approved 2026-12-25 (S03-Q2): after a failure it is tried again the same day, and the reason is in the container's log
  - Approved 2026-12-25: a list too long for one message is shortened, and says how many more tasks there are
  - Approved 2026-12-25 (S03-Q4): tapping the message opens the app when its address is set
- **Notes:**
  - 2026-12-24: `ideas.md` suggested building B-008 to B-011 together, because they share database changes, and ntfy next
  - 2026-12-24: suggested, not confirmed: the daily list holds due and overdue tasks and is not sent on days without any

### B-014 Plant, area and task deletion

- **Type:** feat
- **Priority:** P2
- **Estimate:** 5
- **Requirements:** F-16
- **From idea:** Deleting plants, areas and tasks (Suggested)
- **Depends on:** none
- **Description:** Plants, areas and tasks can be deleted, after a warning about what goes with them.
- **Acceptance criteria:**
  - Deleting asks first and says what else will be removed
  - Deleting a plant removes its tasks, its log and its picture files
  - Deleting an area keeps its plants, which then have no area
  - Approved 2026-12-25 (S03-Q5): deleting a repeating task stops it, and its completed tasks stay
  - Approved 2026-12-25 (S03-Q5): a completed one-time task can be deleted, and the plant's last watered and fertilized dates stay
- **Details from `ideas.md`:**

  **Suggested.** The app can add and edit these but not delete them. Deleting a plant also deletes its tasks and log, so it should ask first. It must also remove the plant's picture files. An archive option would keep the history of plants that are finished.

### B-015 Working calendar

- **Type:** feat
- **Priority:** P2
- **Estimate:** 5
- **Requirements:** F-17
- **From idea:** Calendar (Suggested)
- **Depends on:** none
- **Description:** The calendar page shows real tasks instead of sample ones.
- **Acceptance criteria:**
  - Any month can be opened, and shows the tasks due on each day
  - The sample tasks are gone
- **Details from `ideas.md`:**

  **Suggested.** `calendar.php` is a mock-up of May 2025 with sample tasks. It should show real tasks for any month, and repeating tasks and seeding ranges once those exist.

### B-016 Custom categories

- **Type:** feat
- **Priority:** P3
- **Estimate:** 8
- **Requirements:** F-18
- **From idea:** Custom categories (Scythe, for later)
- **Depends on:** B-011
- **Description:** People make their own task categories.
- **Acceptance criteria:**
  - A user can add a category and pick its schedule, then use it on a task
- **Details from `ideas.md`:**

  **Scythe, for later.** People make their own categories to track anything they like, choosing offsets, ranges, or specific dates with intervals.

### B-017 Saved task sets

- **Type:** feat
- **Priority:** P3
- **Estimate:** 5
- **Requirements:** F-19
- **From idea:** Saved task sets (Suggested, for later)
- **Depends on:** B-009
- **Description:** A group of tasks can be saved and added to a plant at once.
- **Acceptance criteria:**
  - Adding a saved set to a plant creates every task in it
- **Details from `ideas.md`:**

  **Suggested, for later.** Save a group of tasks, such as "Tomato care", and add them all to a new plant at once.

### B-018 Household Hub task feed

- **Type:** feat
- **Priority:** P3
- **Estimate:** 5
- **Requirements:** F-20
- **From idea:** Household Hub (Scythe, only an idea)
- **Depends on:** none
- **Description:** A read-only way for Household Hub to show due tasks.
- **Acceptance criteria:**
  - A request with the access token gets the due tasks, and one without it is refused
- **Details from `ideas.md`:**

  **Scythe, only an idea.** Scythe's Household Hub project may someday show this app's due tasks. It would need a small read-only API. This app has no sign-in, so the API would need its own access token.

### B-019 Done button on notifications

- **Type:** feat
- **Priority:** P3
- **Estimate:** 5
- **Requirements:** F-21
- **From idea:** ntfy notifications, later (Suggested)
- **Depends on:** B-013
- **Description:** Tasks can be completed from the notification.
- **Acceptance criteria:**
  - Pressing Done completes the task, and a request without permission is refused
- **Details from `ideas.md`:**

  - **Later:** a "Done" button on the notification. ntfy supports this, but the phone must be able to reach the app, and the app needs a safe way to accept the request.

### B-020 Function name style

- **Type:** refactor
- **Priority:** P3
- **Estimate:** 3
- **Requirements:** none (code quality)
- **From idea:** Rename the PHP functions from `snake_case` to `camelCase`
- **Depends on:** none
- **Description:** The PHP rules ask for `camelCase`. The app's functions were written before those rules and use `snake_case`.
- **Acceptance criteria:**
  - Every function in `root/app` is `camelCase`, and nothing calls an old name
  - The tests pass, and every page and form works as before

### B-021 HTML and CSS indentation

- **Type:** style
- **Priority:** P3
- **Estimate:** 3
- **Requirements:** none (code quality)
- **From idea:** Indent the HTML and CSS with 4 spaces
- **Depends on:** none
- **Description:** HTML and CSS use 2 spaces and some very long lines. No formatter covers them.
- **Acceptance criteria:**
  - HTML and CSS are indented with 4 spaces, and lines are at most 120 characters where HTML allows it
  - The pages look the same as before

### B-022 Checks on GitHub

- **Type:** ci
- **Priority:** P2
- **Estimate:** 2
- **Requirements:** none (project setup)
- **From idea:** Run the tests, formatter and linter on GitHub for every pull request
- **Depends on:** none
- **Description:** GitHub runs the same checks the agent runs, so a pull request shows whether they pass before it is merged.
- **Acceptance criteria:**
  - A pull request runs the tests, formatter, linter and security audit, and shows the result
  - A failing test makes the check fail

### B-023 Unused sample pictures

- **Type:** chore
- **Priority:** P3
- **Estimate:** 1
- **Requirements:** none (cleanup)
- **From idea:** Remove the unused sample pictures `test_1` to `test_4`
- **Depends on:** none
- **Description:** The homepage used these pictures before it showed real plants. They still go into the image.
- **Acceptance criteria:**
  - The four files are gone from `root/app/www/imgs`, and nothing links to them

### B-024 Container page check

- **Type:** test
- **Priority:** P2
- **Estimate:** 5
- **Requirements:** none (project setup)
- **From idea:** Add a repeatable check that opens every page and submits every form in the built container
- **Depends on:** none
- **Description:** A script that starts the built image and tries every page and form. Sprint 01 did this by hand, and its retrospective asked for it.
- **Acceptance criteria:**
  - One command starts a throwaway container, opens every page, submits every form and reports what failed
  - It never touches the user's own data
