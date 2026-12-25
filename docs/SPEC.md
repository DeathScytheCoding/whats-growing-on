# What's Growing On? — Specification

| | |
| --- | --- |
| **Purpose** | The source of truth for what this project is, what it must do, and how we know it works |
| **Version** | 1.2 |
| **Date** | 2026-12-25 |
| **Status** | In development. Approved on 2026-12-24 (D-012, D-015); 1.1 adds the details of D-014, and 1.2 those of D-021 |

## How to use this document

- This document is authoritative. If work needs to differ from it, do not silently diverge: record the decision in
  [DECISIONS.md](DECISIONS.md) and update this document in the same change.
- Requirement keywords: **MUST** (required), **SHOULD** (expected; may be deferred with a logged reason), **MAY** (optional).
- Every requirement has an ID (`F-1`, `NF-2`, `AC-3`) so backlog items, sprint plans, tests and decisions can refer to it.
- Anything marked **[LATER]** is out of scope for now. Do not build it, but do not make choices that block it.
- Raise the version and date in the table above whenever requirements change, and name the decision that changed them.

## 1. Objective

What's Growing On? is an open-source gardening planner and task scheduler. It keeps track of what is planted, where, how each
plant is doing, and what needs doing next. It runs as one Docker container on the user's own server.

### 1.1 Users

Home gardeners who run the app themselves and open it in a browser on a computer or phone.

### 1.2 Non-goals

- Accounts or sign-in. Anyone who can reach the app can change it, so it belongs on a trusted network.
- A hosted service.

## 2. Functional requirements

### 2.1 In the app today

| ID | Requirement | Level |
| --- | --- | --- |
| F-1 | First-time setup asks for a location and units. The homepage and weather page lead to it until it is done, and settings can change both later | MUST |
| F-2 | Areas can be added and edited, with a name, light level and notes | MUST |
| F-3 | Plants can be added and edited, with a name, scientific name, cultivar, date acquired, area and notes | MUST |
| F-4 | Tasks can be added, edited, completed and reopened, with a title, description, type, plant and due date. Completing a water or fertilize task updates the plant's last watered or fertilized date, and reopening it restores the earlier one | MUST |
| F-5 | Each plant has a log of dated entries with height, width, a picture and notes, which can be added, edited and deleted | MUST |
| F-6 | The homepage shows plants or areas, 8 to a page, and opens on areas when there are more than 8 plants. Plant cards show the height, picture, next task, and when the plant was last watered and fertilized | MUST |
| F-7 | The homepage sidebar lists up to 7 tasks that are overdue, due within the week or in a date range that is open now (D-018), and how many more there are | MUST |
| F-8 | The homepage shows today's weather for the saved location, and the weather page shows 7 days | MUST |
| F-9 | Sizes, temperatures and rainfall are shown in the preferred units | MUST |
| F-10 | The database is created and updated when the container starts, without losing data | MUST |
| F-11 | Plants store a duration from seed to harvest, a seed date or date range that can come back every year, and every date they were planted | SHOULD |
| F-12 | Tasks can repeat along the plant's timeline, with a start offset, interval, duration and end offset (D-006, D-007). Only the next task exists at a time, tasks that start at the seed date wait until the plant is marked planted, and a task with no duration repeats forever (D-014) | SHOULD |
| F-13 | A seeding date range repeats every year and opens a task to record when the user planted (D-008). It is overdue once the range closes, until it is marked planted or skipped for that year (D-014) | SHOULD |
| F-14 | Tasks have categories, each starting with the schedule that suits it: seeding with a yearly range, fertilizing with offsets, watering with a date and interval, and general with one time. Any task can use another schedule (D-014) | SHOULD |
| F-15 | The app sends one daily list through ntfy, to the user's own server or ntfy.sh, at a time the user picks (D-009, D-010). It holds overdue tasks, tasks due that day, and date ranges that open or close that day. Nothing is sent on a day without any, and a list that fails is tried again until midnight (D-021) | SHOULD |
| F-16 | Plants, areas and tasks can be deleted for good, after a question that says what else goes. Deleting an area keeps its plants, and deleting a repeating task keeps the record of when it was done (D-021) | SHOULD |

### 2.2 Planned

Approved on 2026-12-24 (D-015), except those marked **[LATER]**.

| ID | Requirement | Level |
| --- | --- | --- |
| F-17 | The calendar shows real tasks for any month | SHOULD |
| F-18 | **[LATER]** Users can make their own task categories | MAY |
| F-19 | **[LATER]** A set of tasks can be saved and added to a plant at once | MAY |
| F-20 | **[LATER]** Household Hub can read this app's due tasks | MAY |
| F-21 | **[LATER]** Tasks can be completed from a notification | MAY |

## 3. Non-functional requirements

Performance, security, privacy, platforms, accessibility, reliability.

| ID | Requirement | Level |
| --- | --- | --- |
| NF-1 | The app runs as one Docker container, and everything the user saves is under `/app/data` | MUST |
| NF-2 | Every form is protected against being submitted by another website | MUST |
| NF-3 | Pictures are kept outside the web root and redrawn when uploaded, which removes the location phones store in them | MUST |
| NF-4 | Only the saved coordinates and place searches are sent to Open-Meteo, and the pages link to it as its licence asks | MUST |
| NF-5 | Every other feature keeps working when the weather service cannot be reached | MUST |
| NF-6 | Notifications go only to the server the user chose | MUST |

## 4. Acceptance criteria

How each requirement is proven. Weakening any of these needs a Decisions Log entry.

| ID | Criterion | Proves |
| --- | --- | --- |
| AC-1 | On an empty database the homepage leads to setup, and opens normally once setup is saved | F-1, F-10 |
| AC-2 | A plant saved with an area appears on the homepage and under that area on the plants page | F-2, F-3, F-6 |
| AC-3 | Completing a water task sets the plant's last watered date, and reopening it puts the earlier date back | F-4 |
| AC-4 | A log entry's height and picture appear on the plant's homepage card | F-5, F-6 |
| AC-5 | A size typed in inches shows as the same size in centimetres after the units change | F-5, F-9 |
| AC-6 | A form sent without the right token is refused and changes nothing | NF-2 |
| AC-7 | With no connection to Open-Meteo, the homepage still loads and says the weather is unavailable | F-8, NF-5 |
| AC-8 | A plant can be saved with a 90-day duration and a seeding range, and both show when it is opened again | F-11 |
| AC-9 | A 90-day plant with a start offset of 14 days, an interval of 28 and an end offset of 7 gets tasks on days 14, 42 and 70 only | F-12 |
| AC-10 | A repeating task not done by its cutoff is gone the next day, and is never shown as overdue after it | F-12 |
| AC-11 | A range of March 15 to April 10 opens a planting task on March 15 each year | F-13 |
| AC-12 | With three tasks due, the user gets one message listing all three | F-15 |
| AC-13 | On a fixed schedule with tasks on days 14, 42 and 70, doing the first on day 50 makes day 70 the next | F-12 |
| AC-14 | Changing the planted date or the duration moves the next due date and the cutoff, and completed tasks keep their dates | F-12 |
| AC-15 | Planting again replaces last season's unfinished repeating tasks, and both planted dates are kept | F-13 |
| AC-16 | A task in any category can be switched to any schedule, and tasks from before 0.3.0 stay one-time tasks | F-14 |
| AC-17 | Restarting the container after the day's list was sent does not send it again | F-15 |
| AC-18 | A list that could not be sent goes out the same day once the server answers | F-15 |
| AC-19 | Deleting a plant removes its tasks, log and picture files, and deleting its area does not remove the plant | F-16 |

## 5. Architecture

- **Container:** built on the LinuxServer nginx image, which brings nginx and PHP-FPM. `root/` is copied over its file system.
- **Pages:** `root/app/www/` holds one PHP file per page. Shared code is in `root/app/lib/`, outside the web root.
- **Tasks:** `lib/schedule.php` holds the date arithmetic and `lib/tasks.php` saves the results. Pages and the
  daily list bring tasks up to date when they start.
- **Notifications:** the `daily-list` service in `root/custom-services.d/` runs `root/app/bin/send-daily-list.php` every minute.
  `lib/daily_list.php` decides whether a list is due, and `lib/ntfy.php` sends it.
- **Database:** one SQLite file at `/app/data/whats-growing-on.sqlite`. Every page uses the connection in `lib/db.php`.
- **Migrations:** numbered SQL files in `root/app/migrations/`, run once each when the container starts.
- **Pictures:** JPEG files in `/app/data/pictures`, sent to the browser by `picture.php`.
- **Outside services:** Open-Meteo for weather and place search, jsDelivr for Bootstrap, and the ntfy server
  that the user chose, if any.

## 6. Later

Ideas and requirements kept for after the current scope, marked **[LATER]**.

- **[LATER]** Custom categories (F-18), saved task sets (F-19), a task feed for Household Hub (F-20) and a Done button on
  notifications (F-21)
