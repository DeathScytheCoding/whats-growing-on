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

## Items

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
  - Details marked as Claude's suggestions in `ideas.md` stay marked as unconfirmed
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
