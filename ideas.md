# Ideas

What is left to build in What's Growing On?, and what has been decided so far. Checked against the `2026-rewrite` branch on December 25, 2026.

Each idea is marked with where it came from:

- **Scythe**: Scythe asked for it or confirmed it.
- **Suggested**: Claude proposed it and Scythe has not confirmed it yet.

## At a glance

| Idea | From | State |
|---|---|---|
| [Plant log](#plant-log) | Scythe | Built, waiting to merge in [PR 7](https://github.com/DeathScytheCoding/whats-growing-on/pull/7) |
| [Repeating tasks](#repeating-tasks) | Scythe | Designed, not started |
| [Yearly seeding](#yearly-seeding) | Scythe | Designed, not started |
| [Task categories](#task-categories) | Scythe | Designed, not started |
| [ntfy notifications](#ntfy-notifications) | Scythe | Wanted, details open |
| [Custom categories](#custom-categories) | Scythe | Later |
| [Deleting things](#deleting-plants-areas-and-tasks) | Suggested | Not started |
| [Working calendar](#calendar) | Suggested | Page is a mock-up |
| [Saved task sets](#saved-task-sets) | Suggested | Later |
| [Household Hub](#household-hub) | Scythe | Only an idea |

Suggested order: merge the plant log, then build repeating tasks, yearly seeding and the built-in categories together, since they share database changes. ntfy comes next, because reminders are most useful once tasks repeat.

## Plant log

**Scythe.** A journal of each plant's size, pictures and notes. PR 7 adds it to the plant's page and shows the latest height and picture on the homepage.

## Repeating tasks

Tasks happen once today. The goal is a task that follows the plant's own timeline, such as "fertilize from 2 weeks after planting, every 4 weeks, until 1 week before harvest".

### On the plant

**Scythe:**

- **Duration:** days from seed to harvest, such as 90.
- **When to seed:** a date or a date range.
- **Date planted:** set when you mark the seed planted.

### On the task

**Scythe.** Each value can be a number or a variable taken from the plant, so the same task works for any plant.

| Field | Example | Could also be |
|---|---|---|
| Starts at | Seed date (variable) | A fixed date |
| Start offset | 2 weeks | Any length, or none |
| Interval | 4 weeks | Any length |
| Duration | Full plant duration (variable) | A number of days |
| End offset | 1 week | Any length, or none |

Marking the seed planted anchors every task that uses variables.

The task ends at the duration minus the end offset. A reminder that would fall after that never appears.

### Example

A 90-day plant, with a start offset of 14 days, an interval of 28 and an end offset of 7. The cutoff is day 90 - 7 = 83.

| Day | Fertilize? |
|---|---|
| 14 | Yes |
| 42 | Yes |
| 70 | Yes |
| 98 | No, it is past day 83 |

This assumes each one is done on its due day.

### Suggested details

- **Count the interval from when the task was last done.** Fertilizing a week late then moves the next one back a week, instead of putting two close together.
- **Create only the next task.** Completing one creates the following one, so missed tasks don't pile up.
- **Wait for planting.** Until the seed is marked planted, its tasks show on the plant as "starts 2 weeks after seeding" and stay out of the to-do list.
- **Keep variables linked.** Correcting the planted date, or changing 90 days to 100, moves the next due date and the cutoff. Completed tasks keep their dates.
- **Allow a blank duration.** Houseplants and perennials have no harvest, so their tasks keep repeating.

## Yearly seeding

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

## Task categories

**Scythe.** Categories such as seeding and fertilizing, each with a setup that suits it.

**Suggested:** keep what a task is (its category) separate from when it happens (its schedule). A category only picks the schedule you start with, and you can switch it.

| Schedule | How it works |
|---|---|
| Offsets | Start offset, interval, duration and end offset, as above |
| Yearly range | The same date range every year |
| Date and interval | Starts on a set date and repeats |
| One time | What tasks do today |

Suggested built-in categories are seeding (yearly range), fertilizing (offsets), watering and general. Watering, fertilizing and general already exist as task types.

### Custom categories

**Scythe, for later.** People make their own categories to track anything they like, choosing offsets, ranges, or specific dates with intervals.

### Saved task sets

**Suggested, for later.** Save a group of tasks, such as "Tomato care", and add them all to a new plant at once.

## ntfy notifications

**Scythe** wants [ntfy](https://ntfy.sh) support, which sends notifications to a phone or computer. Everything below is **suggested**.

- **Settings:** server address (ntfy.sh or your own), topic, optional access token, time of day, and a button that sends a test.
- **What to send:** one daily message listing tasks that are due or overdue, and nothing on days with no tasks. Tapping it opens the app.
- **Also useful:** a message when a seeding range opens, and a last call before it closes.
- **Later:** a "Done" button on the notification. ntfy supports this, but the phone must be able to reach the app, and the app needs a safe way to accept the request.

Things to plan for:

- The container needs something that runs on a schedule. The app only does work when a page is opened today.
- The app must remember what it sent, so a restart doesn't send it twice.
- The container's time zone must be set correctly, or messages arrive at the wrong hour.
- On ntfy.sh, anyone who knows a topic's name can read it, so the app should suggest a long random one. See [ntfy's publishing guide](https://docs.ntfy.sh/publish/).

## Smaller gaps

### Deleting plants, areas and tasks

**Suggested.** The app can add and edit these but not delete them. Deleting a plant also deletes its tasks and log, so it should ask first. Once PR 7 is merged, it must remove the plant's picture files too. An archive option would keep the history of plants that are finished.

### Calendar

**Suggested.** `calendar.php` is a mock-up of May 2025 with sample tasks. It should show real tasks for any month, and repeating tasks and seeding ranges once those exist.

## Household Hub

**Scythe, only an idea.** Scythe's Household Hub project may someday show this app's due tasks. It would need a small read-only API. This app has no sign-in, so the API would need its own access token.

## Questions to settle

1. Should the interval count from when the task was last done, or stay on a fixed schedule? Suggested: last done.
2. If a task is still not done when the cutoff passes, should it disappear or stay overdue? Suggested: disappear, since fertilizing that close to harvest is what the end offset prevents.
3. Will ntfy use ntfy.sh or your own server? Suggested: support both.
4. Should reminders be one daily message or one per task? Suggested: one daily message.

## Already done

These board items are in `2026-rewrite`:

- **Homepage:** plants or areas with 8 per page, opening on areas when there are more than 8 plants; plant cards; plant and task pop-ups; the add plant button; the 7-task sidebar; and live weather with a forecast page.
- **Plants page:** the areas sidebar, the add plant pop-up, and creating, editing and completing tasks. It replaced the locations and tasks pages.
- **Setup and database:** preferences, first-time setup, a settings page, task due dates without a time, and task completion.

## Notes for building

- `tasks.recurrence_rule` and the `task_occurrences` table exist but nothing uses them. Repeating tasks need proper columns for the fields above.
- Plants store only the date they were acquired. Duration, seeding range and planted dates are all new.
- Database changes go in a new numbered file in `root/app/migrations`. Files that have already run are not run again.
