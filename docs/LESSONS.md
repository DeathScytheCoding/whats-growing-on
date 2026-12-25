# What's Growing On? — Lessons

> What hurt while working here, so no agent has to learn it twice. Every agent reads this before planning a sprint
> or starting work, and the retrospective adds to it. Keep entries short and concrete: name the file, command or API.
> If a lesson stops being true, remove it during a retrospective and say so in that sprint's retro.

## Landmines

Things in this codebase that look wrong or harmless but break something if changed.

- `root/app/www/.user.ini` sets `post_max_size` to 0 on purpose. With a limit, an upload over it made nginx hang for 60 seconds.
  The size check is in `lib/pictures.php`.
- A migration that has run never runs again, so editing one changes nothing for existing users. Add a new numbered file.
  There is no `002`.
- Deleting a plant's row also deletes its log rows, but not its picture files in `/app/data/pictures`. Always delete plants with
  `delete_plant()` in `lib/deletion.php`, which removes both.
- A repeating task is one open row in `tasks` plus a completed row for each time it was done, all with the same `series_id`. There
  must never be two open rows in a series. `complete_task()` and `reopen_task()` take care of that, so never change `status` directly.
- `due_date`, `ends_on` and `status` of repeating tasks are worked out by `reschedule()`. Code that changes a planted date or a plant's
  duration must call `reschedule_plant()` afterwards, and code that changes seeding dates must call `update_seeding_task()` first.
- Only the daily list runs in the background. A page that reads tasks must call `refresh_tasks()` first, or it shows yesterday's
  to-do list.

## Pitfalls and workarounds

Problems that come up again, and the way around them.

- PDO's `execute([...])` binds every value as text. SQLite never matches text with the result of an expression such as
  `COALESCE(location_id, 0)`, so write `CAST(? AS INTEGER)` there.
- Keep the base image on `ghcr.io`. The same image on `lscr.io` answers builds on GitHub with 429, too many requests.
- `FROM ghcr.io/linuxserver/nginx:latest` moves to new Alpine and PHP versions. It dropped the `php82` packages once, which broke the
  build. Use the PHP that the base image runs, on `127.0.0.1:9000`, and add no PHP packages.
- PHP-CS-Fixer never adds `declare(strict_types=1)` to a file that contains HTML, and does not report it as missing. Add it by hand to
  every new page.
- PHP-CS-Fixer moves a second statement in a PHP tag to its own line at the left edge, as in `<?php require ...; render_nav(...); ?>`.
  Put one statement in each tag inside HTML.
- `db()` and `size_unit()` remember their first result for the whole process. Tests that use them need
  `#[RunTestsInSeparateProcesses]`, or they see the last test's data.
- Two of these containers with `--network host` fight over PHP's port 9000, and one silently answers for the other. Run one at a time.
- Open-Meteo answers 429 when asked too often, for example by repeated container checks. Wait a few seconds and run the check again.

- A script that checks the container must use the same time zone as the container (`TZ`), or "today" differs near midnight.
- Cloud agent sessions cannot reach jsDelivr. For browser checks, run `npm pack bootstrap@5.3.6` outside the project and serve its files
  for those addresses.
- To try notifications for real, run `binwiederhier/ntfy serve` on the same Docker network as the app. Read a topic with
  `curl "http://localhost:<port>/<topic>/json?poll=1"`.
- The base image starts every file in `/custom-services.d` as a service and restarts it when it ends. The files must be owned by root
  and need `with-contenv`, or the script does not see `TZ`.
- Save screenshots and other test output outside the project folder. `git add -A` once committed two of them.

## Dead ends (don't retry)

Approaches that were tried and failed, with the reason, so they are not tried again.

- none yet
