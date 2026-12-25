# What's Growing On?

An open-source gardening planner and task scheduler

## Features

- **Plants and areas:** keep track of what you grow and where it is planted.
- **Tasks:** plan seeding, watering, fertilizing and other jobs. Each category starts with a schedule that suits it, and
  completing a task updates its plant.
- **Repeating tasks:** fertilize from 2 weeks after planting, every 4 weeks, until 1 week before harvest, or repeat any task from a date.
- **Yearly seeding:** give a plant a range such as March 15 to April 10, and a task to plant it appears every year. The day you
  plant it starts that season's tasks.
- **Growing times:** save how long a plant takes to harvest, when to seed it, and every date you planted it.
- **Plant log:** record each plant's size, pictures and notes over time.
- **Deleting:** remove plants, areas and tasks you no longer need. The app says what else goes before you confirm.
- **Homepage:** see your plants, the tasks due this week and today's weather in one place.
- **Weather:** a 7-day forecast for your garden from [Open-Meteo](https://open-meteo.com/), with no account needed.
- **Daily reminders:** get one message a day with everything that needs doing, through your own [ntfy](https://ntfy.sh) server or ntfy.sh.
- **Your units:** inches and °F, or centimetres and °C.

The calendar page is still a mock-up. A real one is planned in the [backlog](docs/scrum/BACKLOG.md).

## Requirements

- [Docker](https://docs.docker.com/get-started/get-docker/)
- An internet connection in the browser, which loads Bootstrap from a CDN, and in the container for the weather

## Installation

```
docker run -d --name whats-growing-on -p 8080:80 -v whats-growing-on-data:/app/data ghcr.io/deathscythecoding/whats-growing-on:latest
```

To update, get the new image and replace the container. Your data stays in the volume.

```
docker pull ghcr.io/deathscythecoding/whats-growing-on:latest
docker rm -f whats-growing-on
docker run -d --name whats-growing-on -p 8080:80 -v whats-growing-on-data:/app/data ghcr.io/deathscythecoding/whats-growing-on:latest
```

| Image tag | What it is |
| --- | --- |
| `latest` | The current version, built each time `main` changes |
| `nightly` | The next version while it is being developed, built each time a sprint branch changes. It may have bugs, so give it its own volume |

## Usage

Open http://localhost:8080. The first visit asks for your location and units. After that:

1. Add your areas and plants on the **Plants** page.
2. Add tasks, and complete them there as you go.
3. Open a plant to add its size, a picture or a note to its log.

The app has no sign-in, so anyone who can open it can change it. Run it on a network you trust, and do not expose it to the internet.

## Configuration

Location, units and notifications are on the app's settings page. The container takes these options:

| Option | What it does |
| --- | --- |
| `-p 8080:80` | The port to open in the browser. Change the first number to use another one |
| `-v whats-growing-on-data:/app/data` | Where the database and pictures are kept. Without it they are lost when the container is removed |
| `-e TZ=America/New_York` | Your time zone, so that "today", overdue tasks and the time of the daily list are right. The default is UTC |
| `-e PUID=1000 -e PGID=1000` | The user and group that own the files, for when `/app/data` is a folder on your computer |

### Daily reminders

1. Install the [ntfy app](https://ntfy.sh) on your phone, or open your ntfy server in a browser.
2. On the settings page, enter your server's address and a topic, or keep the ones suggested. Add an access token if your server needs one.
3. Subscribe to the same topic in ntfy, then press "Save and send a test".

The list has overdue tasks, tasks due that day, and date ranges that open or close. No message is sent on a day with nothing to do.
If the server cannot be reached, the app tries again until midnight. `docker logs` shows what happened.

## Development

The foundation of this app was written entirely by hand. On December 24, 2026, the project started using agentic coding to
speed up development, so AI has added to that foundation but did not create it.

This project follows [dev-standards](https://github.com/DeathScytheCoding/dev-standards).
See `AGENTS.md` for how work is planned, written and released here.

To run the app from the code:

```
git clone https://github.com/DeathScytheCoding/whats-growing-on.git
cd whats-growing-on
docker build -t whats-growing-on .
docker run --rm -p 8080:80 -v whats-growing-on-data:/app/data whats-growing-on
```

Install the development tools with `composer install && npm install`. They need PHP 8.3 or newer, Composer, and Node.js 22.13 or newer.

| Task | Command |
| --- | --- |
| Run tests | `vendor/bin/phpunit tests` |
| Format | `vendor/bin/php-cs-fixer fix && npm run format` |
| Lint | `vendor/bin/php-cs-fixer fix --dry-run --diff && vendor/bin/phpstan analyse && npm run lint` |

The commands for the startup scripts are in `AGENTS.md`.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

[MIT](LICENSE)
