# Changelog

All notable changes to What's Growing On?, newest first, written for people who use it.
This project uses [semantic versioning](https://semver.org).

Versions up to 0.1.8 were written down afterwards, from the commits. Their names in the commits have a leading zero from 0.1.1 on,
such as "v0.1.08" for 0.1.8.

## [0.4.0] - 2026-12-25

### Added

- One message a day with everything that needs doing, sent through your own ntfy server or ntfy.sh at a time you choose
- Notification settings, with a button that sends a test message and says what went wrong if it fails
- Buttons to delete plants, areas and tasks. The app says what else goes before you confirm

## [0.3.0] - 2026-12-24

### Added

- Repeating tasks that follow a plant, such as fertilizing from 2 weeks after planting, every 4 weeks, until 1 week before harvest
- Repeating tasks that start on a date, and tasks that come back every year in a date range
- A choice for each repeating task to count from when it was last done or to keep fixed dates
- Days to harvest and seeding dates for each plant. A task to plant it appears when it is time, once or every year
- Every date a plant was planted, which its repeating tasks count from
- A seeding category for tasks, and a starting schedule for each category
- "Skip this year" for tasks with a yearly date range
- A list of tasks that are waiting or finished

### Changed

- The homepage's to-do list also shows tasks whose date range is open now

## [0.2.0] - 2026-12-24

### Added

- First-time setup, which asks for your location and units, and a settings page to change them
- Live weather on the homepage, and a 7-day forecast page
- A homepage with your real plants or areas, 8 to a page, and pop-ups with each plant's and task's details
- The tasks due this week in the homepage sidebar
- Areas, plants and tasks that you can add and edit on the plants page, and tasks that you can complete and reopen
- A log for each plant with its sizes, pictures and notes

### Changed

- Areas are a sidebar on the plants page instead of a page of their own
- Tasks are on the plants page, and are due on a day without a time

### Fixed

- The Docker image builds again with the current LinuxServer nginx image

### Removed

- The separate to-do page

## [0.1.8] - 2026-03-14

### Added

- The pages, styles and pictures from 0.0.8, now running on the new container with nginx, PHP and SQLite working together

## [0.1.7] - 2026-03-14

### Added

- A SQLite database, created and updated when the container starts

## [0.1.6] - 2026-03-14

### Changed

- The container is built on the LinuxServer nginx image

### Fixed

- The container starts and serves its page

## [0.1.5] - 2026-03-13

### Changed

- The container uses nginx on Alpine Linux instead of Apache

## [0.1.4] - 2026-03-12

### Changed

- The Docker image builds again, but Apache does not run correctly in it

## [0.1.3] - 2026-03-12

### Added

- A startup script that sets the user and group the container runs as

## [0.1.2] - 2026-03-08

### Changed

- The container no longer tries to run as a user without root access

### Fixed

- The Docker image builds

## [0.1.1] - 2026-03-08

### Added

- Support for running the container as a user without root access

## [0.1.0] - 2026-03-08

The start of a full rewrite of the app.

### Removed

- The pages from 0.0.8, until they return in 0.1.8

## [0.0.8] - 2025-08-28

### Added

- A form on the plants page that adds a location to the database
- A Docker image

## [0.0.7] - 2025-05-30

### Added

- The start of an "add new location" button on the plants page

## [0.0.6] - 2025-05-29

### Changed

- The pages are PHP files instead of plain HTML

## [0.0.5] - 2025-05-24

### Added

- A plants page

## [0.0.4] - 2025-05-21

### Added

- A basic calendar page
- A weather page

## [0.0.3] - 2025-05-20

### Added

- A to-do page

## [0.0.2] - 2025-05-17

### Added

- The first design of the homepage
