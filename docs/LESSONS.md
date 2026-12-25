# What's Growing On? — Lessons

> What hurt while working here, so no agent has to learn it twice. Every agent reads this before planning a sprint
> or starting work, and the retrospective adds to it. Keep entries short and concrete: name the file, command or API.
> If a lesson stops being true, remove it during a retrospective and say so in that sprint's retro.

## Landmines

Things in this codebase that look wrong or harmless but break something if changed.

- `root/app/www/.user.ini` sets `post_max_size` to 0 on purpose. With a limit, an upload over it made nginx hang for 60 seconds.
  The size check is in `lib/pictures.php`.
- A migration that has run never runs again, so editing one changes nothing for existing users. Add a new numbered file.
  There is no `002`; the next file is `004`.
- Deleting a plant's row also deletes its log rows, but not its picture files in `/app/data/pictures`. Whatever deletes plants must
  call `delete_picture()` for each one.

## Pitfalls and workarounds

Problems that come up again, and the way around them.

- PDO's `execute([...])` binds every value as text. SQLite never matches text with the result of an expression such as
  `COALESCE(location_id, 0)`, so write `CAST(? AS INTEGER)` there.
- `FROM lscr.io/linuxserver/nginx:latest` moves to new Alpine and PHP versions. It dropped the `php82` packages once, which broke the
  build. Use the PHP that the base image runs, on `127.0.0.1:9000`, and add no PHP packages.
- PHP-CS-Fixer never adds `declare(strict_types=1)` to a file that contains HTML, and does not report it as missing. Add it by hand to
  every new page.
- PHP-CS-Fixer moves a second statement in a PHP tag to its own line at the left edge, as in `<?php require ...; render_nav(...); ?>`.
  Put one statement in each tag inside HTML.
- `db()` and `size_unit()` remember their first result for the whole process. Tests that use them need
  `#[RunTestsInSeparateProcesses]`, or they see the last test's data.
- Two of these containers with `--network host` fight over PHP's port 9000, and one silently answers for the other. Run one at a time.
- Open-Meteo answers 429 when asked too often, for example by repeated container checks. Wait a few seconds and run the check again.

## Dead ends (don't retry)

Approaches that were tried and failed, with the reason, so they are not tried again.

- none yet
