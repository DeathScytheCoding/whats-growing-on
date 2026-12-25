# What's Growing On? — Known Issues

> Technical, environment and process problems that are not fully resolved. Record them as soon as they are found;
> keep entries short and factual. Never hide a failure or claim a check passed without evidence.
> Report environment limits (a missing toolchain, no network, a check that cannot run here) as issues too.

## How to use this log

- One row per issue, with the next free `K-` number. Numbers are never reused.
- **Status:** `Open` (not resolved), `Mitigated` (a workaround is in place), `Resolved` (fixed; say how and when in the Workaround column).
- **Owner:** `User`, `Agent`, or the backlog item that will fix it.
- When an issue needs real work to fix, add a backlog item and put its ID in Owner.

## Issues

| ID | Date | Issue | Impact | Workaround / follow-up | Status | Owner |
| --- | --- | --- | --- | --- | --- | --- |
| K-001 | 2026-12-24 | Cloud agent sessions cannot push git tags (GitHub answers 403) | Releases cannot be tagged from there | The agent gives the user the tag commands | Mitigated | User |
| K-002 | 2026-12-24 | Pull requests opened or edited from a cloud agent session get an AI credit footer added automatically | Breaks the no-attribution rule | Resolved 2026-12-25: credits are allowed (D-025), so the agent opens pull requests itself | Resolved | User |
| K-003 | 2026-12-24 | `calendar.php` is a mock-up of May 2025 with sample tasks | The calendar shows nothing real | Use the plants page for tasks | Open | B-015 |
| K-004 | 2026-12-24 | Cloud agent sessions have no IPv6 and reach the internet through a proxy, so the image does not build or start there unchanged | Container checks there need a changed setup | Build with the proxy and its certificate, and remove `listen [::]:80`, in a throwaway image only. Until 2026-12-25 the base image also had to come from Docker Hub | Mitigated | Agent |
| K-005 | 2026-12-25 | GitHub makes a new image package private, and only its owner can change that | `docker pull` from ghcr.io fails for anyone who is not signed in, so the installation steps in the README do not work yet | The user sets the package to public once, in its settings on GitHub | Open | User |
