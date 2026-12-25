# Sprint 01: Standards Migration

| Field | Value |
| --- | --- |
| Status | Ready to merge |
| Branch | `sprint/01-standards-migration`, cut from `main` at `9b81c45` |
| Planned | 2026-12-24 |
| Approved | 2026-12-24 (D-005) |
| Review passed | 2026-12-24 |
| Version | v0.1.8 → v0.2.0 |
| Points | planned 20 (capacity 20); completed 20 |
| Sprint goal | The project is planned, written, checked and released the dev-standards way, and the app behaves as it did before |
| Traceability | dev-standards v1.3.1, `MIGRATE.md`. There is no spec yet; B-002 writes it |
| Carried in | none |
| Not in this sprint | New features; renaming functions (S01-Q2); re-indenting HTML and CSS; running the checks on GitHub |

<!-- Status values: Planned → In progress → In review → Ready to merge → Released (or Merged, when there is no release). -->

## Why this sprint

The 2026 rewrite is now in `main`, and the next work (repeating tasks, yearly seeding, ntfy) is large. Setting up the
rules, checks and backlog first means that work is planned and tested from the start.

The code has no tests, so B-005 comes before B-004: the formatter also turns on PHP's strict types, which can change
how the app behaves.

## Plan decisions for the user

Questions the plan depends on, each with the agent's recommendation. The user can approve them all "as recommended"
or answer each one. Record the answers as decisions.

| ID | Question | Recommendation |
| --- | --- | --- |
| S01-Q1 | May I add the development tools listed under "Risks and dependencies"? | Yes. They are only for development and are not in the Docker image. Vitest is left out, because PHPUnit is the project's one test framework |
| S01-Q2 | The PHP rules ask for `camelCase`, but nearly all of the app's functions are `snake_case`. Rename them now? | No. Keep this sprint free of code changes the tools don't need, and consider the rename as its own item later. It is in `IDEAS.md` |
| S01-Q3 | Today's features have no version yet. Release them as 0.2.0 with this sprint, though a migration normally makes no release? | Yes, as you already agreed |

## Items

Work in this order. Status is tracked on `KANBAN.md`; this table records what proves each item is done.

| ID | Title | Type | Points | Branch | Evidence of done |
| --- | --- | --- | --- | --- | --- |
| B-001 | Dev standards setup | chore | 3 | `chore/dev-standards-setup` | FIXED sections compared with the template: identical; hook rejected the bad message and accepted the good one |
| B-002 | Project documents | docs | 5 | `docs/project-documents` | Six documents in the standard layout; each section of `ideas.md` copied into B-008 to B-019; no links to `ideas.md` left |
| B-003 | Formatter and linter setup | build | 3 | `build/formatter-and-linter-setup` | PHPStan level 6: no errors, no ignores, no baseline; ShellCheck clean; both audits found nothing; image built without the tools |
| B-005 | Test setup | test | 3 | `test/test-setup` | `vendor/bin/phpunit tests`: 20 tests, 23 assertions, all passed; none use the network |
| B-004 | Code formatting | style | 3 | `style/code-formatting` | Formatters and linters report nothing; 20 tests passed; 75 requests to the built container gave the same pages before and after, apart from white space |
| B-006 | README layout | docs | 1 | `docs/readme-layout` | Every template section is there; `docker run` worked with port 8080 and the volume, and the saved setup was still there after replacing the container |
| B-007 | Changelog | docs | 2 | `docs/changelog` | 16 sections, each written from its commit's message and changed files |

## Acceptance criteria

Copied from the backlog when the sprint is planned, then ticked during the review.

### B-001 Dev standards setup

- [x] `AGENTS.md` names dev-standards v1.3.1, and its FIXED sections match the template character for character
- [x] `.editorconfig`, `.gitattributes`, `.githooks/commit-msg` and `.github/pull_request_template.md` come from the templates
- [x] `.gitignore` covers `vendor/`, `node_modules/`, formatter and test caches, `.env` and similar files, and keeps `.env.example`
- [x] The hook rejects a bad message and accepts a good one
- [x] No `{{PLACEHOLDER}}` is left in the files this item adds

### B-002 Project documents

- [x] `docs/SPEC.md` describes what the app does today and what is planned, with IDs, and is marked `Proposed` with a decision for the user to approve
- [x] `docs/DECISIONS.md`, `docs/KNOWN_ISSUES.md`, `docs/LESSONS.md` and `docs/HANDOFF.md` exist in the standard layout
- [x] Every idea in `ideas.md` is a backlog item with its details kept: later ideas and Household Hub in Deferred, everything else in Proposed
- [x] Details marked as an agent's suggestions in `ideas.md` stay marked as unconfirmed
- [x] `ideas.md` is gone from the root, and nothing links to it

### B-003 Formatter and linter setup

- [x] The install, format, lint and security audit commands in `AGENTS.md` all run
- [x] PHPStan runs at level 6 on `root/app` with no errors, no ignore comments and no baseline
- [x] Lock files are committed, and none of the tools end up in the Docker image

### B-005 Test setup

- [x] The test command passes without network access
- [x] Tests cover size conversion and location checking, including values that must be refused
- [x] A test runs the database migrations on an empty database

### B-004 Code formatting

- [x] The commit holds only what the formatters produced
- [x] The formatter and linter commands report nothing left to change
- [x] The full test suite passes afterwards
- [x] Every page loads in the built container without PHP errors, and saving plants, areas, tasks, log entries and settings still works

### B-006 README layout

- [x] The README has every section of the dev-standards layout, and keeps the existing description
- [x] Its `docker build` and `docker run` commands work as written, with port 80 published and `/app/data` in a volume
- [x] The README says that the app's foundation was written entirely by hand, and that agentic coding has only added to it since December 24, 2026

### B-007 Changelog

- [x] Each of the 16 approved versions has a section with its date
- [x] Each section says only what its commits show, or `Earlier changes were not recorded.`

## Risks and dependencies

| Risk or dependency | Effect | Plan |
| --- | --- | --- |
| New dependencies (PHP) | PHP-CS-Fixer, PHPStan, PHPUnit | Installed with Composer, versions locked in `composer.lock` |
| New dependencies (JavaScript) | ESLint, @eslint/js, @stylistic/eslint-plugin, typescript-eslint, typescript, globals | Installed with npm, versions locked in `package-lock.json`. The standard ESLint config needs the TypeScript packages even for plain JavaScript |
| New tools (shell) | shfmt, ShellCheck | Run from their official Docker images, so nothing is installed |
| Strict types | The formatter adds `declare(strict_types=1)` to every PHP file, so a loose value that PHP used to convert would now raise an error | Tests first (B-005), then every page and form checked in the built container |
| Size of the formatting commit | A trial run changed 15 of the 17 PHP files it covers: 273 lines added, 124 removed | Formatting is alone in its commit, so it can be skimmed |
| PHPStan findings | The trial run reported 25 errors, all for arrays without a described content type | Fixed with doc comments in B-003 |

## Expected version bump

MINOR, 0.1.8 → 0.2.0. The migration itself changes nothing a user would notice. The release is for the features merged
since 0.1.8 that were never released: the working homepage and plants page, the plant log, first-time setup, settings
and live weather. The version will live in a `VERSION` file.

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

## Where the old planning file goes

`ideas.md` is the only planning file. B-002 moves it to `docs/scrum/BACKLOG.md` and converts it.

| Part of `ideas.md` | New place |
| --- | --- |
| Repeating tasks, yearly seeding, task categories, ntfy notifications | Backlog items in Proposed, split where they are too big for one sprint |
| Deleting plants, areas and tasks; working calendar | Backlog items in Proposed |
| Custom categories, saved task sets, Household Hub | Backlog items in Deferred |
| Choices Scythe already made | `docs/DECISIONS.md`, Author `User`, and the spec |
| An agent's unconfirmed suggestions | Notes on their backlog items, marked as not confirmed |
| "Already done" | The 0.2.0 section of `CHANGELOG.md` |
| "Notes for building" | Notes on the backlog items they affect, and `docs/LESSONS.md` |

No rules are dropped: the file has none.

---

## Checkpoints

One row per working session. Keep entries short and factual.

| Date | Done since last checkpoint | Next | Blockers / decisions needed | Goal confidence |
| --- | --- | --- | --- | --- |
| 2026-12-24 | Sprint planned | Waiting for approval | Plan approval | Not assessed |
| 2026-12-24 | Plan approved; all seven items built, reviewed and prepared for release | Pull request from the user, then the backlog approval | None | High |

## Review

- **Date:** 2026-12-24
- **Outcome:** Accepted

| Check | Result | Notes |
| --- | --- | --- |
| Acceptance criteria, every item | Pass | Each one checked against the files, the test run or the built container |
| Test suite | Pass | 20 tests, 23 assertions |
| Formatter | Pass | PHP-CS-Fixer, ESLint and shfmt have nothing to change |
| Linter | Pass | PHPStan level 6, ESLint and ShellCheck report nothing |
| Full diff read (style, debug code, secrets) | Pass after a fix | See "Problems found and fixed". HTML lines over 120 characters were there before and are in `IDEAS.md` |
| Security audit | Pass | `composer audit` and `npm audit` found nothing |
| Branch and commit rules | Pass | One squash commit for each item, in the hook's format |
| README and docs up to date | Pass | `docker run` was tried with a port and a volume, and the data was still there in a new container |
| KANBAN.md matches reality | Pass | All seven items in Done |
| Checks that could not run here | 1 | The container ran without its IPv6 line, because this environment has no IPv6 (K-004) |

### Problems found and fixed

- The formatter does not add strict types to PHP files that contain HTML, so 10 files lacked them. Added in `fix: pages without strict types`.

Behaviour check: the same 75 requests were sent to the container before formatting, after formatting and after that fix. They cover
setup, every page, and valid and invalid forms for areas, plants, tasks, log entries, pictures and settings. The pages were the same
apart from white space. The pop-up forms, the picture size check and the delete question were also tried in a browser.

### Left for the user to verify

- none. The specification (D-012) and backlog items B-008 to B-015 are waiting for approval, which does not hold up this release.

### Carried over

- none

## Retrospective

### What worked

- Adding tests before the formatter ran, and comparing the pages before and after, made a large formatting commit safe to accept
- Trying the tools on a copy while planning gave real numbers for the plan

### What did not work

- The plan said that the formatter adds strict types to every PHP file, but it skips files that contain HTML
- Two test containers on one network shared a PHP port, which made one comparison meaningless until it was run again

### Improvement actions

Carried into the next sprint's plan.

| Action | Owner | Due | Status |
| --- | --- | --- | --- |
| Consider a repeatable check that submits every form in the built container; it is in `IDEAS.md` | Agent | Sprint 02 planning | Open |

### Added to LESSONS.md

- Strict types in files with HTML, one statement per PHP tag, separate test processes, and running one test container at a time
