# Sprint 03: Daily Reminders and Deleting

| Field | Value |
| --- | --- |
| Status | Ready to merge |
| Branch | `sprint/03-reminders-and-deleting`, cut from `main` at `399f9fe` |
| Planned | 2026-12-25 |
| Approved | 2026-12-25 (D-022) |
| Review passed | 2026-12-25 |
| Version | v0.3.0 → v0.4.0 |
| Points | planned 13 (capacity about 20); completed 13 |
| Sprint goal | The app sends one list a day of what needs doing through ntfy, and plants, areas and tasks can be deleted |
| Traceability | F-15, F-16, NF-6, AC-12, D-009, D-010, D-021 |
| Carried in | No unfinished items. Retro actions from sprint 02: save test output outside the project folder and read `git status` before each squash commit (applies to every item here); the repeatable container check stays B-024 |
| Not in this sprint | The calendar (B-015), checks on GitHub (B-022), a Done button on notifications (B-019), an archive for finished plants, email or other notification services |

<!-- Status values: Planned → In progress → In review → Ready to merge → Released (or Merged, when there is no release). -->

## Why this sprint

Repeating tasks now know when things are due, but only show it when someone opens the app. A daily message fixes that.
Deleting is the biggest gap left in everyday use: today a mistaken plant, area or task stays forever.
These are the first three items in Ready.

## Plan decisions for the user

Questions the plan depends on, each with the agent's recommendation. The user can approve them all "as recommended"
or answer each one. Record the answers as decisions.

| ID | Question | Recommendation |
| --- | --- | --- |
| S03-Q1 | What goes in the daily list? | Overdue tasks, tasks due today, and seeding: once when its range opens and again on its last day. Tasks due later and tasks without a date are left out. Nothing is sent on a day with nothing to list |
| S03-Q2 | When is it sent, and what if that fails? | At a time you pick, starting at 8:00 AM, in the container's time zone (`TZ`). If the container was off or ntfy could not be reached, it keeps trying until midnight, then waits for the next day's list. Turning it on after today's time starts tomorrow |
| S03-Q3 | What does the ntfy setup ask for? | Server address, topic, and an optional access token for servers that need one. The app suggests a long random topic, because anyone who knows a topic's name on ntfy.sh can read it. Plain `http://` addresses are allowed, for servers at home. The token is kept in the app's database and never shown again |
| S03-Q4 | Should tapping the message open the app? | Yes. Settings has an optional address for the app, filled in with the one you are using at the time. Left blank, tapping only opens ntfy |
| S03-Q5 | What does deleting a task do? | Deleting a repeating task stops it, and keeps the record of the times it was done. A completed one-time task can be deleted too, and the plant keeps its last watered and fertilized dates. A plant's own seeding task is removed by clearing the plant's seeding dates, as now |
| S03-Q6 | Is deleting permanent? | Yes, after a question that says what else goes, such as "4 tasks, 6 log entries and 5 pictures". An archive for finished plants can come later as its own item |
| S03-Q7 | Add more to reach the usual 20 points? | No. These three make a complete release. The calendar (B-015, 5 points) and checks on GitHub (B-022, 2 points) would fit if you want them now |

## Items

Work in this order. Status is tracked on `KANBAN.md`; this table records what proves each item is done.

| ID | Title | Type | Points | Branch | Evidence of done |
| --- | --- | --- | --- | --- | --- |
| B-012 | ntfy settings | feat | 3 | `feat/ntfy-settings` | 139 tests passed, with 32 new ones for the settings, the token and every kind of failure; test messages received by a real ntfy server that needs a token, sent from the built container |
| B-013 | Daily ntfy list | feat | 5 | `feat/daily-ntfy-list` | 151 tests passed, with 12 new ones for what is listed, sending once, trying again and long lists; in the built container one list arrived at the chosen time after the ntfy server had been off, and not again after a restart |
| B-014 | Plant, area and task deletion | feat | 5 | `feat/plant-area-and-task-deletion` | 159 tests passed, with 8 new ones for what goes and what stays; a task, a plant with a picture and an area deleted in a browser in the built container, after the question was first answered with no |

## Acceptance criteria

Copied from the backlog when the sprint is planned, then ticked during the review. Criteria marked "Approved" were added with this plan.

### B-012 ntfy settings

- [x] A server address and topic can be saved, for a private server or for ntfy.sh
- [x] A test message reaches the topic, and a failure shows what went wrong
- [x] Approved 2026-12-25 (S03-Q3): a server that needs an access token works with one, and no page ever shows the saved token
- [x] Approved 2026-12-25 (S03-Q3): an invalid address or topic is refused with a reason, and the app suggests a random topic
- [x] Approved 2026-12-25: the daily message can be turned off without losing the settings, and nothing is sent until it is set up

### B-013 Daily ntfy list

- [x] The message is sent once a day, as one list and not one message per task
- [x] Restarting the container does not send the same day's list twice
- [x] With three tasks due, one message lists all three (AC-12)
- [x] Approved 2026-12-25 (S03-Q1): the list holds overdue tasks, tasks due today and seeding ranges that open or close today, and nothing is sent when there are none
- [x] Approved 2026-12-25 (S03-Q2): the list is sent at the chosen time in the container's time zone, without anyone opening the app
- [x] Approved 2026-12-25 (S03-Q2): after a failure it is tried again the same day, and the reason is in the container's log
- [x] Approved 2026-12-25: a list too long for one message is shortened, and says how many more tasks there are
- [x] Approved 2026-12-25 (S03-Q4): tapping the message opens the app when its address is set

### B-014 Plant, area and task deletion

- [x] Deleting asks first and says what else will be removed
- [x] Deleting a plant removes its tasks, its log and its picture files
- [x] Deleting an area keeps its plants, which then have no area
- [x] Approved 2026-12-25 (S03-Q5): deleting a repeating task stops it, and its completed tasks stay
- [x] Approved 2026-12-25 (S03-Q5): a completed one-time task can be deleted, and the plant's last watered and fertilized dates stay

## Risks and dependencies

| Risk or dependency | Effect | Plan |
| --- | --- | --- |
| New dependencies | none | PHP's curl and the base image's own service manager are enough |
| Nothing in the container runs on a schedule | The list could not be sent without a visitor | Add a small service in `root/custom-services.d/` that runs a PHP script every minute. The script decides whether a list is due |
| Database changes | Existing gardens must keep their data | One new migration, `007`, that only adds. The upgrade test covers it |
| Sending twice or not at all | Annoying, or a missed day | Save the day as sent only after ntfy accepts the message. If its answer is lost on the way, one repeat is possible |
| The container's time zone defaults to UTC | Messages at the wrong hour | Settings shows the container's current time and zone next to the time field, and the README explains `TZ` |
| The database is open in the service and a page at once | "Database is locked" errors | Use the app's own connection, which already waits up to 5 seconds, and keep no transaction open while sending |
| Picture files are not in the database | Files left behind, or lost when deletion fails | Delete the rows first, then the files |
| Deleting cannot be undone | Lost data | Ask first, and check the form's token as every form does |
| This environment may not reach ntfy.sh or Scythe's server | The real thing is not proven here | Test against a real ntfy server started locally if it can be installed, or else a stand-in. Scythe checks their own server with the test button |

## Expected version bump

MINOR, 0.3.0 → 0.4.0, because the sprint adds features and nothing breaks.

## Verification commands

The exact commands that prove this sprint works, so the user can run them too.

```
composer install && npm install
vendor/bin/phpunit tests
vendor/bin/php-cs-fixer fix --dry-run --diff && vendor/bin/phpstan analyse
npm run lint
composer audit && npm audit --audit-level=moderate
docker build -t whats-growing-on .
docker run --rm -p 8080:80 -e TZ=America/New_York -v whats-growing-on-data:/app/data whats-growing-on
```

---

## Checkpoints

One row per working session. Keep entries short and factual.

| Date | Done since last checkpoint | Next | Blockers / decisions needed | Goal confidence |
| --- | --- | --- | --- | --- |
| 2026-12-25 | Sprint planned | Waiting for approval | Plan approval | Not assessed |
| 2026-12-25 | Plan approved; all three items built, reviewed and prepared for release | Pull request from the user | None | High |

## Review

- **Date:** 2026-12-25
- **Outcome:** Accepted with items left to verify

| Check | Result | Notes |
| --- | --- | --- |
| Acceptance criteria, every item | Pass | Each one checked by a test, and the main flows in the built container |
| Test suite | Pass | 160 tests, 452 assertions |
| Formatter | Pass | PHP-CS-Fixer, ESLint and shfmt have nothing to change |
| Linter | Pass | PHPStan level 6, ESLint and ShellCheck report nothing |
| Full diff read (style, debug code, secrets) | Pass | New HTML has some lines over 120 characters, like the rest, which is B-021 |
| Security audit | Pass | `composer audit` and `npm audit` found nothing |
| Branch and commit rules | Pass | One squash commit for each item, in the hook's format |
| README and docs up to date | Pass | |
| KANBAN.md matches reality | Pass | B-012 stays in Verify, the other two are in Done |
| Checks that could not run here | 2 | The user's own ntfy server is not reachable from here. The container ran without its IPv6 line (K-004) |

### Problems found and fixed

Found by the checks and the automatic review on the pull request, after the first review:

- Deleting a completed one-time task lost its date when a later one was reopened. Fixed in `fix(tasks): lost care date after deleting a
  task`, with a second migration, `008`
- GitHub could not download the base image from `lscr.io`. Fixed in `fix(docker): refused image builds`

Container check: a garden made with the 0.3.0 image was opened with the new image on the same volume, and its plants, tasks, log and
pictures were still there. A real ntfy server that needs a token ran beside it. The list arrived once after that server had been off,
and not again after a restart. Deleting was done in a browser, and the pages fit a phone's width.

### Left for the user to verify

- B-012: on the settings page, enter your own ntfy server and topic, press "Save and send a test", and check that the message arrives

### Carried over

- none

## Retrospective

### What worked

- Running a real ntfy server beside the app checked the token and every error for real, not only against the tests' stand-in
- One function decides whether a list is due, so odd times could be tested without waiting for them

### What did not work

- The checks in the container are still done by hand, for the third sprint in a row

### Improvement actions

Carried into the next sprint's plan.

| Action | Owner | Due | Status |
| --- | --- | --- | --- |
| Save test output outside the project folder, and read `git status` before each squash commit | Agent | Sprint 03 | Done |
| Build the repeatable container check, B-024 | Agent | When planned | Open |

### Added to LESSONS.md

- Trying notifications against a real ntfy server, and custom services in the image
