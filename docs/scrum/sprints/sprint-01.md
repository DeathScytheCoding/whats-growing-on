# Sprint 01: Standards Migration

| Field | Value |
| --- | --- |
| Status | In progress |
| Branch | `sprint/01-standards-migration`, cut from `main` at `9b81c45` |
| Planned | 2026-12-24 |
| Approved | 2026-12-24 (D-005) |
| Review passed | not yet |
| Version | v0.1.8 → v0.2.0 |
| Points | planned 20 (capacity 20); completed: filled in at the review |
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

- [ ] `AGENTS.md` names dev-standards v1.3.1, and its FIXED sections match the template character for character
- [ ] `.editorconfig`, `.gitattributes`, `.githooks/commit-msg` and `.github/pull_request_template.md` come from the templates
- [ ] `.gitignore` covers `vendor/`, `node_modules/`, formatter and test caches, `.env` and similar files, and keeps `.env.example`
- [ ] The hook rejects a bad message and accepts a good one
- [ ] No `{{PLACEHOLDER}}` is left in the files this item adds

### B-002 Project documents

- [ ] `docs/SPEC.md` describes what the app does today and what is planned, with IDs, and is marked `Proposed` with a decision for the user to approve
- [ ] `docs/DECISIONS.md`, `docs/KNOWN_ISSUES.md`, `docs/LESSONS.md` and `docs/HANDOFF.md` exist in the standard layout
- [ ] Every idea in `ideas.md` is a backlog item with its details kept: later ideas and Household Hub in Deferred, everything else in Proposed
- [ ] Details marked as Claude's suggestions in `ideas.md` stay marked as unconfirmed
- [ ] `ideas.md` is gone from the root, and nothing links to it

### B-003 Formatter and linter setup

- [ ] The install, format, lint and security audit commands in `AGENTS.md` all run
- [ ] PHPStan runs at level 6 on `root/app` with no errors, no ignore comments and no baseline
- [ ] Lock files are committed, and none of the tools end up in the Docker image

### B-005 Test setup

- [ ] The test command passes without network access
- [ ] Tests cover size conversion and location checking, including values that must be refused
- [ ] A test runs the database migrations on an empty database

### B-004 Code formatting

- [ ] The commit holds only what the formatters produced
- [ ] The formatter and linter commands report nothing left to change
- [ ] The full test suite passes afterwards
- [ ] Every page loads in the built container without PHP errors, and saving plants, areas, tasks, log entries and settings still works

### B-006 README layout

- [ ] The README has every section of the dev-standards layout, and keeps the existing description
- [ ] Its `docker build` and `docker run` commands work as written, with port 80 published and `/app/data` in a volume
- [ ] The README says that the app's foundation was written entirely by hand, and that agentic coding has only added to it since December 24, 2026

### B-007 Changelog

- [ ] Each of the 16 approved versions has a section with its date
- [ ] Each section says only what its commits show, or `Earlier changes were not recorded.`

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
| Claude's unconfirmed suggestions | Notes on their backlog items, marked as not confirmed |
| "Already done" | The 0.2.0 section of `CHANGELOG.md` |
| "Notes for building" | Notes on the backlog items they affect, and `docs/LESSONS.md` |

No rules are dropped: the file has none.

---

## Checkpoints

One row per working session. Keep entries short and factual.

| Date | Done since last checkpoint | Next | Blockers / decisions needed | Goal confidence |
| --- | --- | --- | --- | --- |
| 2026-12-24 | Sprint planned | Waiting for approval | Plan approval | Not assessed |

## Review

- **Date:** YYYY-MM-DD
- **Outcome:** Accepted / Accepted with items left to verify / Not accepted

| Check | Result | Notes |
| --- | --- | --- |
| Acceptance criteria, every item | | |
| Test suite | | |
| Formatter | | |
| Linter | | |
| Full diff read (style, debug code, secrets) | | |
| Security audit | | |
| Branch and commit rules | | |
| README and docs up to date | | |
| KANBAN.md matches reality | | |
| Checks that could not run here | | listed as known issues |

### Problems found and fixed

- none

### Left for the user to verify

- none

### Carried over

- none

## Retrospective

### What worked

- 

### What did not work

- 

### Improvement actions

Carried into the next sprint's plan.

| Action | Owner | Due | Status |
| --- | --- | --- | --- |
| none | | | |

### Added to LESSONS.md

- none
